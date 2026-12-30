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
        $user = User::factory()
            ->create();
        // 会員と書籍の番号が同じだと、`books()` が2つを取り違えても気づけないため、違う番号にする。
        $bookValues = [
            'user_id' => $user->id,
            'id' => $user->id + 1,
        ];
        $book = Book::factory()
            ->create($bookValues);

        $books = $user->books;

        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame([$book->id], $bookIds);
    }

    /**
     * ほかの会員だけが書籍を登録しているとき、書籍を登録していない会員の `books` を読むと、書籍が返らないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_books_excludes_other_users_books(): void
    {
        [$user, $owner] = User::factory()
            ->count(2)
            ->create();
        $bookValues = [
            'user_id' => $owner->id,
        ];
        Book::factory()
            ->create($bookValues);

        $books = $user->books;

        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame([], $bookIds);
    }

    /**
     * レビューを書いた会員の `reviews` を読むと、書いたレビューが返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_reviews_returns_written_reviews(): void
    {
        $user = User::factory()
            ->create();
        // 会員と書籍の番号が同じだと、`reviews()` が2つを取り違えても気づけないため、違う番号にする。
        $bookValues = [
            'user_id' => $user->id,
            'id' => $user->id + 1,
        ];
        $book = Book::factory()
            ->create($bookValues);
        $reviewValues = [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ];
        $review = Review::factory()
            ->create($reviewValues);

        $reviews = $user->reviews;

        $reviewIds = $reviews->pluck('id')
            ->all();
        $this->assertContainsOnlyInstancesOf(Review::class, $reviews);
        $this->assertSame([$review->id], $reviewIds);
    }

    /**
     * ほかの会員だけがレビューを書いているとき、レビューを書いていない会員の `reviews` を読むと、レビューが返らないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_reviews_excludes_other_users_reviews(): void
    {
        [$user, $owner] = User::factory()
            ->count(2)
            ->create();
        $bookValues = [
            'user_id' => $owner->id,
        ];
        $book = Book::factory()
            ->create($bookValues);
        $reviewValues = [
            'user_id' => $owner->id,
            'book_id' => $book->id,
        ];
        Review::factory()
            ->create($reviewValues);

        $reviews = $user->reviews;

        $reviewIds = $reviews->pluck('id')
            ->all();
        $this->assertSame([], $reviewIds);
    }

    /**
     * 書籍をお気に入りに足した会員の `favoriteBooks` を読むと、その書籍が返り、中間のテーブルの `created_at` に `favorites` に入れた日時が入ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_favorite_books_returns_favorited_books(): void
    {
        $user = User::factory()
            ->create();
        // 会員と書籍の番号が同じだと、`favoriteBooks()` が2つを取り違えても気づけないため、違う番号にする。
        $bookValues = [
            'user_id' => $user->id,
            'id' => $user->id + 1,
        ];
        $book = Book::factory()
            ->create($bookValues);
        $favorite = [
            'user_id' => $user->id,
            'book_id' => $book->id,
            'created_at' => '2026-12-21 10:00:00',
            'updated_at' => '2026-12-21 10:00:00',
        ];
        DB::table('favorites')
            ->insert($favorite);

        $favoriteBooks = $user->favoriteBooks;

        $favoriteBookIds = $favoriteBooks->pluck('id')
            ->all();
        $this->assertContainsOnlyInstancesOf(Book::class, $favoriteBooks);
        $this->assertSame([$book->id], $favoriteBookIds);
        $this->assertSame('2026-12-21 10:00:00', (string) $favoriteBooks->first()->pivot->created_at);
    }

    /**
     * ほかの会員だけが書籍をお気に入りに足しているとき、お気に入りのない会員の `favoriteBooks` を読むと、書籍が返らないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_favorite_books_excludes_other_users_favorites(): void
    {
        [$user, $owner] = User::factory()
            ->count(2)
            ->create();
        $bookValues = [
            'user_id' => $owner->id,
        ];
        $book = Book::factory()
            ->create($bookValues);
        $favorite = [
            'user_id' => $owner->id,
            'book_id' => $book->id,
        ];
        DB::table('favorites')
            ->insert($favorite);

        $favoriteBooks = $user->favoriteBooks;

        $favoriteBookIds = $favoriteBooks->pluck('id')
            ->all();
        $this->assertSame([], $favoriteBookIds);
    }

    /**
     * レビューにいいねした会員の `likedReviews` を読むと、いいねしたレビューが返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_liked_reviews_returns_liked_reviews(): void
    {
        // `likedReviews()` が書いたレビューではなくいいねしたレビューを返すことを確かめるため、いいねする会員とレビューを書く会員を別にする。
        [$user, $owner] = User::factory()
            ->count(2)
            ->create();
        $bookValues = [
            'user_id' => $owner->id,
        ];
        $book = Book::factory()
            ->create($bookValues);
        // 会員とレビューの番号が同じだと、`likedReviews()` が2つを取り違えても気づけないため、違う番号にする。
        $reviewValues = [
            'user_id' => $owner->id,
            'book_id' => $book->id,
            'id' => $owner->id + 1,
        ];
        $review = Review::factory()
            ->create($reviewValues);
        $like = [
            'user_id' => $user->id,
            'review_id' => $review->id,
        ];
        DB::table('review_likes')
            ->insert($like);

        $likedReviews = $user->likedReviews;

        $likedReviewIds = $likedReviews->pluck('id')
            ->all();
        $this->assertContainsOnlyInstancesOf(Review::class, $likedReviews);
        $this->assertSame([$review->id], $likedReviewIds);
    }

    /**
     * ほかの会員だけがレビューにいいねしているとき、いいねのない会員の `likedReviews` を読むと、レビューが返らないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_liked_reviews_excludes_other_users_likes(): void
    {
        [$user, $liker] = User::factory()
            ->count(2)
            ->create();
        $bookValues = [
            'user_id' => $user->id,
        ];
        $book = Book::factory()
            ->create($bookValues);
        $reviewValues = [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ];
        $review = Review::factory()
            ->create($reviewValues);
        $like = [
            'user_id' => $liker->id,
            'review_id' => $review->id,
        ];
        DB::table('review_likes')
            ->insert($like);

        $likedReviews = $user->likedReviews;

        $likedReviewIds = $likedReviews->pluck('id')
            ->all();
        $this->assertSame([], $likedReviewIds);
    }
}
