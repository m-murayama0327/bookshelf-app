<?php

namespace Tests\Unit\Lang\ja;

use Tests\TestCase;

class ValidationTest extends TestCase
{
    /**
     * アプリの言語が日本語のときに、`lang/ja/validation.php` の `required` の文言に入力項目の名前が入って返ることを確かめる。
     *
     * 名前が文言の `:attribute` の場所に入ったかを見分けられるように、ログインの画面で入力が要る項目の名前のメールアドレスを渡す。
     *
     * @return void 返す値はない
     */
    public function test_required_message_is_japanese(): void
    {
        $replacements = [
            'attribute' => 'メールアドレス',
        ];
        $message = __('validation.required', $replacements);

        $this->assertSame('メールアドレスを入力してください。', $message);
    }

    /**
     * アプリの言語が日本語のときに、`lang/ja/validation.php` の `string` の文言に入力項目の名前が入って返ることを確かめる。
     *
     * 名前が文言の `:attribute` の場所に入ったかを見分けられるように、ログインの画面で文字で入力する項目の名前のパスワードを渡す。
     *
     * @return void 返す値はない
     */
    public function test_string_message_is_japanese(): void
    {
        $replacements = [
            'attribute' => 'パスワード',
        ];
        $message = __('validation.string', $replacements);

        $this->assertSame('パスワードは文字で入力してください。', $message);
    }

    /**
     * アプリの言語が日本語のときに、`lang/ja/validation.php` の `attributes` の `email` の名前が日本語で返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_email_attribute_name_is_japanese(): void
    {
        $name = __('validation.attributes.email');

        $this->assertSame('メールアドレス', $name);
    }

    /**
     * アプリの言語が日本語のときに、`lang/ja/validation.php` の `attributes` の `password` の名前が日本語で返ることを確かめる。
     *
     * `email` の名前は `test_email_attribute_name_is_japanese()` で確かめるので、`attributes` のもう1つのキーの `password` を渡す。
     *
     * @return void 返す値はない
     */
    public function test_password_attribute_name_is_japanese(): void
    {
        $name = __('validation.attributes.password');

        $this->assertSame('パスワード', $name);
    }
}
