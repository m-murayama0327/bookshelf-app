<?php

namespace Tests\Unit\App\Http\Resources;

use App\Http\Resources\ReviewResource;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewResourceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 投稿者を一緒に読んだレビューを渡すと、`toArray()` がレビューの番号、投稿者名、評価、コメント、ISO 8601 の形の投稿日時を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_to_array_returns_review_items(): void
    {
        $reviewerValues = [
            'name' => '山田太郎',
        ];
        $reviewer = User::factory()
            ->create($reviewerValues);
        $reviewValues = [
            'user_id' => $reviewer->id,
            'rating' => 4,
            'comment' => '面白かった',
            'created_at' => '2026-12-20 10:00:00',
        ];
        $createdReview = Review::factory()
            ->create($reviewValues);
        $review = Review::with('user')
            ->findOrFail($createdReview->id);

        $items = (new ReviewResource($review))->resolve();

        $this->assertSame($review->id, $items['id'] ?? null);
        $this->assertSame('山田太郎', $items['user_name'] ?? null);
        $this->assertSame(4, $items['rating'] ?? null);
        $this->assertSame('面白かった', $items['comment'] ?? null);
        // `config/app.php` の時刻帯を日本の時刻にしているため、期待する投稿日時に `+09:00` を付ける。
        $this->assertSame('2026-12-20T10:00:00+09:00', $items['created_at'] ?? null);
    }
}
