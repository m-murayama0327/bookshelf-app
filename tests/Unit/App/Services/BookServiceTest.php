<?php

namespace Tests\Unit\App\Services;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use App\Services\BookService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

        $expectedRow = [
            'id' => $book->id,
            'user_id' => $owner->id,
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
            'isbn' => '9784167158057',
            'published_date' => '2026-12-15',
            'description' => '名前のない猫が、人間たちの暮らしを語る小説。',
            'image_url' => 'https://placehold.co/200x300/e2e8f0/475569?text=1',
        ];
        $expectedBookGenre = [
            'book_id' => $book->id,
            'genre_id' => 1,
        ];
        $this->assertDatabaseCount('books', 1);
        $this->assertDatabaseHas('books', $expectedRow);
        $this->assertDatabaseHas('book_genre', $expectedBookGenre);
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
        $this->assertSame(1452, $exception->errorInfo[1]);
        $this->assertDatabaseCount('books', 0);
    }

    /**
     * ジャンルのほかの値を変えて更新すると、`update()` が書籍の行をロックしてから、ジャンルの紐付けを残したまま渡した値に変えることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_updates_book_and_keeps_unchanged_genre(): void
    {
        $overrides = [
            'title' => '坊っちゃん',
            'isbn' => '9784101010021',
        ];
        [$book, $values] = $this->prepareBookAndValues($overrides);
        $service = new BookService;
        DB::enableQueryLog();

        $service->update($book, $values);
        $queries = DB::getQueryLog();

        $expectedRow = [
            'id' => $book->id,
            'title' => '坊っちゃん',
            'author' => '夏目漱石',
            'isbn' => '9784101010021',
            'published_date' => '2026-12-15',
            'description' => '名前のない猫が、人間たちの暮らしを語る小説。',
            'image_url' => 'https://placehold.co/200x300/e2e8f0/475569?text=1',
        ];
        $expectedBookGenre = [
            'book_id' => $book->id,
            'genre_id' => 1,
        ];
        $this->assertDatabaseHas('books', $expectedRow);
        $this->assertDatabaseHas('book_genre', $expectedBookGenre);
        $lockQuery = collect($queries)->first(fn (array $query) => str_ends_with($query['query'], 'for update'));
        $this->assertNotNull($lockQuery);
        $this->assertStringContainsString('select * from `books`', $lockQuery['query']);
        $this->assertContains($book->id, $lockQuery['bindings']);
    }

    /**
     * 別のジャンルを選んで更新すると、`update()` が紐付けをそのジャンルだけに置き換えることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_replaces_genres(): void
    {
        $overrides = [
            'genres' => [2],
        ];
        [$book, $values] = $this->prepareBookAndValues($overrides);
        $genreValues = [
            'id' => 2,
        ];
        Genre::factory()
            ->create($genreValues);
        $service = new BookService;

        $service->update($book, $values);

        $expectedBookGenre = [
            'book_id' => $book->id,
            'genre_id' => 2,
        ];
        $deletedBookGenre = [
            'book_id' => $book->id,
            'genre_id' => 1,
        ];
        $this->assertDatabaseHas('book_genre', $expectedBookGenre);
        $this->assertDatabaseMissing('book_genre', $deletedBookGenre);
    }

    /**
     * ないジャンルを選んで更新すると、`update()` がタイトルの書き換えも取り消すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_rolls_back_update_when_genre_is_missing(): void
    {
        $overrides = [
            'title' => '坊っちゃん',
            'genres' => [2],
        ];
        [$book, $values] = $this->prepareBookAndValues($overrides);
        $service = new BookService;
        $exception = null;

        try {
            $service->update($book, $values);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $expectedBook = [
            'id' => $book->id,
            'title' => '吾輩は猫である',
        ];
        $expectedBookGenre = [
            'book_id' => $book->id,
            'genre_id' => 1,
        ];
        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('foreign key constraint fails', $exception->getMessage());
        $this->assertSame(1452, $exception->errorInfo[1]);
        $this->assertDatabaseHas('books', $expectedBook);
        $this->assertDatabaseHas('book_genre', $expectedBookGenre);
    }

    /**
     * 読んだ後に消された書籍を更新すると、`update()` がジャンルを紐付けずに書籍が見つからない例外を投げることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_throws_not_found_when_book_is_deleted(): void
    {
        [$book, $values] = $this->prepareBookAndValues();
        // 手元の `$book` を読んだ後にほかの操作で消された状態にするため、`$book` を使わずに番号で行を消す。
        Book::destroy($book->id);
        $service = new BookService;
        $exception = null;

        try {
            $service->update($book, $values);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(ModelNotFoundException::class, $exception);
        $this->assertStringContainsString('No query results for model', $exception->getMessage());
    }

    /**
     * ほかの会員の `user_id` を送って更新しても、`update()` が登録者を変えないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_keeps_owner_when_user_id_is_sent(): void
    {
        $otherUser = User::factory()->create();
        $overrides = [
            'user_id' => $otherUser->id,
        ];
        [$book, $values] = $this->prepareBookAndValues($overrides);
        $service = new BookService;

        $service->update($book, $values);

        $expectedBook = [
            'id' => $book->id,
            'user_id' => $book->user_id,
        ];
        $this->assertDatabaseHas('books', $expectedBook);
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
            $genreValues = [
                'id' => 1,
            ];
            Genre::factory()
                ->create($genreValues);
        }

        $values = [
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
            'isbn' => '9784167158057',
            'published_date' => '2026-12-15',
            'description' => '名前のない猫が、人間たちの暮らしを語る小説。',
            'image_url' => 'https://placehold.co/200x300/e2e8f0/475569?text=1',
            'genres' => [1],
        ];

        return array_merge($values, $overrides);
    }

    /**
     * ジャンルに紐付いた更新する書籍と、その書籍の更新で渡す値を作って返す。
     *
     * @param  array<string, mixed>  $overrides  書籍を更新できる値から変える項目と値の組
     * @return array{0: Book, 1: array<string, mixed>} 更新する書籍と、`update()` に渡す値
     */
    private function prepareBookAndValues(array $overrides = []): array
    {
        $genreValues = [
            'id' => 1,
        ];
        $genre = Genre::factory()
            ->create($genreValues);
        $bookValues = [
            'title' => '吾輩は猫である',
        ];
        $book = Book::factory()
            ->create($bookValues);
        $book->genres()->attach($genre);
        $validValues = [
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
            'isbn' => $book->isbn,
            'published_date' => '2026-12-15',
            'description' => '名前のない猫が、人間たちの暮らしを語る小説。',
            'image_url' => 'https://placehold.co/200x300/e2e8f0/475569?text=1',
            'genres' => [1],
        ];
        $values = array_merge($validValues, $overrides);

        return [$book, $values];
    }
}
