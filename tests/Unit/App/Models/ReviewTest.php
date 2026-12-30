<?php

namespace Tests\Unit\App\Models;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    /**
     * `new Review()` に `rating` と `comment` のキーの配列を渡すと、どちらのキーにも渡した値が入ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_fillable_keys_are_mass_assigned(): void
    {
        $values = [
            'rating' => 5,
            'comment' => '猫の目から見た人間の姿がおかしくて、何度も笑いました。',
        ];

        $review = new Review($values);

        $this->assertSame(5, $review->rating);
        $this->assertSame('猫の目から見た人間の姿がおかしくて、何度も笑いました。', $review->comment);
    }

    /**
     * `new Review()` に `user_id` と `book_id` のキーの配列を渡しても、どちらのキーにも値が入らないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guarded_keys_are_not_mass_assigned(): void
    {
        $values = [
            'user_id' => 2,
            'book_id' => 3,
        ];

        $review = new Review($values);

        $this->assertNull($review->user_id);
        $this->assertNull($review->book_id);
    }

    /**
     * レビューを書いていない会員もいるとき、レビューの `user` を読むと、レビューを書いた会員が返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_user_returns_review_author(): void
    {
        // `user()` が最初に作った会員ではなくレビューを書いた会員を返すことを確かめるため、レビューを書く会員より先にほかの会員を1人作る。
        [$owner, $reviewer] = User::factory()
            ->count(2)
            ->create();
        // レビューを書く会員と書籍の番号が同じだと、`user()` が2つを取り違えても気づけないため、違う番号にする。
        $bookValues = [
            'user_id' => $owner->id,
            'id' => $reviewer->id + 1,
        ];
        $book = Book::factory()
            ->create($bookValues);
        $reviewValues = [
            'user_id' => $reviewer->id,
            'book_id' => $book->id,
        ];
        $review = Review::factory()
            ->create($reviewValues);

        $returnedUser = $review->user;

        $this->assertSame($reviewer->id, $returnedUser?->id);
    }

    /**
     * レビューのない書籍もあるとき、レビューの `book` を読むと、レビューした書籍が返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_book_returns_reviewed_book(): void
    {
        $owner = User::factory()
            ->create();
        // `book()` が最初に作った書籍ではなくレビューのある書籍を返すことを確かめるため、レビューのない書籍を先に1冊作る。
        $firstBookValues = [
            'user_id' => $owner->id,
        ];
        $firstBook = Book::factory()
            ->create($firstBookValues);
        // 書籍と会員の番号が同じだと、`book()` が2つを取り違えても気づけないため、2冊目の書籍を会員と違う番号にする。
        // 同じ番号の書籍は2冊作れないため、2冊目の書籍の番号を1冊目の書籍の番号とも違う値にする。
        $reviewedBookValues = [
            'user_id' => $owner->id,
            'id' => max($owner->id, $firstBook->id) + 1,
        ];
        $reviewedBook = Book::factory()
            ->create($reviewedBookValues);
        $reviewValues = [
            'user_id' => $owner->id,
            'book_id' => $reviewedBook->id,
        ];
        $review = Review::factory()
            ->create($reviewValues);

        $returnedBook = $review->book;

        $this->assertSame($reviewedBook->id, $returnedBook?->id);
    }

    /**
     * 会員がいいねしたレビューの `likedByUsers` を読むと、いいねした会員が返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_liked_by_users_returns_liking_users(): void
    {
        // `likedByUsers()` がレビューを書いた会員ではなくいいねした会員を返すことを確かめるため、いいねする会員とレビューを書く会員を別にする。
        [$owner, $liker] = User::factory()
            ->count(2)
            ->create();
        $bookValues = [
            'user_id' => $owner->id,
        ];
        $book = Book::factory()
            ->create($bookValues);
        // いいねする会員とレビューの番号が同じだと、`likedByUsers()` が2つを取り違えても気づけないため、違う番号にする。
        $reviewValues = [
            'user_id' => $owner->id,
            'book_id' => $book->id,
            'id' => $liker->id + 1,
        ];
        $review = Review::factory()
            ->create($reviewValues);
        $like = [
            'user_id' => $liker->id,
            'review_id' => $review->id,
        ];
        DB::table('review_likes')
            ->insert($like);

        $likedByUsers = $review->likedByUsers;

        $likedByUserIds = $likedByUsers->pluck('id')
            ->all();
        $this->assertContainsOnlyInstancesOf(User::class, $likedByUsers);
        $this->assertSame([$liker->id], $likedByUserIds);
    }

    /**
     * 会員がほかのレビューにだけいいねしているとき、いいねのないレビューの `likedByUsers` を読むと、会員が返らないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_liked_by_users_excludes_other_reviews_likes(): void
    {
        [$owner, $reviewer] = User::factory()
            ->count(2)
            ->create();
        $bookValues = [
            'user_id' => $owner->id,
        ];
        $book = Book::factory()
            ->create($bookValues);
        $likedReviewValues = [
            'user_id' => $owner->id,
            'book_id' => $book->id,
        ];
        $likedReview = Review::factory()
            ->create($likedReviewValues);
        $reviewValues = [
            'user_id' => $reviewer->id,
            'book_id' => $book->id,
        ];
        $review = Review::factory()
            ->create($reviewValues);
        $like = [
            'user_id' => $reviewer->id,
            'review_id' => $likedReview->id,
        ];
        DB::table('review_likes')
            ->insert($like);

        $likedByUsers = $review->likedByUsers;

        $likedByUserIds = $likedByUsers->pluck('id')
            ->all();
        $this->assertSame([], $likedByUserIds);
    }
}
