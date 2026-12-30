<?php

namespace Tests\Unit\Database\Migrations;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Throwable;

class CreateFavoritesTableTest extends TestCase
{
    use RefreshDatabase;

    /**
     * テーブルの決まりを全部守った行が入り、`favorites` の行のない会員と書籍は消せることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_base_values_are_accepted(): void
    {
        [$row, $otherUser, $otherBook] = $this->prepareRow();
        $error = null;

        try {
            DB::table('favorites')
                ->insert($row);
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
        $favoriteCount = DB::table('favorites')
            ->count();
        $this->assertNull($error);
        $this->assertDatabaseMissing('users', $deletedUser);
        $this->assertDatabaseMissing('books', $deletedBook);
        $this->assertSame(1, $favoriteCount);
        $this->assertDatabaseHas('favorites', $row);
    }

    /**
     * 書籍を消すと、その書籍を指す `favorites` の行も一緒に消えることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_favorites_are_deleted_with_book(): void
    {
        [$row] = $this->prepareRow();
        DB::table('favorites')
            ->insert($row);
        $error = null;

        try {
            Book::where('id', $row['book_id'])
                ->delete();
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $deletedFavorite = [
            'book_id' => $row['book_id'],
        ];
        $deletedBook = [
            'id' => $row['book_id'],
        ];
        $this->assertNull($error);
        $this->assertDatabaseMissing('favorites', $deletedFavorite);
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
            DB::table('favorites')
                ->insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $favoriteCount = DB::table('favorites')
            ->count();
        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('foreign key constraint fails', $exception->getMessage());
        $this->assertSame(0, $favoriteCount);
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
            DB::table('favorites')
                ->insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $favoriteCount = DB::table('favorites')
            ->count();
        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('foreign key constraint fails', $exception->getMessage());
        $this->assertSame(0, $favoriteCount);
    }

    /**
     * ほかの行と同じ `user_id` と `book_id` の組の行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_duplicate_user_book_pair_is_rejected(): void
    {
        [$row] = $this->prepareRow();
        DB::table('favorites')
            ->insert($row);
        $exception = null;

        try {
            DB::table('favorites')
                ->insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $favoriteCount = DB::table('favorites')
            ->count();
        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('Duplicate entry', $exception->getMessage());
        $this->assertSame(1, $favoriteCount);
    }

    /**
     * お気に入りのある会員は、消そうとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_user_with_favorites_cannot_be_deleted(): void
    {
        [$row] = $this->prepareRow();
        DB::table('favorites')
            ->insert($row);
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
        $this->assertDatabaseHas('favorites', $row);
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
            DB::table('favorites')
                ->insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $favoriteCount = DB::table('favorites')
            ->count();
        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString("Column 'user_id' cannot be null", $exception->getMessage());
        $this->assertSame(0, $favoriteCount);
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
            DB::table('favorites')
                ->insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $favoriteCount = DB::table('favorites')
            ->count();
        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString("Column 'book_id' cannot be null", $exception->getMessage());
        $this->assertSame(0, $favoriteCount);
    }

    /**
     * `down()` を呼ぶと、`favorites` のテーブルがなくなることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_down_drops_table(): void
    {
        $migration = require database_path('migrations/2026_12_22_011440_create_favorites_table.php');
        // 消したテーブルは `RefreshDatabase` では元に戻らないため、テストの後にテーブルを作り直す。
        $recreateTable = fn () => $migration->up();
        $this->beforeApplicationDestroyed($recreateTable);

        $migration->down();

        $this->assertFalse(Schema::hasTable('favorites'));
    }

    /**
     * 会員と書籍を2件ずつ作り、1件目の番号で `favorites` の1行の値を用意し、渡した値で上書きして、2件目の会員と書籍と一緒に返す。
     *
     * @param  array<string, mixed>  $overrides  決まりを全部守った1行から変えるカラムと値の組
     * @return array{0: array<string, mixed>, 1: User, 2: Book} `favorites` に入れる1行の値、お気に入りのない会員、お気に入りにされていない書籍
     */
    private function prepareRow(array $overrides = []): array
    {
        [$favoritingUser, $otherUser] = User::factory()
            ->count(2)
            ->create();
        // お気に入りのある会員は消せないことを確かめるため、書籍はほかの会員のものにする。
        // お気に入りに足した会員の書籍にすると、書籍の外部キーでも会員を消せなくなり、お気に入りの外部キーが働いているかを確かめられない。
        [$book, $otherBook] = Book::factory()
            ->count(2)
            ->create();
        $validValues = [
            'user_id' => $favoritingUser->id,
            'book_id' => $book->id,
        ];
        $row = array_merge($validValues, $overrides);

        return [$row, $otherUser, $otherBook];
    }
}
