<?php

namespace Tests\Feature\App\Http\Requests\Api;

use App\Http\Requests\Api\StoreTokenRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreTokenRequestTest extends TestCase
{
    /**
     * `authorize()` を呼ぶと、公開 API のトークンの発行を送ってよいという答えを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_authorize_returns_true(): void
    {
        $request = new StoreTokenRequest;

        $isAuthorized = $request->authorize();

        $this->assertTrue($isAuthorized);
    }

    /**
     * メールアドレスの形の文字とパスワードを渡すと、`rules()` のどの規則でも止まらないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_rules_pass_valid_values(): void
    {
        $values = $this->prepareValues();

        $rejectingRules = $this->validateWithRules($values);

        $this->assertSame([], $rejectingRules);
    }

    /**
     * メールアドレスが空だと、`email` が `rules()` の `required` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_empty_email_gets_email_error(): void
    {
        $overrides = [
            'email' => '',
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->validateWithRules($values);

        $this->assertContains('Required', $rejectingRules['email'] ?? []);
    }

    /**
     * メールアドレスがメールアドレスの形でないと、`email` が `rules()` の `email` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_invalid_email_gets_email_error(): void
    {
        $overrides = [
            'email' => 'abc',
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->validateWithRules($values);

        $this->assertContains('Email', $rejectingRules['email'] ?? []);
    }

    /**
     * パスワードが空だと、`password` が `rules()` の `required` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_empty_password_gets_password_error(): void
    {
        $overrides = [
            'password' => '',
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->validateWithRules($values);

        $this->assertContains('Required', $rejectingRules['password'] ?? []);
    }

    /**
     * パスワードが配列だと、`password` が `rules()` の `string` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_array_password_gets_password_error(): void
    {
        $overrides = [
            'password' => ['password123'],
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->validateWithRules($values);

        $this->assertContains('String', $rejectingRules['password'] ?? []);
    }

    /**
     * `messages()` を呼ぶと、入力項目と規則ごとの文言を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_messages_returns_error_messages(): void
    {
        $request = new StoreTokenRequest;

        $messages = $request->messages();

        $expectedMessages = [
            'email.required' => 'メールアドレスを入力してください。',
            'email.email' => 'メールアドレスの形で入力してください。',
            'password.required' => 'パスワードを入力してください。',
            'password.string' => 'パスワードは文字で入力してください。',
        ];
        $this->assertSame($expectedMessages, $messages);
    }

    /**
     * 公開 API のトークンの発行の正しい値を用意し、渡した値で上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @return array<string, mixed> 公開 API のトークンの発行で送る値
     */
    private function prepareValues(array $overrides = []): array
    {
        $values = [
            'email' => 'taro@example.com',
            'password' => 'password123',
        ];

        return array_merge($values, $overrides);
    }

    /**
     * 渡された値を `rules()` の規則で確かめ、止まった入力項目ごとに止めた規則の名前を返す。
     *
     * @param  array<string, mixed>  $values  規則に合うかを確かめる値
     * @return array<string, array<int, string>> 値を止めた規則の名前の一覧（キーは止まった入力項目の名前）
     */
    private function validateWithRules(array $values): array
    {
        $request = new StoreTokenRequest;
        $validator = Validator::make($values, $request->rules());
        // `failed()` は入力チェックを動かす前だと空を返すので、先に `fails()` で入力チェックを動かす。
        $validator->fails();

        return collect($validator->failed())->map(fn (array $rules) => array_keys($rules))
            ->all();
    }
}
