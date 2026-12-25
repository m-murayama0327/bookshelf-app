<?php

namespace Tests\Unit\App\Http\Resources;

use App\Http\Resources\GenreResource;
use App\Models\Book;
use App\Models\Genre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenreResourceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 紐付く書籍の数を付けて読んだジャンルを渡すと、`toArray()` がジャンルの番号とジャンル名だけを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_to_array_returns_id_and_name(): void
    {
        $genreValues = [
            'name' => '小説',
        ];
        $createdGenre = Genre::factory()
            ->create($genreValues);
        Book::factory()
            ->hasAttached($createdGenre)
            ->create();
        // ジャンルの値を全部返す誤りがあると `books_count` が入ってテストが落ちるため、紐付く書籍の数を付けて読む。
        $genre = Genre::withCount('books')
            ->findOrFail($createdGenre->id);

        $items = (new GenreResource($genre))->resolve();

        $expectedItems = [
            'id' => $genre->id,
            'name' => '小説',
        ];
        $this->assertSame($expectedItems, $items);
    }
}
