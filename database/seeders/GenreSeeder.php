<?php

namespace Database\Seeders;

use App\Models\Genre;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GenreSeeder extends Seeder
{
    /**
     * 要件で決まったジャンルを入れる。
     *
     * @return void 返す値はない
     */
    public function run(): void
    {
        $names = ['小説', 'ビジネス', '技術書', '自己啓発', 'エッセイ', '歴史', '科学', '芸術', '料理', '旅行'];
        $createGenre = function (string $name) {
            $genreValues = [
                'name' => $name,
            ];
            // 何度動かしても同じジャンルが2件にならないように、名前で探して、なければ作る。
            Genre::firstOrCreate($genreValues);
        };

        DB::transaction(fn () => collect($names)->each($createGenre));
    }
}
