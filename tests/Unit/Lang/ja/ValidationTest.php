<?php

namespace Tests\Unit\Lang\ja;

use Tests\TestCase;

class ValidationTest extends TestCase
{
    /**
     * アプリの言語が日本語のときに、`lang/ja/validation.php` の `required` の文言に入力項目の名前が入って返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_required_message_is_japanese(): void
    {
        $replacements = [
            // 入力項目の名前が `:attribute` の場所に入ることを確かめるため、ログインの画面で入力が要る項目の名前を渡す。
            'attribute' => 'メールアドレス',
        ];
        $message = __('validation.required', $replacements);

        $this->assertSame('メールアドレスを入力してください。', $message);
    }

    /**
     * アプリの言語が日本語のときに、`lang/ja/validation.php` の `string` の文言に入力項目の名前が入って返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_string_message_is_japanese(): void
    {
        $replacements = [
            // 入力項目の名前が `:attribute` の場所に入ることを確かめるため、ログインの画面で文字を入力する項目の名前を渡す。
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
     * @return void 返す値はない
     */
    public function test_password_attribute_name_is_japanese(): void
    {
        // `email` の名前は `test_email_attribute_name_is_japanese()` で確かめるので、もう1つのキーの `password` を渡す。
        $name = __('validation.attributes.password');

        $this->assertSame('パスワード', $name);
    }
}
