<?php

namespace Tests\Unit\Database\Seeders;

use App\Models\Review;
use App\Models\User;
use Database\Seeders\BookSeeder;
use Database\Seeders\GenreSeeder;
use Database\Seeders\ReviewLikeSeeder;
use Database\Seeders\ReviewSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReviewLikeSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 会員、ジャンル、書籍、レビューの初期データを入れ、いいねの行がない状態で `run()` を呼ぶと、いいねが0〜3件のレビューが8件ずつでき、どのいいねもレビューを書いた会員のものでないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_review_likes_are_seeded_without_own_reviews(): void
    {
        // 先に会員、ジャンル、書籍、レビューを入れるのは、`run()` が会員をメールアドレスで探してレビューにいいねを足し、レビューの初期データが会員と書籍を使うため。
        $this->seed([UserSeeder::class, GenreSeeder::class, BookSeeder::class, ReviewSeeder::class]);

        $this->seed(ReviewLikeSeeder::class);

        $expectedReviewCounts = [
            0 => 8,
            1 => 8,
            2 => 8,
            3 => 8,
        ];
        $reviewCounts = Review::withCount('likedByUsers')
            ->get()
            ->pluck('liked_by_users_count')
            ->countBy()
            ->sortKeys()
            ->all();
        $selfLikedReviewCount = Review::whereHas('likedByUsers', fn (Builder $query) => $query->whereColumn('review_likes.user_id', 'reviews.user_id'))
            ->count();
        $this->assertSame($expectedReviewCounts, $reviewCounts);
        $this->assertSame(0, $selfLikedReviewCount);
    }

    /**
     * 最初のレビューにそれを書いていない会員のいいねを1件入れた後に `run()` を呼ぶと、前から入れたいいねの行が消えずに残ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_existing_review_likes_are_kept(): void
    {
        $this->seed([UserSeeder::class, GenreSeeder::class, BookSeeder::class, ReviewSeeder::class]);
        $userId = User::where('email', 'suzuki@example.com')
            ->value('id');
        // 最初のレビュー（山田の吾輩は猫であるのレビュー）を選ぶのは、`run()` がいいねを0件にするレビューで、`run()` が入れ直した行と見分けるため。
        $reviewId = Review::orderBy('id')
            ->value('id');
        $row = [
            'user_id' => $userId,
            'review_id' => $reviewId,
        ];
        DB::table('review_likes')->insert($row);

        $this->seed(ReviewLikeSeeder::class);

        $this->assertDatabaseHas('review_likes', $row);
    }

    /**
     * 会員の初期データにない会員を1人入れた後に初期データを入れて `run()` を呼ぶと、その会員のいいねの行ができないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_users_outside_seed_data_do_not_like_reviews(): void
    {
        // 初期データにない会員を会員の初期データより先に入れるのは、その会員に最初の番号を付け、初期データの会員の番号を1つずつずらしても、`run()` が初期データの5人だけからいいねする会員を選ぶかを見分けるため。
        $outsiderValues = [
            'email' => 'outsider@example.com',
        ];
        $outsider = User::factory()
            ->create($outsiderValues);
        $this->seed([UserSeeder::class, GenreSeeder::class, BookSeeder::class, ReviewSeeder::class]);

        $this->seed(ReviewLikeSeeder::class);

        $likeCount = DB::table('review_likes')
            ->where('user_id', $outsider->id)
            ->count();
        $this->assertSame(0, $likeCount);
    }
}
