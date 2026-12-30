<?php

namespace Tests\Unit\Database\Seeders;

use App\Models\Genre;
use Database\Seeders\GenreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Throwable;

class GenreSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * `genres` が空の状態で `run()` を呼ぶと、要件で決まった10件のジャンルが入ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_genres_are_seeded(): void
    {
        $this->seed(GenreSeeder::class);

        $expectedNames = ['小説', 'ビジネス', '技術書', '自己啓発', 'エッセイ', '歴史', '科学', '芸術', '料理', '旅行'];
        $names = Genre::orderBy('id')
            ->pluck('name')
            ->all();
        $this->assertSame($expectedNames, $names);
    }

    /**
     * `run()` を2回呼んでも、同じ名前のジャンルが増えず、`genres` が1回目の後の件数のままになることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_genres_are_not_duplicated_on_second_run(): void
    {
        $this->seed(GenreSeeder::class);
        $error = null;

        try {
            $this->seed(GenreSeeder::class);
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $this->assertNull($error);
        $this->assertSame(10, Genre::count());
    }
}
