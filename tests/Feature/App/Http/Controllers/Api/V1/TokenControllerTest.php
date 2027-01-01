<?php

namespace Tests\Feature\App\Http\Controllers\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class TokenControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 会員のメールアドレスとパスワードを公開 API のトークンの発行に送ると、`store()` がその会員のトークンを作り、作ったトークンを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_issues_token_for_valid_credentials(): void
    {
        $values = $this->prepareValues();

        $response = $this->postJson('/api/v1/tokens', $values);

        $response->assertCreated();
        $this->assertNotNull(PersonalAccessToken::findToken($response->json('data.token')));
        $user = User::sole();
        $expectedToken = [
            'tokenable_type' => User::class,
            'tokenable_id' => $user->id,
            'name' => 'api',
        ];
        $this->assertDatabaseHas('personal_access_tokens', $expectedToken);
    }

    /**
     * 会員がいないときに、メールアドレスとパスワードを公開 API のトークンの発行に送ると、`store()` がトークンを作らずに入力の誤りを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_rejects_unknown_email(): void
    {
        $values = $this->prepareValues(hasMember: false);

        $response = $this->postJson('/api/v1/tokens', $values);

        $response->assertUnprocessable();
        $this->assertSame(['メールアドレスかパスワードが違うため、確かめてもう一度入力してください。'], $response->json('errors.email'));
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    /**
     * 会員のメールアドレスと、その会員のものでないパスワードを公開 API のトークンの発行に送ると、`store()` がトークンを作らずに入力の誤りを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_rejects_wrong_password(): void
    {
        $overrides = [
            'password' => 'wrong-password',
        ];
        $values = $this->prepareValues($overrides);

        $response = $this->postJson('/api/v1/tokens', $values);

        $response->assertUnprocessable();
        $this->assertSame(['メールアドレスかパスワードが違うため、確かめてもう一度入力してください。'], $response->json('errors.email'));
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    /**
     * 会員のメールアドレスと空のパスワードを公開 API のトークンの発行に送ると、`store()` がパスワードの欄の誤りを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_rejects_invalid_values(): void
    {
        $overrides = [
            'password' => '',
        ];
        $values = $this->prepareValues($overrides);

        $response = $this->postJson('/api/v1/tokens', $values);

        $response->assertJsonValidationErrors('password');
    }

    /**
     * 会員のいないメールアドレスと、登録されている会員のパスワードを公開 API のトークンの発行に送ると、`store()` がトークンを作らずに入力の誤りを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_rejects_other_users_password_for_unknown_email(): void
    {
        $overrides = [
            'email' => 'hanako@example.com',
        ];
        $values = $this->prepareValues($overrides);

        $response = $this->postJson('/api/v1/tokens', $values);

        $response->assertUnprocessable();
        $this->assertSame(['メールアドレスかパスワードが違うため、確かめてもう一度入力してください。'], $response->json('errors.email'));
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    /**
     * 会員を作り、その会員のメールアドレスとパスワードを用意し、渡した値で上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  会員のメールアドレスとパスワードから変える入力項目と値の組
     * @param  bool  $hasMember  会員をデータベースに作るか
     * @return array<string, mixed> 公開 API のトークンの発行で送る値
     */
    private function prepareValues(array $overrides = [], bool $hasMember = true): array
    {
        $values = [
            'email' => 'taro@example.com',
            'password' => 'password123',
        ];
        if ($hasMember) {
            User::factory()
                ->create($values);
        }

        return array_merge($values, $overrides);
    }
}
