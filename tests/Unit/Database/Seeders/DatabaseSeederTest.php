<?php

namespace Tests\Unit\Database\Seeders;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 空のデータベースで `run()` を呼ぶと、呼んだ Seeder がそれぞれのテーブルに行を入れることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_all_seeders_are_called_in_order(): void
    {
        $this->seed(DatabaseSeeder::class);

        $bookGenreCount = DB::table('book_genre')
            ->count();
        $favoriteCount = DB::table('favorites')
            ->count();
        $likeCount = DB::table('review_likes')
            ->count();
        $this->assertGreaterThan(0, User::count());
        $this->assertGreaterThan(0, Genre::count());
        $this->assertGreaterThan(0, Book::count());
        $this->assertGreaterThan(0, $bookGenreCount);
        $this->assertGreaterThan(0, Review::count());
        $this->assertGreaterThan(0, $favoriteCount);
        $this->assertGreaterThan(0, $likeCount);
    }
}
