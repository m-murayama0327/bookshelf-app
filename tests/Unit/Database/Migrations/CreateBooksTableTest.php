<?php

namespace Tests\Unit\Database\Migrations;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Throwable;

class CreateBooksTableTest extends TestCase
{
    use RefreshDatabase;

    /**
     * テーブルの決まりを全部守った行が入り、書籍を登録していない会員は消せることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_base_values_are_accepted(): void
    {
        [$owner, $otherUser] = User::factory()->count(2)->create();
        $row = $this->bookRow($owner->id);
        $error = null;

        try {
            Book::insert($row);
            User::where('id', $otherUser->id)->delete();
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $deletedUser = [
            'id' => $otherUser->id,
        ];
        $this->assertNull($error);
        $this->assertDatabaseMissing('users', $deletedUser);
        $this->assertSame(1, Book::count());
        $this->assertDatabaseHas('books', $row);
    }

    /**
     * `users` にいない会員の番号の行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_missing_user_is_rejected(): void
    {
        $row = $this->bookRow(User::max('id') + 1);
        $exception = null;

        try {
            Book::insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('foreign key constraint fails', $exception->getMessage());
        $this->assertSame(0, Book::count());
    }

    /**
     * ほかの行と同じ `isbn` の行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_duplicate_isbn_is_rejected(): void
    {
        $owner = User::factory()->create();
        $row = $this->bookRow($owner->id);
        Book::insert($row);
        $exception = null;

        try {
            Book::insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('Duplicate entry', $exception->getMessage());
        $this->assertSame(1, Book::count());
    }

    /**
     * 書籍を登録した会員は、消そうとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_user_with_books_cannot_be_deleted(): void
    {
        $owner = User::factory()->create();
        Book::insert($this->bookRow($owner->id));
        $exception = null;

        try {
            User::where('id', $owner->id)->delete();
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $remainingUser = [
            'id' => $owner->id,
        ];
        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('foreign key constraint fails', $exception->getMessage());
        $this->assertDatabaseHas('users', $remainingUser);
        $this->assertSame(1, Book::count());
    }

    /**
     * 1文字が4バイトの文字（「𠮷」など）だけで10000文字にした `description` の行が入ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_max_length_description_is_inserted(): void
    {
        $owner = User::factory()->create();
        $description = str_repeat('𠮷', 10000);
        $overrides = [
            'description' => $description,
        ];
        $error = null;

        try {
            Book::insert($this->bookRow($owner->id, $overrides));
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $this->assertNull($error);
        $this->assertSame($description, Book::value('description'));
    }

    /**
     * `https://example.com/` の後を1文字が4バイトの文字で埋めて2048文字にした `image_url` の行が入ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_max_length_image_url_is_inserted(): void
    {
        $owner = User::factory()->create();
        $imageUrl = 'https://example.com/'.str_repeat('𠮷', 2048 - 20);
        $overrides = [
            'image_url' => $imageUrl,
        ];
        $error = null;

        try {
            Book::insert($this->bookRow($owner->id, $overrides));
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $this->assertNull($error);
        $this->assertSame($imageUrl, Book::value('image_url'));
    }

    /**
     * `user_id` を空にした行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_null_user_id_is_rejected(): void
    {
        $row = $this->bookRow(null);
        $exception = null;

        try {
            Book::insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString("Column 'user_id' cannot be null", $exception->getMessage());
        $this->assertSame(0, Book::count());
    }

    /**
     * `title` を空にした行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_null_title_is_rejected(): void
    {
        $owner = User::factory()->create();
        $overrides = [
            'title' => null,
        ];
        $row = $this->bookRow($owner->id, $overrides);
        $exception = null;

        try {
            Book::insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString("Column 'title' cannot be null", $exception->getMessage());
        $this->assertSame(0, Book::count());
    }

    /**
     * `author` を空にした行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_null_author_is_rejected(): void
    {
        $owner = User::factory()->create();
        $overrides = [
            'author' => null,
        ];
        $row = $this->bookRow($owner->id, $overrides);
        $exception = null;

        try {
            Book::insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString("Column 'author' cannot be null", $exception->getMessage());
        $this->assertSame(0, Book::count());
    }

    /**
     * `isbn` を空にした行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_null_isbn_is_rejected(): void
    {
        $owner = User::factory()->create();
        $overrides = [
            'isbn' => null,
        ];
        $row = $this->bookRow($owner->id, $overrides);
        $exception = null;

        try {
            Book::insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString("Column 'isbn' cannot be null", $exception->getMessage());
        $this->assertSame(0, Book::count());
    }

    /**
     * `published_date` を空にした行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_null_published_date_is_rejected(): void
    {
        $owner = User::factory()->create();
        $overrides = [
            'published_date' => null,
        ];
        $row = $this->bookRow($owner->id, $overrides);
        $exception = null;

        try {
            Book::insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString("Column 'published_date' cannot be null", $exception->getMessage());
        $this->assertSame(0, Book::count());
    }

    /**
     * `down()` を呼ぶと、`books` のテーブルがなくなることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_down_drops_table(): void
    {
        $migration = require database_path('migrations/2026_12_22_011414_create_books_table.php');
        // ほかのテーブルの行が `books` の行の番号を使っていてそのままでは消せないため、使っているかの確かめを一時的に止めてから消す。
        Schema::disableForeignKeyConstraints();
        // 消したテーブルはテストの後に自動では戻らないため、テストの後にテーブルを作り直す。
        $recreateTable = function () use ($migration) {
            $migration->up();
            // 確かめを止めたままでは後のテストで外部キーが働かないため、テストの後に確かめを元に戻す。
            Schema::enableForeignKeyConstraints();
        };
        $this->beforeApplicationDestroyed($recreateTable);

        $migration->down();

        $this->assertFalse(Schema::hasTable('books'));
    }

    /**
     * `books` のテーブルの決まりを全部守った1行に、渡した値を上書きして返す。
     *
     * @param  int|null  $userId  行の `user_id` に入れる会員の番号（空にするときは null）
     * @param  array<string, mixed>  $overrides  決まりを全部守った1行から変えるカラムと値の組
     * @return array<string, mixed> `books` に入れる1行のカラムと値の組
     */
    private function bookRow(?int $userId, array $overrides = []): array
    {
        $row = [
            'user_id' => $userId,
            // 上限の長さでも入ることを基準の行で試すため、`title` と `author` を上限の255文字にする。
            'title' => str_repeat('あ', 255),
            'author' => str_repeat('い', 255),
            'isbn' => '9784101010014',
            'published_date' => '2026-12-11',
            // 空にできるカラムが空でも入ることを基準の行で試すため、`description` と `image_url` を空にする。
            'description' => null,
            'image_url' => null,
        ];

        return array_merge($row, $overrides);
    }
}
