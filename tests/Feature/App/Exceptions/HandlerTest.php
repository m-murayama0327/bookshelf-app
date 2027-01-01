<?php

namespace Tests\Feature\App\Exceptions;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HandlerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 公開 API の会員だけの URL にトークンを付けずに送ると、`register()` がトークンを付けるように伝える文言を JSON で返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_api_unauthenticated_gets_japanese_message(): void
    {
        $response = $this->get('/api/user');

        $response->assertUnauthorized();
        $response->assertHeader('Content-Type', 'application/json');
        $response->assertJsonPath('message', 'トークンを付けて送ってください。');
    }

    /**
     * ログインしていない人が書籍登録の画面を開こうとすると、`register()` が JSON に変えずに HTML で返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_web_unauthenticated_gets_html(): void
    {
        // `api/` で始まらない URL では JSON が返らないことを確かめるため、`/books/create` に送る。
        $response = $this->get('/books/create');

        $response->assertHeader('Content-Type', 'text/html; charset=utf-8');
    }

    /**
     * 登録者でない会員がトークンを付けて、正しい値を公開 API の書籍更新に送ると、書籍を操作する権限がないと伝える文言を `register()` が JSON で返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_api_access_denied_gets_japanese_message(): void
    {
        $book = Book::factory()
            ->create();
        $genre = Genre::factory()
            ->create();
        $otherUser = User::factory()
            ->create();
        $token = $otherUser->createToken('api');
        $values = [
            'title' => '坊っちゃん',
            'author' => '夏目漱石',
            'isbn' => $book->isbn,
            'genres' => [$genre->id],
        ];

        $response = $this->withToken($token->plainTextToken)
            ->put("/api/v1/books/{$book->id}", $values);

        $response->assertForbidden();
        $response->assertHeader('Content-Type', 'application/json');
        $response->assertJsonPath('message', 'この書籍を操作する権限がありません。');
    }

    /**
     * 登録者でない会員が書籍編集の画面を開こうとすると、`register()` が JSON に変えずに HTML で返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_web_access_denied_gets_html(): void
    {
        $book = Book::factory()
            ->create();
        $otherUser = User::factory()
            ->create();

        // `api/` で始まらない URL では JSON が返らないことを確かめるため、`/books/{book}/edit` に送る。
        $response = $this->actingAs($otherUser)
            ->get("/books/{$book->id}/edit");

        $response->assertHeader('Content-Type', 'text/html; charset=UTF-8');
    }

    /**
     * 存在しない書籍の番号を公開 API の書籍詳細に送ると、`register()` が書籍の番号を確かめる文言を JSON で返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_api_missing_book_gets_book_message(): void
    {
        $response = $this->get('/api/v1/books/999');

        $response->assertNotFound();
        $response->assertHeader('Content-Type', 'application/json');
        $response->assertJsonPath('message', 'この番号の書籍が見つからないため、番号を確かめてください。');
    }

    /**
     * 公開 API の存在しない URL に送ると、`register()` が URL を確かめる文言を JSON で返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_api_unknown_url_gets_url_message(): void
    {
        $response = $this->get('/api/v1/unknown');

        $response->assertNotFound();
        $response->assertHeader('Content-Type', 'application/json');
        $response->assertJsonPath('message', '指定したURLが見つからないため、URLを確かめてください。');
    }

    /**
     * 画面の存在しない URL を開くと、`register()` が JSON に変えずに HTML で返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_web_unknown_url_gets_html(): void
    {
        // `api/` で始まらない URL では画面が返ることを確かめるため、`/unknown` に送る。
        $response = $this->get('/unknown');

        $response->assertHeader('Content-Type', 'text/html; charset=UTF-8');
    }

    /**
     * トークンの発行を上限の回数まで送った後にもう1回送ると、`register()` が待つように伝える文言を JSON で返し、待つ秒数のヘッダーも付けることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_api_throttled_gets_japanese_message(): void
    {
        for ($count = 1; $count <= 5; $count++) {
            $this->post('/api/v1/tokens');
        }

        $response = $this->post('/api/v1/tokens');

        $response->assertTooManyRequests();
        $response->assertHeader('Content-Type', 'application/json');
        $response->assertJsonPath('message', '試行回数が多すぎるため、1分ほど待ってからもう一度お試しください。');
        $response->assertHeader('Retry-After');
    }

    /**
     * 誤ったパスワードで画面のログインを上限の回数まで送った後にもう1回送ると、`register()` が JSON に変えずに HTML で返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_web_throttled_gets_html(): void
    {
        $values = [
            'email' => 'taro@example.com',
            'password' => 'wrong-password',
        ];
        for ($count = 1; $count <= 5; $count++) {
            $this->post('/login', $values);
        }

        // `api/` で始まらない URL では画面が返ることを確かめるため、`/login` に送る。
        $response = $this->post('/login', $values);

        $response->assertHeader('Content-Type', 'text/html; charset=UTF-8');
    }

    /**
     * `Accept` で画面を求めるログインしていない人が `/api/user` に送っても、`shouldReturnJson()` で認証の誤りが JSON で返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_api_unauthenticated_error_returns_json_for_html_accept(): void
    {
        // `api/` で始まる URL では `Accept` に関係なく JSON が返ることを確かめるため、`Accept` で画面を求める。
        $headers = [
            'Accept' => 'text/html',
        ];

        $response = $this->get('/api/user', $headers);

        $response->assertUnauthorized();
        $response->assertHeader('Content-Type', 'application/json');
    }

    /**
     * `Accept` で画面を求める人が公開 API の書籍一覧に誤った値を送っても、`shouldReturnJson()` で入力の誤りが JSON で返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_api_validation_error_returns_json_for_html_accept(): void
    {
        // `api/` で始まる URL では `Accept` に関係なく JSON が返ることを確かめるため、`Accept` で画面を求める。
        $headers = [
            'Accept' => 'text/html',
        ];
        $query = [
            'page' => 0,
        ];

        $response = $this->get('/api/v1/books?'.http_build_query($query), $headers);

        $response->assertUnprocessable();
        $response->assertHeader('Content-Type', 'application/json');
    }

    /**
     * `Accept` で画面を求めるログインしていない人がお気に入り一覧の画面を開くと、`shouldReturnJson()` を通ってもログインの画面に移されることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_web_unauthenticated_error_keeps_redirect_for_html_accept(): void
    {
        $headers = [
            'Accept' => 'text/html',
        ];

        // `api/` で始まらない URL では JSON を返さずにログインの画面へ移すことを確かめるため、`/favorites` に送る。
        $response = $this->get('/favorites', $headers);

        $response->assertRedirect('/login');
    }

    /**
     * `Accept` で JSON を求めるログインしていない人がお気に入り一覧の画面を開くと、`shouldReturnJson()` で認証の誤りが JSON で返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_web_unauthenticated_error_returns_json_for_json_accept(): void
    {
        // `api/` で始まらない URL でも、`Accept` で JSON を求めれば JSON が返ることを確かめるため、そのように求める。
        $headers = [
            'Accept' => 'application/json',
        ];

        $response = $this->get('/favorites', $headers);

        $response->assertUnauthorized();
        $response->assertHeader('Content-Type', 'application/json');
    }
}
