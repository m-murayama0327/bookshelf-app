<?php

namespace Database\Factories;

use App\Models\Genre;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Genre>
 */
class GenreFactory extends Factory
{
    /**
     * テスト用のジャンルを1つ作るときに、カラムごとに入れる値を返す。
     *
     * @return array<string, mixed> カラムの名前と入れる値の組
     */
    public function definition(): array
    {
        $name = fake()->unique()
            ->word();

        return [
            'name' => $name,
        ];
    }
}
