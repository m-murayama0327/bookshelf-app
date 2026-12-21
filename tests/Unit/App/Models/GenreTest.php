<?php

namespace Tests\Unit\App\Models;

use App\Models\Genre;
use Tests\TestCase;

class GenreTest extends TestCase
{
    /**
     * `new Genre()` に `name` のキーの配列を渡すと、`name` に渡した値が入ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_name_is_mass_assigned(): void
    {
        $values = ['name' => '小説'];

        $genre = new Genre($values);

        $this->assertSame('小説', $genre->name);
    }
}
