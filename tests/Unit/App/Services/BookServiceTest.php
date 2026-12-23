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
     * タイトルだけを変えて更新すると、`update()` がジャンルの紐付けを残したままタイトルを変えることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_updates_book_and_keeps_unchanged_genre(): void
    {
        [$book, $values] = $this->prepareBookAndValues(['title' => '坊っちゃん']);
        $service = new BookService;

        $service->update($book, $values);

        $this->assertDatabaseHas('books', ['id' => $book->id, 'title' => '坊っちゃん']);
        $this->assertDatabaseHas('book_genre', ['book_id' => $book->id, 'genre_id' => 1]);
    }

    /**
     * 別のジャンルを選んで更新すると、`update()` が紐付けをそのジャンルだけに置き換えることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_replaces_genres(): void
    {
        [$book, $values] = $this->prepareBookAndValues(['genres' => [2]]);
        Genre::factory()->create(['id' => 2]);
        $service = new BookService;

        $service->update($book, $values);

        $this->assertDatabaseHas('book_genre', ['book_id' => $book->id, 'genre_id' => 2]);
        $this->assertDatabaseMissing('book_genre', ['book_id' => $book->id, 'genre_id' => 1]);
    }

    /**
     * ないジャンルを選んで更新すると、`update()` がタイトルの書き換えも取り消すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_rolls_back_update_when_genre_is_missing(): void
    {
        [$book, $values] = $this->prepareBookAndValues(['title' => '坊っちゃん', 'genres' => [2]]);
        $service = new BookService;
        $exception = null;

        try {
            $service->update($book, $values);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('foreign key constraint fails', $exception->getMessage());
        // 取り消しはデータベースの行だけを戻し、手元の `$book` は書き換えたタイトルのまま残るので、書き換える前のタイトルと比べる。
        $this->assertDatabaseHas('books', ['id' => $book->id, 'title' => '吾輩は猫である']);
        $this->assertDatabaseHas('book_genre', ['book_id' => $book->id, 'genre_id' => 1]);
    }

    /**
     * ほかの会員の `user_id` を送って更新しても、`update()` が登録者を変えないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_keeps_owner_when_user_id_is_sent(): void
    {
        $otherUser = User::factory()->create();
        [$book, $values] = $this->prepareBookAndValues(['user_id' => $otherUser->id]);
        // `update()` が誤って登録者を書き換えると手元の `$book` も同じ番号になるので、書き換える前の登録者の番号を取っておいて比べる。
        $ownerId = $book->user_id;
        $service = new BookService;

        $service->update($book, $values);

        $this->assertDatabaseHas('books', ['id' => $book->id, 'user_id' => $ownerId]);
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

    /**
     * ジャンルに紐付いた更新する書籍と、その書籍の更新で渡す値を作って返す。
     *
     * @param  array<string, mixed>  $overrides  書籍を更新できる値から変える項目と値の組
     * @return array{0: Book, 1: array<string, mixed>} 更新する書籍と、`update()` に渡す値
     */
    private function prepareBookAndValues(array $overrides = []): array
    {
        $genre = Genre::factory()->create(['id' => 1]);
        $book = Book::factory()->create(['title' => '吾輩は猫である']);
        $book->genres()->attach($genre);

        return [$book, array_merge([
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
            'isbn' => $book->isbn,
            'published_date' => '2026-12-15',
            'genres' => [1],
        ], $overrides)];
    }
}
