<?php

namespace Tests\Feature\App\Exceptions;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HandlerTest extends TestCase
{
    use RefreshDatabase;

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
