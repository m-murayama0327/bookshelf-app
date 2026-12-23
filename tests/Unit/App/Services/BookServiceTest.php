<?php

namespace Tests\Unit\App\Services;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use App\Services\BookService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Throwable;

class BookServiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 書籍を登録すると、`create()` が渡した会員を登録者にしてジャンルを紐付けることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_creates_book_with_genre(): void
    {
        $owner = User::factory()->create();
        $values = $this->prepareValues();
        $service = new BookService;

        $book = $service->create($owner, $values);

        $this->assertSame(Book::sole()->id, $book->id);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'user_id' => $owner->id, 'title' => '吾輩は猫である']);
        $this->assertDatabaseHas('book_genre', ['book_id' => $book->id, 'genre_id' => 1]);
    }

    /**
     * ないジャンルを選んで登録すると、`create()` が作った書籍も取り消すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_rolls_back_book_when_genre_is_missing(): void
    {
        $owner = User::factory()->create();
        $values = $this->prepareValues(hasSelectedGenre: false);
        $service = new BookService;
        $exception = null;

        try {
            $service->create($owner, $values);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('foreign key constraint fails', $exception->getMessage());
        $this->assertDatabaseCount('books', 0);
    }

    /**
     * 渡す値が選ぶジャンルを作り、書籍を作れる値に、渡した値を上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  書籍を作れる値から変える項目と値の組
     * @param  bool  $hasSelectedGenre  渡す値が選ぶジャンルを作るか
     * @return array<string, mixed> `create()` に渡す値
     */
    private function prepareValues(array $overrides = [], bool $hasSelectedGenre = true): array
    {
        // テストごとに書籍を作れる状態から1つだけ変えて試せるように、渡す値が選ぶジャンルも値と一緒にここで作る。
        if ($hasSelectedGenre) {
            Genre::factory()->create(['id' => 1]);
        }

        return array_merge([
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
            'isbn' => '9784167158057',
            'published_date' => '2026-12-15',
            'genres' => [1],
        ], $overrides);
    }
}
