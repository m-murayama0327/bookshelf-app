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
        $values = ['rating' => 5, 'comment' => '猫の目から見た人間の姿がおかしくて、何度も笑いました。'];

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
        $values = ['user_id' => 2, 'book_id' => 3];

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
        // レビューを書いていない1人目の会員も作るのは、`user()` が書いた会員と違う会員を返す誤りを見分けるため。
        [$owner, $reviewer] = User::factory()->count(2)->create();
        // 書籍の番号を2人目の会員の番号と違う値にするのは、`user()` が会員の番号の代わりに書籍の番号で探す誤りを見分けるため。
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
        $owner = User::factory()->create();
        // レビューのない1冊目の書籍も作るのは、`book()` がレビューした書籍と違う書籍を返す誤りを見分けるため。
        $firstBookValues = [
            'user_id' => $owner->id,
        ];
        $firstBook = Book::factory()
            ->create($firstBookValues);
        // 2冊目の書籍の番号を会員の番号と違う値にするのは、`book()` が書籍の番号の代わりに会員の番号で探す誤りを見分けるため。
        // 2冊目の書籍の番号を1冊目の書籍の番号とも違う値にするのは、同じ番号の書籍を2冊作ろうとしてテストが止まらないようにするため。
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
        // いいねした会員をレビューを書いた会員と別にするのは、`likedByUsers()` がいいねした会員の代わりに書いた会員を返す誤りを見分けるため。
        [$owner, $liker] = User::factory()->count(2)->create();
        $bookValues = [
            'user_id' => $owner->id,
        ];
        $book = Book::factory()
            ->create($bookValues);
        // レビューの番号を会員の番号と違う値にするのは、`likedByUsers()` が会員の番号とレビューの番号を取り違えて探す誤りを見分けるため。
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
        [$owner, $reviewer] = User::factory()->count(2)->create();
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
