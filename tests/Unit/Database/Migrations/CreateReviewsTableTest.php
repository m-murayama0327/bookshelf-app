<?php

namespace Tests\Unit\Database\Migrations;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Throwable;

class CreateReviewsTableTest extends TestCase
{
    use RefreshDatabase;

    /**
     * テーブルの決まりを全部守った行が入り、`reviews` の行のない会員と書籍は消せることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_base_values_are_accepted(): void
    {
        [$owner, $otherUser] = User::factory()->count(2)->create();
        $bookValues = [
            'user_id' => $owner->id,
        ];
        $books = Book::factory()
            ->count(2)
            ->create($bookValues);
        $row = $this->reviewRow($owner->id, $books[0]->id);
        $error = null;

        try {
            Review::insert($row);
            User::where('id', $otherUser->id)->delete();
            Book::where('id', $books[1]->id)->delete();
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $deletedUser = [
            'id' => $otherUser->id,
        ];
        $deletedBook = [
            'id' => $books[1]->id,
        ];
        $this->assertNull($error);
        $this->assertDatabaseMissing('users', $deletedUser);
        $this->assertDatabaseMissing('books', $deletedBook);
        $this->assertSame(1, Review::count());
        $this->assertDatabaseHas('reviews', $row);
    }

    /**
     * 書籍を消すと、その書籍を指す `reviews` の行も一緒に消えることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_reviews_are_deleted_with_book(): void
    {
        $book = Book::factory()->create();
        Review::insert($this->reviewRow($book->user_id, $book->id));
        $error = null;

        try {
            Book::where('id', $book->id)->delete();
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $deletedReview = [
            'book_id' => $book->id,
        ];
        $deletedBook = [
            'id' => $book->id,
        ];
        $this->assertNull($error);
        $this->assertDatabaseMissing('reviews', $deletedReview);
        $this->assertDatabaseMissing('books', $deletedBook);
    }

    /**
     * `users` にない会員の番号の行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_missing_user_is_rejected(): void
    {
        $book = Book::factory()->create();
        $row = $this->reviewRow(User::max('id') + 1, $book->id);
        $exception = null;

        try {
            Review::insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('foreign key constraint fails', $exception->getMessage());
        $this->assertSame(0, Review::count());
    }

    /**
     * `books` にない書籍の番号の行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_missing_book_is_rejected(): void
    {
        $reviewer = User::factory()->create();
        $row = $this->reviewRow($reviewer->id, Book::max('id') + 1);
        $exception = null;

        try {
            Review::insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('foreign key constraint fails', $exception->getMessage());
        $this->assertSame(0, Review::count());
    }

    /**
     * ほかの行と同じ `user_id` と `book_id` の組の行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_duplicate_user_book_pair_is_rejected(): void
    {
        $book = Book::factory()->create();
        $row = $this->reviewRow($book->user_id, $book->id);
        Review::insert($row);
        $exception = null;

        try {
            Review::insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('Duplicate entry', $exception->getMessage());
        $this->assertSame(1, Review::count());
    }

    /**
     * レビューを書いた会員は、消そうとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_user_with_reviews_cannot_be_deleted(): void
    {
        // 書籍を登録した会員は `books` の外部キーでも消せないため、書籍を登録していない2件目の会員がレビューを書いた行で確かめる。
        [$owner, $reviewer] = User::factory()->count(2)->create();
        $bookValues = [
            'user_id' => $owner->id,
        ];
        $book = Book::factory()
            ->create($bookValues);
        $row = $this->reviewRow($reviewer->id, $book->id);
        Review::insert($row);
        $exception = null;

        try {
            User::where('id', $reviewer->id)->delete();
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $remainingUser = [
            'id' => $reviewer->id,
        ];
        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('foreign key constraint fails', $exception->getMessage());
        $this->assertDatabaseHas('users', $remainingUser);
        $this->assertDatabaseHas('reviews', $row);
    }

    /**
     * `rating` を上限の 5 にした行が入ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_maximum_rating_is_inserted(): void
    {
        $book = Book::factory()->create();
        $overrides = [
            'rating' => 5,
        ];
        $error = null;

        try {
            Review::insert($this->reviewRow($book->user_id, $book->id, $overrides));
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $reviewCount = Review::where('rating', 5)
            ->count();
        $this->assertNull($error);
        $this->assertSame(1, $reviewCount);
    }

    /**
     * 1文字が4バイトの文字（「𠮷」など）だけで10000文字にした `comment` の行が入ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_max_length_comment_is_inserted(): void
    {
        $book = Book::factory()->create();
        $comment = str_repeat('𠮷', 10000);
        $overrides = [
            'comment' => $comment,
        ];
        $error = null;

        try {
            Review::insert($this->reviewRow($book->user_id, $book->id, $overrides));
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $this->assertNull($error);
        $this->assertSame($comment, Review::value('comment'));
    }

    /**
     * `user_id` を空にした行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_null_user_id_is_rejected(): void
    {
        $book = Book::factory()->create();
        $exception = null;

        try {
            Review::insert($this->reviewRow(null, $book->id));
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString("Column 'user_id' cannot be null", $exception->getMessage());
        $this->assertSame(0, Review::count());
    }

    /**
     * `book_id` を空にした行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_null_book_id_is_rejected(): void
    {
        $reviewer = User::factory()->create();
        $exception = null;

        try {
            Review::insert($this->reviewRow($reviewer->id, null));
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString("Column 'book_id' cannot be null", $exception->getMessage());
        $this->assertSame(0, Review::count());
    }

    /**
     * `rating` を空にした行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_null_rating_is_rejected(): void
    {
        $book = Book::factory()->create();
        $overrides = [
            'rating' => null,
        ];
        $exception = null;

        try {
            Review::insert($this->reviewRow($book->user_id, $book->id, $overrides));
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString("Column 'rating' cannot be null", $exception->getMessage());
        $this->assertSame(0, Review::count());
    }

    /**
     * `rating` を下限より小さい 0 にした行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_zero_rating_is_rejected(): void
    {
        $book = Book::factory()->create();
        $overrides = [
            'rating' => 0,
        ];
        $exception = null;

        try {
            Review::insert($this->reviewRow($book->user_id, $book->id, $overrides));
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString("Check constraint 'reviews_rating_check' is violated", $exception->getMessage());
        $this->assertSame(0, Review::count());
    }

    /**
     * `rating` を上限より大きい 6 にした行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_rating_above_five_is_rejected(): void
    {
        $book = Book::factory()->create();
        $overrides = [
            'rating' => 6,
        ];
        $exception = null;

        try {
            Review::insert($this->reviewRow($book->user_id, $book->id, $overrides));
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString("Check constraint 'reviews_rating_check' is violated", $exception->getMessage());
        $this->assertSame(0, Review::count());
    }

    /**
     * `down()` を呼ぶと、`reviews` のテーブルがなくなることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_down_drops_table(): void
    {
        $migration = require database_path('migrations/2026_12_22_011433_create_reviews_table.php');
        // ほかのテーブルの行が `reviews` の行の番号を使っていてそのままでは消せないため、使っているかの確かめを一時的に止めてから消す。
        Schema::disableForeignKeyConstraints();
        // 消したテーブルはテストの後に自動では戻らないため、テストの後にテーブルを作り直す。
        $recreateTable = function () use ($migration) {
            $migration->up();
            // 確かめを止めたままでは後のテストで外部キーが働かないため、テストの後に確かめを元に戻す。
            Schema::enableForeignKeyConstraints();
        };
        $this->beforeApplicationDestroyed($recreateTable);

        $migration->down();

        $this->assertFalse(Schema::hasTable('reviews'));
    }

    /**
     * `reviews` のテーブルの決まりを全部守った1行に、渡した値を上書きして返す。
     *
     * @param  int|null  $userId  行の `user_id` に入れる会員の番号（空にするときは null）
     * @param  int|null  $bookId  行の `book_id` に入れる書籍の番号（空にするときは null）
     * @param  array<string, mixed>  $overrides  決まりを全部守った1行から変えるカラムと値の組
     * @return array<string, mixed> `reviews` に入れる1行のカラムと値の組
     */
    private function reviewRow(?int $userId, ?int $bookId, array $overrides = []): array
    {
        $row = [
            'user_id' => $userId,
            'book_id' => $bookId,
            // 下限の値でも入ることを基準の行で試すため、`rating` を下限の1にする。
            'rating' => 1,
            // 空にできるカラムが空でも入ることを基準の行で試すため、`comment` を空にする。
            'comment' => null,
        ];

        return array_merge($row, $overrides);
    }
}
