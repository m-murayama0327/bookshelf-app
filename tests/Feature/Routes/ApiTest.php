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
     * 会員がトークンを付けて、正しい書籍の値を公開 API の書籍登録に送ると、`Api/V1/BookController` の `store()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_request_reaches_api_books_store(): void
    {
        $owner = User::factory()
            ->create();
        $token = $owner->createToken('api');
        $values = $this->prepareStoreValues();
        $headers = [
            'Accept' => 'application/json',
        ];

        $response = $this->withToken($token->plainTextToken)
            ->post('/api/v1/books', $values, $headers);

        $response->assertCreated();
        $response->assertJsonPath('data.title', '吾輩は猫である');
    }

    /**
     * トークンを付けない人が正しい書籍の値を公開 API の書籍登録に送ると、`Api/V1/BookController` の `store()` に届かないまま、認証の誤りが返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_without_token_cannot_reach_api_books_store(): void
    {
        $values = $this->prepareStoreValues();
        $headers = [
            'Accept' => 'application/json',
        ];

        $response = $this->post('/api/v1/books', $values, $headers);

        $response->assertUnauthorized();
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
     * 登録者がトークンを付けて、タイトルを変えた正しい書籍の値を公開 API の書籍更新に送ると、`Api/V1/BookController` の `update()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_request_reaches_api_books_update(): void
    {
        [$book, $values] = $this->prepareBookAndUpdateValues();
        $token = $book->user->createToken('api');
        $headers = [
            'Accept' => 'application/json',
        ];

        $response = $this->withToken($token->plainTextToken)
            ->put("/api/v1/books/{$book->id}", $values, $headers);

        $response->assertOk();
        $response->assertJsonPath('data.title', '坊っちゃん');
    }

    /**
     * トークンを付けない人がタイトルを変えた正しい書籍の値を公開 API の書籍更新に送ると、`Api/V1/BookController` の `update()` に届かないまま、認証の誤りが返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_without_token_cannot_reach_api_books_update(): void
    {
        [$book, $values] = $this->prepareBookAndUpdateValues();
        $headers = [
            'Accept' => 'application/json',
        ];

        $response = $this->put("/api/v1/books/{$book->id}", $values, $headers);

        $response->assertUnauthorized();
    }

    /**
     * 登録者がトークンを付けて、書籍の番号を公開 API の書籍削除に送ると、`Api/V1/BookController` の `destroy()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_request_reaches_api_books_destroy(): void
    {
        $book = Book::factory()
            ->create();
        $token = $book->user->createToken('api');
        $headers = [
            'Accept' => 'application/json',
        ];

        $response = $this->withToken($token->plainTextToken)
            ->delete("/api/v1/books/{$book->id}", [], $headers);

        $response->assertNoContent();
    }

    /**
     * トークンを付けない人が書籍の番号を公開 API の書籍削除に送ると、`Api/V1/BookController` の `destroy()` に届かないまま、認証の誤りが返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_without_token_cannot_reach_api_books_destroy(): void
    {
        $book = Book::factory()
            ->create();
        $headers = [
            'Accept' => 'application/json',
        ];

        $response = $this->delete("/api/v1/books/{$book->id}", [], $headers);

        $response->assertUnauthorized();
    }

    /**
     * 会員がトークンの発行を上限より1回少なく送った後に、もう1回送ると、`Api/V1/TokenController` の `store()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_fifth_request_reaches_token_store(): void
    {
        $values = $this->prepareValuesAfterSending(4);
        $headers = [
            'Accept' => 'application/json',
        ];

        $response = $this->post('/api/v1/tokens', $values, $headers);

        $response->assertCreated();
    }

    /**
     * 会員がトークンの発行を上限の回数まで送った後に、続けてもう1回送ると、`Api/V1/TokenController` の `store()` に届かないまま、回数が多すぎるという誤りが返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_sixth_request_is_throttled(): void
    {
        $values = $this->prepareValuesAfterSending(5);
        $headers = [
            'Accept' => 'application/json',
        ];

        $response = $this->post('/api/v1/tokens', $values, $headers);

        $response->assertTooManyRequests();
    }

    /**
     * 会員がトークンの発行を上限の回数まで送り、1回目から1分たった後にもう1回送ると、`Api/V1/TokenController` の `store()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_request_after_one_minute_reaches_token_store(): void
    {
        // 準備の間に時刻が進むと、最後に送る時刻が1回目のちょうど1分後にならないため、時刻を止める。
        $this->freezeTime();
        $values = $this->prepareValuesAfterSending(5);
        $headers = [
            'Accept' => 'application/json',
        ];
        $this->travel(60)
            ->seconds();

        $response = $this->post('/api/v1/tokens', $values, $headers);

        $response->assertCreated();
    }

    /**
     * 会員がトークンの発行を上限の回数まで送り、1回目から1分たつ直前にもう1回送ると、`Api/V1/TokenController` の `store()` に届かないまま、回数が多すぎるという誤りが返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_request_before_one_minute_is_throttled(): void
    {
        // 準備の間に時刻が進むと、最後に送る時刻が1回目から1分たつ直前にならないため、時刻を止める。
        $this->freezeTime();
        $values = $this->prepareValuesAfterSending(5);
        $headers = [
            'Accept' => 'application/json',
        ];
        $this->travel(59)
            ->seconds();

        $response = $this->post('/api/v1/tokens', $values, $headers);

        $response->assertTooManyRequests();
    }

    /**
     * ジャンルを作り、そのジャンルを入れた公開 API の正しい書籍登録の値を用意して返す。
     *
     * @return array<string, mixed> 公開 API の書籍登録で送る値
     */
    private function prepareStoreValues(): array
    {
        $genre = Genre::factory()
            ->create();

        return [
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
            'isbn' => '9784167158057',
            'published_date' => '2026-12-15',
            'genres' => [$genre->id],
        ];
    }

    /**
     * 更新する書籍とジャンルを作り、その書籍のタイトルを変える正しい値を用意して、書籍と一緒に返す。
     *
     * @return array{0: Book, 1: array<string, mixed>} 更新する書籍と公開 API の書籍更新で送る値
     */
    private function prepareBookAndUpdateValues(): array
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
        ];

        return [$book, $values];
    }

    /**
     * 会員を作り、その会員のメールアドレスとパスワードを公開 API のトークンの発行に渡した回数だけ送ってから、送った値を返す。
     *
     * @param  int  $sentCount  先に送っておく回数
     * @return array<string, string> 公開 API のトークンの発行で送る値
     */
    private function prepareValuesAfterSending(int $sentCount): array
    {
        $values = [
            'email' => 'taro@example.com',
            'password' => 'password123',
        ];
        User::factory()
            ->create($values);
        for ($count = 1; $count <= $sentCount; $count++) {
            $this->post('/api/v1/tokens', $values);
        }

        return $values;
    }
}
