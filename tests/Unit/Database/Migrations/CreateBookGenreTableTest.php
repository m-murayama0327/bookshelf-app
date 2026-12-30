<?php

namespace Tests\Unit\Database\Migrations;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Throwable;

class CreateBookGenreTableTest extends TestCase
{
    use RefreshDatabase;

    /**
     * テーブルの決まりを全部守った行が入り、`book_genre` の行のない書籍とジャンルは消せることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_base_values_are_accepted(): void
    {
        [$books, $genres] = $this->createBooksAndGenres();
        $row = ['book_id' => $books[0]->id, 'genre_id' => $genres[0]->id];
        $error = null;

        try {
            DB::table('book_genre')->insert($row);
            Book::where('id', $books[1]->id)->delete();
            Genre::where('id', $genres[1]->id)->delete();
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $deletedGenre = [
            'id' => $genres[1]->id,
        ];
        $deletedBook = [
            'id' => $books[1]->id,
        ];
        $bookGenreCount = DB::table('book_genre')
            ->count();
        $this->assertNull($error);
        $this->assertDatabaseMissing('genres', $deletedGenre);
        $this->assertDatabaseMissing('books', $deletedBook);
        $this->assertSame(1, $bookGenreCount);
        $this->assertDatabaseHas('book_genre', $row);
    }

    /**
     * 書籍を消すと、その書籍を指す `book_genre` の行も一緒に消えることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_book_genre_rows_are_deleted_with_book(): void
    {
        [$books, $genres] = $this->createBooksAndGenres();
        $row = [
            'book_id' => $books[0]->id,
            'genre_id' => $genres[0]->id,
        ];
        DB::table('book_genre')
            ->insert($row);
        $error = null;

        try {
            Book::where('id', $books[0]->id)->delete();
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $deletedBookGenre = [
            'book_id' => $books[0]->id,
        ];
        $deletedBook = [
            'id' => $books[0]->id,
        ];
        $this->assertNull($error);
        $this->assertDatabaseMissing('book_genre', $deletedBookGenre);
        $this->assertDatabaseMissing('books', $deletedBook);
    }

    /**
     * `books` にない書籍の番号の行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_missing_book_is_rejected(): void
    {
        [, $genres] = $this->createBooksAndGenres();
        $row = ['book_id' => Book::max('id') + 1, 'genre_id' => $genres[0]->id];
        $exception = null;

        try {
            DB::table('book_genre')->insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $bookGenreCount = DB::table('book_genre')
            ->count();
        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('foreign key constraint fails', $exception->getMessage());
        $this->assertSame(0, $bookGenreCount);
    }

    /**
     * `genres` にないジャンルの番号の行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_missing_genre_is_rejected(): void
    {
        [$books] = $this->createBooksAndGenres();
        $row = ['book_id' => $books[0]->id, 'genre_id' => Genre::max('id') + 1];
        $exception = null;

        try {
            DB::table('book_genre')->insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $bookGenreCount = DB::table('book_genre')
            ->count();
        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('foreign key constraint fails', $exception->getMessage());
        $this->assertSame(0, $bookGenreCount);
    }

    /**
     * ほかの行と同じ `book_id` と `genre_id` の組の行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_duplicate_book_genre_pair_is_rejected(): void
    {
        [$books, $genres] = $this->createBooksAndGenres();
        $row = ['book_id' => $books[0]->id, 'genre_id' => $genres[0]->id];
        DB::table('book_genre')->insert($row);
        $exception = null;

        try {
            DB::table('book_genre')->insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $bookGenreCount = DB::table('book_genre')
            ->count();
        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('Duplicate entry', $exception->getMessage());
        $this->assertSame(1, $bookGenreCount);
    }

    /**
     * 書籍に紐付いたジャンルは、消そうとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_genre_with_books_cannot_be_deleted(): void
    {
        [$books, $genres] = $this->createBooksAndGenres();
        $row = ['book_id' => $books[0]->id, 'genre_id' => $genres[0]->id];
        DB::table('book_genre')->insert($row);
        $exception = null;

        try {
            Genre::where('id', $genres[0]->id)->delete();
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $remainingGenre = [
            'id' => $genres[0]->id,
        ];
        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('foreign key constraint fails', $exception->getMessage());
        $this->assertDatabaseHas('genres', $remainingGenre);
        $this->assertDatabaseHas('book_genre', $row);
    }

    /**
     * `book_id` を空にした行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_null_book_id_is_rejected(): void
    {
        [, $genres] = $this->createBooksAndGenres();
        $row = ['book_id' => null, 'genre_id' => $genres[0]->id];
        $exception = null;

        try {
            DB::table('book_genre')->insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $bookGenreCount = DB::table('book_genre')
            ->count();
        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString("Column 'book_id' cannot be null", $exception->getMessage());
        $this->assertSame(0, $bookGenreCount);
    }

    /**
     * `genre_id` を空にした行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_null_genre_id_is_rejected(): void
    {
        [$books] = $this->createBooksAndGenres();
        $row = ['book_id' => $books[0]->id, 'genre_id' => null];
        $exception = null;

        try {
            DB::table('book_genre')->insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $bookGenreCount = DB::table('book_genre')
            ->count();
        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString("Column 'genre_id' cannot be null", $exception->getMessage());
        $this->assertSame(0, $bookGenreCount);
    }

    /**
     * `down()` を呼ぶと、`book_genre` のテーブルがなくなることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_down_drops_table(): void
    {
        $migration = require database_path('migrations/2026_12_22_011425_create_book_genre_table.php');
        // 消したテーブルはテストの後に自動では戻らないため、テストの後にテーブルを作り直す。
        $recreateTable = function () use ($migration) {
            $migration->up();
        };
        $this->beforeApplicationDestroyed($recreateTable);

        $migration->down();

        $this->assertFalse(Schema::hasTable('book_genre'));
    }

    /**
     * 会員を1件入れ、その会員の書籍を2件とジャンルを2件入れて返す。
     *
     * @return array{0: Collection<int, Book>, 1: Collection<int, Genre>} 入れた2件の書籍と2件のジャンル
     */
    private function createBooksAndGenres(): array
    {
        $owner = User::factory()->create();
        $bookValues = [
            'user_id' => $owner->id,
        ];
        $books = Book::factory()
            ->count(2)
            ->create($bookValues);
        $genres = Genre::factory()->count(2)->create();

        return [$books, $genres];
    }
}
