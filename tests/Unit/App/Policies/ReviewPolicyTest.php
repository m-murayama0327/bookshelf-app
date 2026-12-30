<?php

namespace Tests\Unit\App\Policies;

use App\Models\Review;
use App\Models\User;
use App\Policies\ReviewPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewPolicyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * レビューの投稿者とそのレビューを渡して `update()` を呼ぶと、`true` を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_allows_reviewer(): void
    {
        $review = Review::factory()
            ->create();
        $policy = new ReviewPolicy;

        $isAllowed = $policy->update($review->user, $review);

        $this->assertTrue($isAllowed);
    }

    /**
     * レビューの投稿者でない会員とそのレビューを渡して `update()` を呼ぶと、`false` を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_denies_other_user(): void
    {
        $review = Review::factory()
            ->create();
        $otherUser = User::factory()
            ->create();
        $policy = new ReviewPolicy;

        $isAllowed = $policy->update($otherUser, $review);

        $this->assertFalse($isAllowed);
    }

    /**
     * レビューの投稿者とそのレビューを渡して `delete()` を呼ぶと、`true` を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_delete_allows_reviewer(): void
    {
        $review = Review::factory()
            ->create();
        $policy = new ReviewPolicy;

        $isAllowed = $policy->delete($review->user, $review);

        $this->assertTrue($isAllowed);
    }

    /**
     * レビューの投稿者でない会員とそのレビューを渡して `delete()` を呼ぶと、`false` を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_delete_denies_other_user(): void
    {
        $review = Review::factory()
            ->create();
        $otherUser = User::factory()
            ->create();
        $policy = new ReviewPolicy;

        $isAllowed = $policy->delete($otherUser, $review);

        $this->assertFalse($isAllowed);
    }
}
