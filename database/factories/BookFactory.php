<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    /**
     * テスト用の書籍を1冊作るときに、カラムごとに入れる値を返す。
     *
     * @return array<string, mixed> カラムの名前と入れる値の組
     */
    public function definition(): array
    {
        $isbn = fake()->unique()
            ->isbn13();

        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'author' => fake()->name(),
            'isbn' => $isbn,
            'published_date' => fake()->date(),
            'description' => fake()->paragraph(),
        ];
    }
}
