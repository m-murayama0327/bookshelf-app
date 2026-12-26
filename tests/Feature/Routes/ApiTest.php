<?php

namespace Tests\Feature\Routes;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * トークンを付けない人が公開 API の書籍一覧に送ると、`Api/V1/BookController` の `index()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_reaches_api_books_index(): void
    {
        $headers = [
            'Accept' => 'application/json',
        ];

        $response = $this->get('/api/v1/books', $headers);

        $response->assertOk();
        $response->assertJsonStructure(['data', 'links', 'meta']);
    }

    /**
     * トークンを付けない人が正しい書籍の値を公開 API の書籍登録に送ると、`Api/V1/BookController` の `store()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_request_reaches_api_books_store(): void
    {
        $owner = User::factory()
            ->create();
        $genre = Genre::factory()
            ->create();
        $values = [
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
            'isbn' => '9784167158057',
            'published_date' => '2026-12-15',
            'genres' => [$genre->id],
            'user_id' => $owner->id,
        ];
        $headers = [
            'Accept' => 'application/json',
        ];

        $response = $this->post('/api/v1/books', $values, $headers);

        $response->assertCreated();
        $response->assertJsonPath('data.title', '吾輩は猫である');
    }

    /**
     * トークンを付けない人が公開 API の書籍詳細に送ると、`Api/V1/BookController` の `show()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_reaches_api_books_show(): void
    {
        $book = Book::factory()
            ->create();
        $headers = [
            'Accept' => 'application/json',
        ];

        $response = $this->get("/api/v1/books/{$book->id}", $headers);

        $response->assertOk();
        $response->assertJsonPath('data.id', $book->id);
    }

    /**
     * トークンを付けない人が書籍の番号に新しい題名を入れた正しい値を公開 API の書籍更新に送ると、`Api/V1/BookController` の `update()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_request_reaches_api_books_update(): void
    {
        $book = Book::factory()
            ->create();
        $genre = Genre::factory()
            ->create();
        $values = [
            'title' => '坊っちゃん',
            'author' => $book->author,
            'isbn' => $book->isbn,
            'published_date' => '2026-12-15',
            'genres' => [$genre->id],
            'user_id' => $book->user_id,
        ];
        $headers = [
            'Accept' => 'application/json',
        ];

        $response = $this->put("/api/v1/books/{$book->id}", $values, $headers);

        $response->assertOk();
        $response->assertJsonPath('data.title', '坊っちゃん');
    }

    /**
     * トークンを付けない人が書籍の番号を公開 API の書籍削除に送ると、`Api/V1/BookController` の `destroy()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_request_reaches_api_books_destroy(): void
    {
        $book = Book::factory()
            ->create();
        $headers = [
            'Accept' => 'application/json',
        ];

        $response = $this->delete("/api/v1/books/{$book->id}", [], $headers);

        $response->assertNoContent();
    }
}
