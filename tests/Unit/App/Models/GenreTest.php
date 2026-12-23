<?php

namespace Tests\Unit\App\Models;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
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
        $values = ['name' => '小説'];

        $genre = new Genre($values);

        $this->assertSame('小説', $genre->name);
    }

    /**
     * 書籍を結んだジャンルの `books` を読むと、結んだ書籍が返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_books_returns_attached_books(): void
    {
        $owner = User::factory()->create();
        $genre = Genre::factory()->create();
        // 書籍の番号をジャンルの番号と違う値にするのは、`books()` が `book_genre` の `book_id` と `genre_id` を取り違える誤りを見分けるため。
        $book = Book::factory()->create(['user_id' => $owner->id, 'id' => $genre->id + 1]);
        DB::table('book_genre')->insert(['book_id' => $book->id, 'genre_id' => $genre->id]);

        $books = $genre->books;

        $this->assertContainsOnlyInstancesOf(Book::class, $books);
        $this->assertSame([$book->id], $books->pluck('id')->all());
    }

    /**
     * 書籍を他のジャンルにだけ結んだとき、書籍を結んでいないジャンルの `books` を読むと、書籍が返らないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_books_excludes_other_genres_books(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->create(['user_id' => $owner->id]);
        [$genre, $otherGenre] = Genre::factory()->count(2)->create();
        DB::table('book_genre')->insert(['book_id' => $book->id, 'genre_id' => $otherGenre->id]);

        $books = $genre->books;

        $this->assertSame([], $books->pluck('id')->all());
    }

    /**
     * 書籍を1冊結んだジャンルがあるときに、そのジャンルの `hasBooks()` を呼ぶと、`true` を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_has_books_returns_true_with_one_book(): void
    {
        $owner = User::factory()->create();
        $genre = Genre::factory()->create();
        $book = Book::factory()->create(['user_id' => $owner->id]);
        DB::table('book_genre')->insert(['book_id' => $book->id, 'genre_id' => $genre->id]);

        $hasBooks = $genre->hasBooks();

        $this->assertTrue($hasBooks);
    }

    /**
     * 書籍を他のジャンルにだけ結んだときに、書籍を結んでいないジャンルの `hasBooks()` を呼ぶと、`false` を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_has_books_returns_false_without_books(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->create(['user_id' => $owner->id]);
        [$genre, $otherGenre] = Genre::factory()->count(2)->create();
        DB::table('book_genre')->insert(['book_id' => $book->id, 'genre_id' => $otherGenre->id]);

        $hasBooks = $genre->hasBooks();

        $this->assertFalse($hasBooks);
    }
}
