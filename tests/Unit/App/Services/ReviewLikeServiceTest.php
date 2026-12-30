<?php

namespace Tests\Unit\App\Services;

use App\Models\Review;
use App\Models\User;
use App\Services\ReviewLikeService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Throwable;

class ReviewLikeServiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * いいねがないときに、会員がレビューにいいねすると、`toggle()` がいいねを足して追加したと返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_toggle_adds_like(): void
    {
        [$liker, $review] = $this->prepareLikerAndReview();
        $service = new ReviewLikeService;

        $isAdded = $service->toggle($liker, $review);

        $like = [
            'user_id' => $liker->id,
            'review_id' => $review->id,
        ];
        $this->assertTrue($isAdded);
        $this->assertDatabaseHas('review_likes', $like);
    }

    /**
     * 会員がいいねしたレビューに、その会員がもう一度いいねすると、`toggle()` がいいねを外して解除したと返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_toggle_removes_like(): void
    {
        [$liker, $review] = $this->prepareLikerAndReview();
        $review->likedByUsers()->attach($liker->id);
        $service = new ReviewLikeService;

        $isAdded = $service->toggle($liker, $review);

        $like = [
            'user_id' => $liker->id,
            'review_id' => $review->id,
        ];
        $this->assertFalse($isAdded);
        $this->assertDatabaseMissing('review_likes', $like);
    }

    /**
     * 会員が別のレビューにだけいいねしているときに、その会員がレビューにいいねすると、`toggle()` が別のレビューのいいねを残したまま足すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_toggle_adds_when_other_review_is_liked(): void
    {
        [$liker, $review] = $this->prepareLikerAndReview();
        $otherReview = Review::factory()->create();
        $otherReview->likedByUsers()->attach($liker->id);
        $service = new ReviewLikeService;

        $isAdded = $service->toggle($liker, $review);

        $like = [
            'user_id' => $liker->id,
            'review_id' => $review->id,
        ];
        $otherReviewLike = [
            'user_id' => $liker->id,
            'review_id' => $otherReview->id,
        ];
        $this->assertTrue($isAdded);
        $this->assertDatabaseHas('review_likes', $like);
        $this->assertDatabaseHas('review_likes', $otherReviewLike);
    }

    /**
     * ほかの会員だけが同じレビューにいいねしているときに、会員がそのレビューにいいねすると、`toggle()` がほかの会員のいいねを残したまま足すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_toggle_adds_when_other_user_likes_same_review(): void
    {
        [$liker, $review] = $this->prepareLikerAndReview();
        $otherUser = User::factory()->create();
        $review->likedByUsers()->attach($otherUser->id);
        $service = new ReviewLikeService;

        $isAdded = $service->toggle($liker, $review);

        $like = [
            'user_id' => $liker->id,
            'review_id' => $review->id,
        ];
        $otherUserLike = [
            'user_id' => $otherUser->id,
            'review_id' => $review->id,
        ];
        $this->assertTrue($isAdded);
        $this->assertDatabaseHas('review_likes', $like);
        $this->assertDatabaseHas('review_likes', $otherUserLike);
    }

    /**
     * いいねがないと確かめた直後に同じいいねが入ったときに、会員がレビューにいいねすると、`toggle()` が一意の制約の違反を受け止めて追加したと返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_toggle_treats_duplicate_insert_as_added(): void
    {
        [$liker, $review] = $this->prepareLikerAndReview();
        $service = new ReviewLikeService;
        $like = [
            'user_id' => $liker->id,
            'review_id' => $review->id,
        ];
        // 同時に押された2回目のいいねをテストで起こせないので、いいねの行を書き込む直前に同じ行を1回だけ入れる。
        $insertSameLikeOnce = function (string $query) use ($like, &$isInserted) {
            if (! $isInserted && str_starts_with($query, 'insert into `review_likes`')) {
                $isInserted = true;
                DB::table('review_likes')
                    ->insert($like);
            }
        };
        DB::beforeExecuting($insertSameLikeOnce);

        $error = null;

        try {
            $isAdded = $service->toggle($liker, $review);
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $likeCount = DB::table('review_likes')
            ->where('user_id', $liker->id)
            ->where('review_id', $review->id)
            ->count();
        $this->assertNull($error);
        $this->assertTrue($isAdded);
        $this->assertSame(1, $likeCount);
    }

    /**
     * いいねがないと確かめた直後にレビューが消されたときに、会員がそのレビューにいいねすると、`toggle()` が外部キーの制約の違反を受け止めずに投げることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_toggle_throws_when_review_is_deleted(): void
    {
        [$liker, $review] = $this->prepareLikerAndReview();
        $service = new ReviewLikeService;
        $exception = null;
        // 同時に送られたレビューの削除をテストで起こせないので、いいねの行を書き込む直前にレビューを消す。
        $deleteReviewBeforeInsert = function (string $query) use ($review) {
            if (str_starts_with($query, 'insert into `review_likes`')) {
                Review::whereKey($review->id)->delete();
            }
        };
        DB::beforeExecuting($deleteReviewBeforeInsert);

        try {
            $service->toggle($liker, $review);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('foreign key constraint fails', $exception->getMessage());
        $this->assertDatabaseCount('review_likes', 0);
    }

    /**
     * いいねする会員といいねされるレビューを1件ずつ作って返す。
     *
     * @return array{0: User, 1: Review} いいねする会員と、いいねされるレビュー
     */
    private function prepareLikerAndReview(): array
    {
        $liker = User::factory()
            ->create();
        $review = Review::factory()
            ->create();

        return [$liker, $review];
    }
}
