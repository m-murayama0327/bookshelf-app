<?php

namespace Tests\Unit\App\Models;

use App\Models\Book;
use App\Models\Genre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GenreTest extends TestCase
{
    use RefreshDatabase;

    /**
     * `new Genre()` に `name` のキーの配列を渡すと、`name` に渡した値が入ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_name_is_mass_assigned(): void
    {
        $values = [
            'name' => '小説',
        ];

        $genre = new Genre($values);

        $this->assertSame('小説', $genre->name);
    }

    /**
     * 書籍を紐付けたジャンルの `books` を読むと、紐付けた書籍が返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_books_returns_attached_books(): void
    {
        $genre = Genre::factory()
            ->create();
        // ジャンルと書籍の番号が同じだと、`books()` が2つを取り違えても気づけないため、違う番号にする。
        $bookValues = [
            'id' => $genre->id + 1,
        ];
        $book = Book::factory()
            ->create($bookValues);
        $bookGenre = [
            'book_id' => $book->id,
            'genre_id' => $genre->id,
        ];
        DB::table('book_genre')
            ->insert($bookGenre);

        $books = $genre->books;

        $bookIds = $books->pluck('id')
            ->all();
        $this->assertContainsOnlyInstancesOf(Book::class, $books);
        $this->assertSame([$book->id], $bookIds);
    }

    /**
     * 書籍をほかのジャンルにだけ紐付けたとき、書籍を紐付けていないジャンルの `books` を読むと、書籍が返らないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_books_excludes_other_genres_books(): void
    {
        $book = Book::factory()
            ->create();
        [$genre, $otherGenre] = Genre::factory()
            ->count(2)
            ->create();
        $bookGenre = [
            'book_id' => $book->id,
            'genre_id' => $otherGenre->id,
        ];
        DB::table('book_genre')
            ->insert($bookGenre);

        $books = $genre->books;

        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame([], $bookIds);
    }

    /**
     * 書籍を1冊紐付けたジャンルがあるときに、そのジャンルの `hasBooks()` を呼ぶと、`true` を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_has_books_returns_true_with_one_book(): void
    {
        $genre = Genre::factory()
            ->create();
        $book = Book::factory()
            ->create();
        $bookGenre = [
            'book_id' => $book->id,
            'genre_id' => $genre->id,
        ];
        DB::table('book_genre')
            ->insert($bookGenre);

        $hasBooks = $genre->hasBooks();

        $this->assertTrue($hasBooks);
    }

    /**
     * 書籍をほかのジャンルにだけ紐付けたときに、書籍を紐付けていないジャンルの `hasBooks()` を呼ぶと、`false` を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_has_books_returns_false_without_books(): void
    {
        $book = Book::factory()
            ->create();
        [$genre, $otherGenre] = Genre::factory()
            ->count(2)
            ->create();
        $bookGenre = [
            'book_id' => $book->id,
            'genre_id' => $otherGenre->id,
        ];
        DB::table('book_genre')
            ->insert($bookGenre);

        $hasBooks = $genre->hasBooks();

        $this->assertFalse($hasBooks);
    }
}
