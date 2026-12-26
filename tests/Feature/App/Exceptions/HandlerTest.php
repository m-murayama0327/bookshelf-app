<?php

namespace Tests\Feature\App\Exceptions;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HandlerTest extends TestCase
{
    use RefreshDatabase;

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
     * 書籍の URL でない公開 API の URL に送ると、`register()` が書籍の番号を確かめる文言を返さないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_api_unknown_url_does_not_get_book_message(): void
    {
        // 書籍の URL かを `api/v1/books/*` でなく `api/v1/*` で見る誤りがあると、書籍でない URL にも書籍の番号の文言が返ってテストが落ちるため、`api/v1/` の下の書籍でない URL に送る。
        $response = $this->get('/api/v1/unknown');

        $this->assertNotSame('この番号の書籍が見つからないため、番号を確かめてください。', $response->json('message'));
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
        // `api/` かを見ずに JSON に変える誤りがあると、画面の URL でも JSON が返ってテストが落ちるため、`api/` でない URL に送る。
        $response = $this->get('/unknown');

        $response->assertHeader('Content-Type', 'text/html; charset=UTF-8');
    }

    /**
     * `Accept` で画面を求める人が公開 API の書籍一覧に誤った値を送っても、`shouldReturnJson()` で入力の誤りが JSON で返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_api_validation_error_returns_json_for_html_accept(): void
    {
        // `api/` の URL でも `Accept` を見て返し方を決める誤りがあると、入力の誤りが前の画面への転送で返ってテストが落ちるため、`Accept` で画面を求める。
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
     * `Accept` で画面を求めるログインしていない人が `/api/user` に送っても、`shouldReturnJson()` で認証の誤りが JSON で返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_api_unauthenticated_error_returns_json_for_html_accept(): void
    {
        // `api/` の URL でも `Accept` を見て返し方を決める誤りがあると、ログインの画面への転送が返ってテストが落ちるため、`Accept` で画面を求める。
        $headers = [
            'Accept' => 'text/html',
        ];

        $response = $this->get('/api/user', $headers);

        $response->assertUnauthorized();
        $response->assertHeader('Content-Type', 'application/json');
    }

    /**
     * `Accept` で画面を求めるログインしていない人がお気に入り一覧の画面を開くと、`shouldReturnJson()` を通ってもログインの画面に移されることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_web_unauthenticated_error_keeps_redirect_for_html_accept(): void
    {
        // どの URL のエラーも JSON で返す誤りがあると、画面のルートで JSON の 401 が返ってテストが落ちるため、`api/` でない URL に送る。
        $headers = [
            'Accept' => 'text/html',
        ];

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
        // `api/` でない URL を Laravel の初めの決め方に渡し忘れる誤りがあると、ログインの画面への転送が返ってテストが落ちるため、`api/` でない URL に `Accept` で JSON を求める。
        $headers = [
            'Accept' => 'application/json',
        ];

        $response = $this->get('/favorites', $headers);

        $response->assertUnauthorized();
        $response->assertHeader('Content-Type', 'application/json');
    }
}
