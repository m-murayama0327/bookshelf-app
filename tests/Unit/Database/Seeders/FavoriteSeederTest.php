<?php

namespace Tests\Unit\Database\Seeders;

use App\Models\Book;
use App\Models\User;
use Database\Seeders\BookSeeder;
use Database\Seeders\FavoriteSeeder;
use Database\Seeders\GenreSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FavoriteSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 会員、ジャンル、書籍の初期データを入れ、お気に入りの行がない状態で `run()` を呼ぶと、どの会員にも3〜5冊のお気に入りの行が入ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_favorites_are_seeded_for_each_user(): void
    {
        // 先に会員、ジャンル、書籍を入れるのは、`run()` が会員をメールアドレスで、書籍を ISBN で探し、書籍の初期データがジャンルを使うため。
        $this->seed([UserSeeder::class, GenreSeeder::class, BookSeeder::class]);

        $this->seed(FavoriteSeeder::class);

        $this->assertSame(
            [],
            User::withCount('favoriteBooks')->get()
                ->reject(fn (User $user) => $user->favorite_books_count >= 3 && $user->favorite_books_count <= 5)
                ->pluck('email')
                ->all()
        );
    }

    /**
     * 最初の会員のお気に入りに書籍を1冊入れた後に `run()` を呼ぶと、前から入れたお気に入りの行が消えずに残ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_existing_favorites_are_kept(): void
    {
        $this->seed([UserSeeder::class, GenreSeeder::class, BookSeeder::class]);
        $row = [
            'user_id' => User::where('email', 'yamada@example.com')->value('id'),
            // 前から入れる書籍を火花にするのは、`run()` が最初の会員（山田）に入れる5冊に入っていない書籍で、`run()` が入れ直した行と見分けるため。
            'book_id' => Book::where('isbn', '9784163902302')->value('id'),
        ];
        DB::table('favorites')->insert($row);

        $this->seed(FavoriteSeeder::class);

        $this->assertDatabaseHas('favorites', $row);
    }
}
