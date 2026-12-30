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
        [$row, $otherUser, $otherBook] = $this->prepareRow();
        $error = null;

        try {
            Review::insert($row);
            User::where('id', $otherUser->id)
                ->delete();
            Book::where('id', $otherBook->id)
                ->delete();
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $deletedUser = [
            'id' => $otherUser->id,
        ];
        $deletedBook = [
            'id' => $otherBook->id,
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
        [$row] = $this->prepareRow();
        Review::insert($row);
        $error = null;

        try {
            Book::where('id', $row['book_id'])
                ->delete();
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $deletedReview = [
            'book_id' => $row['book_id'],
        ];
        $deletedBook = [
            'id' => $row['book_id'],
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
        [$row] = $this->prepareRow();
        $row['user_id'] = User::max('id') + 1;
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
        [$row] = $this->prepareRow();
        $row['book_id'] = Book::max('id') + 1;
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
        [$row] = $this->prepareRow();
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
        [$row] = $this->prepareRow();
        Review::insert($row);
        $exception = null;

        try {
            User::where('id', $row['user_id'])
                ->delete();
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $remainingUser = [
            'id' => $row['user_id'],
        ];
        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('foreign key constraint fails', $exception->getMessage());
        $this->assertDatabaseHas('users', $remainingUser);
        $this->assertDatabaseHas('reviews', $row);
    }

    /**
     * `rating` を上限にした行が入ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_maximum_rating_is_inserted(): void
    {
        $overrides = [
            'rating' => 5,
        ];
        [$row] = $this->prepareRow($overrides);
        $error = null;

        try {
            Review::insert($row);
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $reviewCount = Review::where('rating', 5)
            ->count();
        $this->assertNull($error);
        $this->assertSame(1, $reviewCount);
    }

    /**
     * 1文字のバイト数がいちばん大きい文字だけで上限の文字数にした `comment` の行が入ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_max_length_comment_is_inserted(): void
    {
        $comment = str_repeat('𠮷', 10000);
        $overrides = [
            'comment' => $comment,
        ];
        [$row] = $this->prepareRow($overrides);
        $error = null;

        try {
            Review::insert($row);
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
        $overrides = [
            'user_id' => null,
        ];
        [$row] = $this->prepareRow($overrides);
        $exception = null;

        try {
            Review::insert($row);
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
        $overrides = [
            'book_id' => null,
        ];
        [$row] = $this->prepareRow($overrides);
        $exception = null;

        try {
            Review::insert($row);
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
        $overrides = [
            'rating' => null,
        ];
        [$row] = $this->prepareRow($overrides);
        $exception = null;

        try {
            Review::insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString("Column 'rating' cannot be null", $exception->getMessage());
        $this->assertSame(0, Review::count());
    }

    /**
     * `rating` を下限より小さくした行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_zero_rating_is_rejected(): void
    {
        $overrides = [
            'rating' => 0,
        ];
        [$row] = $this->prepareRow($overrides);
        $exception = null;

        try {
            Review::insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString("Check constraint 'reviews_rating_check' is violated", $exception->getMessage());
        $this->assertSame(0, Review::count());
    }

    /**
     * `rating` を上限より大きくした行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_rating_above_five_is_rejected(): void
    {
        $overrides = [
            'rating' => 6,
        ];
        [$row] = $this->prepareRow($overrides);
        $exception = null;

        try {
            Review::insert($row);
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
        // ほかのテーブルの外部キーが `reviews` を指していて、MySQL がそのままでは `reviews` を消させないため、外部キーの制約を一時的に止めてから消す。
        Schema::disableForeignKeyConstraints();
        // 消したテーブルは `RefreshDatabase` では元に戻らないため、テストの後にテーブルを作り直す。
        $recreateTable = function () use ($migration) {
            $migration->up();
            // 外部キーの制約を止めたままでは後のテストで制約が働かないため、テストの後に制約を元に戻す。
            Schema::enableForeignKeyConstraints();
        };
        $this->beforeApplicationDestroyed($recreateTable);

        $migration->down();

        $this->assertFalse(Schema::hasTable('reviews'));
    }

    /**
     * 会員と書籍を2件ずつ作り、1件目の番号で `reviews` の1行の値を用意し、渡した値で上書きして、2件目の会員と書籍と一緒に返す。
     *
     * @param  array<string, mixed>  $overrides  決まりを全部守った1行から変えるカラムと値の組
     * @return array{0: array<string, mixed>, 1: User, 2: Book} `reviews` に入れる1行の値、レビューを書いていない会員、レビューのない書籍
     */
    private function prepareRow(array $overrides = []): array
    {
        [$reviewer, $otherUser] = User::factory()
            ->count(2)
            ->create();
        // レビューのある会員は消せないことを確かめるため、書籍はほかの会員のものにする。
        // レビューを書いた会員の書籍にすると、書籍の外部キーでも会員を消せなくなり、レビューの外部キーが働いているかを確かめられない。
        [$book, $otherBook] = Book::factory()
            ->count(2)
            ->create();
        $validValues = [
            'user_id' => $reviewer->id,
            'book_id' => $book->id,
            // 下限ちょうどの評価でも保存できることを確かめるため、`rating` を1にする。
            'rating' => 1,
            // 値がなくても保存できることを確かめるため、`comment` を `null` にする。
            'comment' => null,
        ];
        $row = array_merge($validValues, $overrides);

        return [$row, $otherUser, $otherBook];
    }
}
