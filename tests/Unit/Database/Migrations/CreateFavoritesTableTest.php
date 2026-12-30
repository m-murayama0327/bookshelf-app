<?php

namespace Tests\Unit\Database\Migrations;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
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
        [$users, $books] = $this->createUsersAndBooks();
        $row = ['user_id' => $users[0]->id, 'book_id' => $books[0]->id];
        $error = null;

        try {
            DB::table('favorites')->insert($row);
            User::where('id', $users[1]->id)->delete();
            Book::where('id', $books[1]->id)->delete();
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $deletedUser = [
            'id' => $users[1]->id,
        ];
        $deletedBook = [
            'id' => $books[1]->id,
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
        [$users, $books] = $this->createUsersAndBooks();
        $row = [
            'user_id' => $users[0]->id,
            'book_id' => $books[0]->id,
        ];
        DB::table('favorites')
            ->insert($row);
        $error = null;

        try {
            Book::where('id', $books[0]->id)->delete();
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $deletedFavorite = [
            'book_id' => $books[0]->id,
        ];
        $deletedBook = [
            'id' => $books[0]->id,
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
        [, $books] = $this->createUsersAndBooks();
        $row = ['user_id' => User::max('id') + 1, 'book_id' => $books[0]->id];
        $exception = null;

        try {
            DB::table('favorites')->insert($row);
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
        [$users] = $this->createUsersAndBooks();
        $row = ['user_id' => $users[0]->id, 'book_id' => Book::max('id') + 1];
        $exception = null;

        try {
            DB::table('favorites')->insert($row);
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
        [$users, $books] = $this->createUsersAndBooks();
        $row = ['user_id' => $users[0]->id, 'book_id' => $books[0]->id];
        DB::table('favorites')->insert($row);
        $exception = null;

        try {
            DB::table('favorites')->insert($row);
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
        [$favoritingUser, $owner] = User::factory()->count(2)->create();
        // 書籍を2件目の会員の書籍にするのは、書籍の `user_id` の外部キーではなく、`favorites` の `user_id` の外部キーで止まることを見分けるため。
        $bookValues = [
            'user_id' => $owner->id,
        ];
        $book = Book::factory()
            ->create($bookValues);
        $row = ['user_id' => $favoritingUser->id, 'book_id' => $book->id];
        DB::table('favorites')->insert($row);
        $exception = null;

        try {
            User::where('id', $favoritingUser->id)->delete();
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $remainingUser = [
            'id' => $favoritingUser->id,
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
        [, $books] = $this->createUsersAndBooks();
        $row = ['user_id' => null, 'book_id' => $books[0]->id];
        $exception = null;

        try {
            DB::table('favorites')->insert($row);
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
        [$users] = $this->createUsersAndBooks();
        $row = ['user_id' => $users[0]->id, 'book_id' => null];
        $exception = null;

        try {
            DB::table('favorites')->insert($row);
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
        // 消したテーブルはテストの後に自動では戻らないため、テストの後にテーブルを作り直す。
        $recreateTable = function () use ($migration) {
            $migration->up();
        };
        $this->beforeApplicationDestroyed($recreateTable);

        $migration->down();

        $this->assertFalse(Schema::hasTable('favorites'));
    }

    /**
     * 会員を2件入れ、1件目の会員の書籍を2件入れて返す。
     *
     * @return array{0: Collection<int, User>, 1: Collection<int, Book>} 入れた2件の会員と2件の書籍
     */
    private function createUsersAndBooks(): array
    {
        $users = User::factory()->count(2)->create();
        $bookValues = [
            'user_id' => $users[0]->id,
        ];
        $books = Book::factory()
            ->count(2)
            ->create($bookValues);

        return [$users, $books];
    }
}
