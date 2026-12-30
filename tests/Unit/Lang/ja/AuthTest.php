<?php

namespace Tests\Unit\Lang\ja;

use Tests\TestCase;

class AuthTest extends TestCase
{
    /**
     * アプリの言語が日本語のときに、`lang/ja/auth.php` の `failed` の文言が日本語で返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_failed_message_is_japanese(): void
    {
        $message = __('auth.failed');

        $this->assertSame('メールアドレスかパスワードが違うため、確かめてもう一度入力してください。', $message);
    }

    /**
     * アプリの言語が日本語のときに、`lang/ja/auth.php` の `throttle` の文言に待つ秒数が入って返ることを確かめる。
     *
     * 待つ秒数が文言の `:seconds` の場所に入ったかを見分けられるように、文言のほかの部分に出てこない数の60を渡す。
     *
     * @return void 返す値はない
     */
    public function test_throttle_message_contains_seconds(): void
    {
        $replacements = [
            'seconds' => 60,
        ];
        $message = __('auth.throttle', $replacements);

        $this->assertSame('ログインの試行回数が多すぎるため、60秒ほど待ってからもう一度お試しください。', $message);
    }
}
