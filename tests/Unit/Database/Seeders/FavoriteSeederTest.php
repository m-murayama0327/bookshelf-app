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
     * 会員、ジャンル、書籍の初期データを入れた後に `run()` を呼ぶと、どの会員にも要件で決まった範囲の冊数のお気に入りが入ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_favorites_are_seeded_for_each_user(): void
    {
        // `run()` が会員をメールアドレスで、書籍を ISBN で探すため、先に会員と書籍を入れる。
        // 書籍の初期データがジャンルを使うため、書籍より先にジャンルを入れる。
        $this->seed([UserSeeder::class, GenreSeeder::class, BookSeeder::class]);

        $this->seed(FavoriteSeeder::class);

        $emailsOutOfRange = User::withCount('favoriteBooks')
            ->get()
            ->reject(fn (User $user) => $user->favorite_books_count >= 3 && $user->favorite_books_count <= 5)
            ->pluck('email')
            ->all();
        $this->assertSame([], $emailsOutOfRange);
    }

    /**
     * 最初の会員のお気に入りに書籍を1冊入れた後に `run()` を呼ぶと、前から入れたお気に入りの行が消えずに残ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_existing_favorites_are_kept(): void
    {
        $this->seed([UserSeeder::class, GenreSeeder::class, BookSeeder::class]);
        $userId = User::where('email', 'yamada@example.com')
            ->value('id');
        // 前からあるお気に入りが `run()` の後も残ることを確かめるため、`run()` が入れないお気に入り（山田の火花）を先に入れておく。
        $bookId = Book::where('isbn', '9784163902302')
            ->value('id');
        $row = [
            'user_id' => $userId,
            'book_id' => $bookId,
        ];
        DB::table('favorites')
            ->insert($row);

        $this->seed(FavoriteSeeder::class);

        $this->assertDatabaseHas('favorites', $row);
    }
}
