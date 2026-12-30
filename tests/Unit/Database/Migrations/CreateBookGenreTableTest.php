<?php

namespace Tests\Unit\Database\Migrations;

use App\Models\Book;
use App\Models\Genre;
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
        [$row, $otherBook, $otherGenre] = $this->prepareRow();
        $error = null;

        try {
            DB::table('book_genre')
                ->insert($row);
            Book::where('id', $otherBook->id)
                ->delete();
            Genre::where('id', $otherGenre->id)
                ->delete();
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $deletedGenre = [
            'id' => $otherGenre->id,
        ];
        $deletedBook = [
            'id' => $otherBook->id,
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
        [$row] = $this->prepareRow();
        DB::table('book_genre')
            ->insert($row);
        $error = null;

        try {
            Book::where('id', $row['book_id'])
                ->delete();
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $deletedBookGenre = [
            'book_id' => $row['book_id'],
        ];
        $deletedBook = [
            'id' => $row['book_id'],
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
        [$row] = $this->prepareRow();
        $row['book_id'] = Book::max('id') + 1;
        $exception = null;

        try {
            DB::table('book_genre')
                ->insert($row);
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
        [$row] = $this->prepareRow();
        $row['genre_id'] = Genre::max('id') + 1;
        $exception = null;

        try {
            DB::table('book_genre')
                ->insert($row);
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
        [$row] = $this->prepareRow();
        DB::table('book_genre')
            ->insert($row);
        $exception = null;

        try {
            DB::table('book_genre')
                ->insert($row);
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
        [$row] = $this->prepareRow();
        DB::table('book_genre')
            ->insert($row);
        $exception = null;

        try {
            Genre::where('id', $row['genre_id'])
                ->delete();
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $remainingGenre = [
            'id' => $row['genre_id'],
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
        $overrides = [
            'book_id' => null,
        ];
        [$row] = $this->prepareRow($overrides);
        $exception = null;

        try {
            DB::table('book_genre')
                ->insert($row);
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
        $overrides = [
            'genre_id' => null,
        ];
        [$row] = $this->prepareRow($overrides);
        $exception = null;

        try {
            DB::table('book_genre')
                ->insert($row);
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
        // 消したテーブルは `RefreshDatabase` では元に戻らないため、テストの後にテーブルを作り直す。
        $recreateTable = fn () => $migration->up();
        $this->beforeApplicationDestroyed($recreateTable);

        $migration->down();

        $this->assertFalse(Schema::hasTable('book_genre'));
    }

    /**
     * 書籍とジャンルを2件ずつ作り、1件目の番号で `book_genre` の1行の値を用意し、渡した値で上書きして、2件目の書籍とジャンルと一緒に返す。
     *
     * @param  array<string, mixed>  $overrides  決まりを全部守った1行から変えるカラムと値の組
     * @return array{0: array<string, mixed>, 1: Book, 2: Genre} `book_genre` に入れる1行の値、ジャンルの紐付いていない書籍、書籍の紐付いていないジャンル
     */
    private function prepareRow(array $overrides = []): array
    {
        [$book, $otherBook] = Book::factory()
            ->count(2)
            ->create();
        [$genre, $otherGenre] = Genre::factory()
            ->count(2)
            ->create();
        $validValues = [
            'book_id' => $book->id,
            'genre_id' => $genre->id,
        ];
        $row = array_merge($validValues, $overrides);

        return [$row, $otherBook, $otherGenre];
    }
}
