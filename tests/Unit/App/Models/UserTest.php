<?php

namespace Tests\Unit\App\Models;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 書籍を登録した会員の `books` を読むと、その書籍が返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_books_returns_registered_books(): void
    {
        $user = User::factory()->create();
        // 書籍の番号を会員の番号と違う値にするのは、`books()` が会員の番号と書籍の番号を取り違えて探す誤りを見分けるため。
        $book = Book::factory()->create(['user_id' => $user->id, 'id' => $user->id + 1]);

        $books = $user->books;

        $this->assertSame([$book->id], $books->pluck('id')->all());
    }

    /**
     * ほかの会員だけが書籍を登録しているとき、書籍を登録していない会員の `books` を読むと、書籍が返らないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_books_excludes_other_users_books(): void
    {
        [$user, $owner] = User::factory()->count(2)->create();
        Book::factory()->create(['user_id' => $owner->id]);

        $books = $user->books;

        $this->assertSame([], $books->pluck('id')->all());
    }

    /**
     * レビューを書いた会員の `reviews` を読むと、書いたレビューが返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_reviews_returns_written_reviews(): void
    {
        $user = User::factory()->create();
        // 書籍の番号を会員の番号と違う値にするのは、`reviews()` が会員の番号と書籍の番号を取り違えて探す誤りを見分けるため。
        $book = Book::factory()->create(['user_id' => $user->id, 'id' => $user->id + 1]);
        $review = Review::factory()->create(['user_id' => $user->id, 'book_id' => $book->id]);

        $reviews = $user->reviews;

        $this->assertContainsOnlyInstancesOf(Review::class, $reviews);
        $this->assertSame([$review->id], $reviews->pluck('id')->all());
    }

    /**
     * ほかの会員だけがレビューを書いているとき、レビューを書いていない会員の `reviews` を読むと、レビューが返らないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_reviews_excludes_other_users_reviews(): void
    {
        [$user, $reviewer] = User::factory()->count(2)->create();
        $book = Book::factory()->create(['user_id' => $reviewer->id]);
        Review::factory()->create(['user_id' => $reviewer->id, 'book_id' => $book->id]);

        $reviews = $user->reviews;

        $this->assertSame([], $reviews->pluck('id')->all());
    }

    /**
     * 書籍をお気に入りに足した会員の `favoriteBooks` を読むと、その書籍が返り、中間のテーブルの `created_at` に `favorites` に入れた日時が入ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_favorite_books_returns_favorited_books(): void
    {
        $user = User::factory()->create();
        // 書籍の番号を会員の番号と違う値にするのは、`favoriteBooks()` が会員の番号と書籍の番号を取り違えて探す誤りを見分けるため。
        $book = Book::factory()->create(['user_id' => $user->id, 'id' => $user->id + 1]);
        DB::table('favorites')->insert([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'created_at' => '2026-12-21 10:00:00',
            'updated_at' => '2026-12-21 10:00:00',
        ]);

        $favoriteBooks = $user->favoriteBooks;

        $this->assertContainsOnlyInstancesOf(Book::class, $favoriteBooks);
        $this->assertSame([$book->id], $favoriteBooks->pluck('id')->all());
        $this->assertSame('2026-12-21 10:00:00', (string) $favoriteBooks->first()->pivot->created_at);
    }

    /**
     * ほかの会員だけが書籍をお気に入りに足しているとき、お気に入りのない会員の `favoriteBooks` を読むと、書籍が返らないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_favorite_books_excludes_other_users_favorites(): void
    {
        [$user, $favoritingUser] = User::factory()->count(2)->create();
        $book = Book::factory()->create(['user_id' => $favoritingUser->id]);
        DB::table('favorites')->insert(['user_id' => $favoritingUser->id, 'book_id' => $book->id]);

        $favoriteBooks = $user->favoriteBooks;

        $this->assertSame([], $favoriteBooks->pluck('id')->all());
    }
}
