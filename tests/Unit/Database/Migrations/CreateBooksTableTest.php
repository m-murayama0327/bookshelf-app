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
        [$row, $otherUser] = $this->prepareRow();
        $error = null;

        try {
            Book::insert($row);
            User::where('id', $otherUser->id)
                ->delete();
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
        [$row] = $this->prepareRow();
        $row['user_id'] = User::max('id') + 1;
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
        [$row] = $this->prepareRow();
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
        [$row] = $this->prepareRow();
        Book::insert($row);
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
        $this->assertSame(1, Book::count());
    }

    /**
     * 1文字のバイト数がいちばん大きい文字だけで上限の文字数にした `description` の行が入ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_max_length_description_is_inserted(): void
    {
        $description = str_repeat('𠮷', 10000);
        $overrides = [
            'description' => $description,
        ];
        [$row] = $this->prepareRow($overrides);
        $error = null;

        try {
            Book::insert($row);
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $this->assertNull($error);
        $this->assertSame($description, Book::value('description'));
    }

    /**
     * 1文字のバイト数がいちばん大きい文字を使って上限の文字数にした `image_url` の行が入ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_max_length_image_url_is_inserted(): void
    {
        $imageUrl = 'https://example.com/'.str_repeat('𠮷', 2048 - 20);
        $overrides = [
            'image_url' => $imageUrl,
        ];
        [$row] = $this->prepareRow($overrides);
        $error = null;

        try {
            Book::insert($row);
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
        $overrides = [
            'user_id' => null,
        ];
        [$row] = $this->prepareRow($overrides);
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
        $overrides = [
            'title' => null,
        ];
        [$row] = $this->prepareRow($overrides);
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
        $overrides = [
            'author' => null,
        ];
        [$row] = $this->prepareRow($overrides);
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
        $overrides = [
            'isbn' => null,
        ];
        [$row] = $this->prepareRow($overrides);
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
        $overrides = [
            'published_date' => null,
        ];
        [$row] = $this->prepareRow($overrides);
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
        // ほかのテーブルの外部キーが `books` を指していて、MySQL がそのままでは `books` を消させないため、外部キーの制約を一時的に止めてから消す。
        Schema::disableForeignKeyConstraints();
        // 消したテーブルは `RefreshDatabase` では元に戻らないため、テストの後にテーブルを作り直す。
        $recreateTable = function () use ($migration) {
            $migration->up();
            // 外部キーの制約を止めたままでは後のテストで制約が働かないため、テストの後に制約を元に戻す。
            Schema::enableForeignKeyConstraints();
        };
        $this->beforeApplicationDestroyed($recreateTable);

        $migration->down();

        $this->assertFalse(Schema::hasTable('books'));
    }

    /**
     * 会員を2人作り、1人目の番号で `books` の1行の値を用意し、渡した値で上書きして、2人目の会員と一緒に返す。
     *
     * @param  array<string, mixed>  $overrides  決まりを全部守った1行から変えるカラムと値の組
     * @return array{0: array<string, mixed>, 1: User} `books` に入れる1行の値と書籍を登録していない会員
     */
    private function prepareRow(array $overrides = []): array
    {
        [$owner, $otherUser] = User::factory()
            ->count(2)
            ->create();
        $validValues = [
            'user_id' => $owner->id,
            // 上限ちょうどの長さでも保存できることを確かめるため、`title` と `author` を255文字にする。
            'title' => str_repeat('あ', 255),
            'author' => str_repeat('い', 255),
            'isbn' => '9784101010014',
            'published_date' => '2026-12-11',
            // 値がなくても保存できることを確かめるため、`description` と `image_url` を `null` にする。
            'description' => null,
            'image_url' => null,
        ];
        $row = array_merge($validValues, $overrides);

        return [$row, $otherUser];
    }
}
