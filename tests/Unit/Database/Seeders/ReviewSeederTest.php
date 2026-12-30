<?php

namespace Tests\Unit\Database\Seeders;

use App\Models\Book;
use App\Models\Review;
use Database\Seeders\BookSeeder;
use Database\Seeders\GenreSeeder;
use Database\Seeders\ReviewSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 会員、ジャンル、書籍の初期データを入れた後に `run()` を呼ぶと、32件のレビューが、同じ会員と書籍の組を重ねずに、どの書籍にも2〜4件、評価は3〜5、コメントは空でない形で入ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_reviews_are_seeded(): void
    {
        // 先に会員、ジャンル、書籍を入れるのは、`run()` が会員をメールアドレスで、書籍を ISBN で探し、書籍の初期データがジャンルを使うため。
        $this->seed([UserSeeder::class, GenreSeeder::class, BookSeeder::class]);

        $this->seed(ReviewSeeder::class);

        $reviews = Review::all();
        $titlesOutOfRange = Book::withCount('reviews')
            ->get()
            ->reject(fn (Book $book) => $book->reviews_count >= 2 && $book->reviews_count <= 4)
            ->pluck('title')
            ->all();
        $ratingsOutOfRange = $reviews->pluck('rating')
            ->reject(fn (int $rating) => $rating >= 3 && $rating <= 5)
            ->values()
            ->all();
        $uncommentedReviewIds = $reviews->reject(fn (Review $review) => filled($review->comment))
            ->pluck('id')
            ->all();
        $this->assertCount(32, $reviews);
        $this->assertCount(32, $reviews->unique(fn (Review $review) => [$review->user_id, $review->book_id]));
        $this->assertSame([], $titlesOutOfRange);
        $this->assertSame([], $ratingsOutOfRange);
        $this->assertSame([], $uncommentedReviewIds);
    }
}
