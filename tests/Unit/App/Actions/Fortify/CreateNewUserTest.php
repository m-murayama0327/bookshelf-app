<?php

namespace Tests\Unit\App\Actions\Fortify;

use App\Actions\Fortify\CreateNewUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Throwable;

class CreateNewUserTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 規則を全部守った入力を渡すと、`create()` が渡した名前とメールアドレスの会員を作ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_makes_user_with_valid_values(): void
    {
        $createNewUser = new CreateNewUser;
        $input = $this->validInput();

        $createNewUser->create($input);

        $expectedUser = [
            'name' => $input['name'],
            'email' => $input['email'],
        ];
        $this->assertDatabaseHas('users', $expectedUser);
    }

    /**
     * 登録済みのメールアドレスを渡すと、`create()` が `email` の重なりの文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_email_is_taken(): void
    {
        $userValues = [
            'email' => 'taro@example.com',
        ];
        User::factory()
            ->create($userValues);
        $createNewUser = new CreateNewUser;
        // 登録済みのメールアドレスで止まることを試すため、ほかの会員と同じメールアドレスにする。
        $overrides = [
            'email' => 'taro@example.com',
        ];
        $input = $this->validInput($overrides);
        $exception = null;

        try {
            $createNewUser->create($input);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(ValidationException::class, $exception);
        $this->assertContains('このメールアドレスはすでに登録されているため、別のメールアドレスを入力してください。', $exception->errors()['email']);
        // 一意の制約の違反を受け止めたときも同じ文言になるので、確かめの `unique` で止まったかを規則の名前で見分ける。
        $this->assertArrayHasKey('Unique', $exception->validator->failed()['email'] ?? []);
    }

    /**
     * 確かめの後に同じメールアドレスの会員が先に登録されると、`create()` が `email` の重なりの文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_email_is_taken_after_validation(): void
    {
        $createNewUser = new CreateNewUser;
        $input = $this->validInput();
        // 一意の制約の違反を受け止めない誤りがあるとテストが落ちるため、確かめの後で会員を書き込む直前に同じメールアドレスの会員を入れる。
        $registerSameEmail = function (User $user): void {
            $otherUserValues = [
                'email' => $user->email,
            ];
            $otherUser = User::factory()
                ->make($otherUserValues);
            $otherUser->saveQuietly();
        };
        User::creating($registerSameEmail);
        $exception = null;

        try {
            $createNewUser->create($input);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(ValidationException::class, $exception);
        $this->assertContains('このメールアドレスはすでに登録されているため、別のメールアドレスを入力してください。', $exception->errors()['email']);
    }

    /**
     * 名前を空にすると、`create()` が `name` の入力がない文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_name_is_empty(): void
    {
        $createNewUser = new CreateNewUser;
        // 入力がないときに止まることを試すため、名前を空にする。
        $overrides = [
            'name' => '',
        ];
        $input = $this->validInput($overrides);
        $exception = null;

        try {
            $createNewUser->create($input);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(ValidationException::class, $exception);
        $this->assertContains('名前を入力してください。', $exception->errors()['name']);
    }

    /**
     * 名前を上限より長くすると、`create()` が `name` の長さの文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_name_is_too_long(): void
    {
        $createNewUser = new CreateNewUser;
        // 上限の1文字後の長さで止まることを試すため、名前を256文字にする。
        $overrides = [
            'name' => str_repeat('あ', 256),
        ];
        $input = $this->validInput($overrides);
        $exception = null;

        try {
            $createNewUser->create($input);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(ValidationException::class, $exception);
        $this->assertContains('名前は255文字以内で入力してください。', $exception->errors()['name']);
    }

    /**
     * 名前を文字でない値にすると、`create()` が `name` の文字でない文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_name_is_not_string(): void
    {
        $createNewUser = new CreateNewUser;
        // 文字でない値で止まることを試すため、名前を数値にする。
        $overrides = [
            'name' => 12345,
        ];
        $input = $this->validInput($overrides);
        $exception = null;

        try {
            $createNewUser->create($input);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(ValidationException::class, $exception);
        $this->assertContains('名前は文字で入力してください。', $exception->errors()['name']);
    }

    /**
     * メールアドレスを空にすると、`create()` が `email` の入力がない文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_email_is_empty(): void
    {
        $createNewUser = new CreateNewUser;
        // 入力がないときに止まることを試すため、メールアドレスを空にする。
        $overrides = [
            'email' => '',
        ];
        $input = $this->validInput($overrides);
        $exception = null;

        try {
            $createNewUser->create($input);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(ValidationException::class, $exception);
        $this->assertContains('メールアドレスを入力してください。', $exception->errors()['email']);
    }

    /**
     * メールアドレスの形でない値にすると、`create()` が `email` の形の文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_email_is_invalid(): void
    {
        $createNewUser = new CreateNewUser;
        // 形の違う値で止まることを試すため、メールアドレスを `@` のない値にする。
        $overrides = [
            'email' => 'taro',
        ];
        $input = $this->validInput($overrides);
        $exception = null;

        try {
            $createNewUser->create($input);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(ValidationException::class, $exception);
        $this->assertContains('メールアドレスの形で入力してください。', $exception->errors()['email']);
    }

    /**
     * メールアドレスを上限より長くすると、`create()` が `email` の長さの文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_email_is_too_long(): void
    {
        $createNewUser = new CreateNewUser;
        // 上限の1文字後の長さで止まることを試すため、形の正しいメールアドレスを256文字にする。
        $overrides = [
            'email' => $this->emailOfLength(256),
        ];
        $input = $this->validInput($overrides);
        $exception = null;

        try {
            $createNewUser->create($input);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(ValidationException::class, $exception);
        $this->assertContains('メールアドレスは255文字以内で入力してください。', $exception->errors()['email']);
    }

    /**
     * メールアドレスを文字でない値にすると、`create()` が `email` の文字でない文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_email_is_not_string(): void
    {
        $createNewUser = new CreateNewUser;
        // 文字でない値で止まることを試すため、メールアドレスを数値にする。
        $overrides = [
            'email' => 12345,
        ];
        $input = $this->validInput($overrides);
        $exception = null;

        try {
            $createNewUser->create($input);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(ValidationException::class, $exception);
        $this->assertContains('メールアドレスは文字で入力してください。', $exception->errors()['email']);
    }

    /**
     * パスワードを空にすると、`create()` が `password` の入力がない文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_password_is_empty(): void
    {
        $createNewUser = new CreateNewUser;
        // 入力がないときに止まることを試すため、パスワードと確認用のパスワードを空にする。
        $overrides = [
            'password' => '',
            'password_confirmation' => '',
        ];
        $input = $this->validInput($overrides);
        $exception = null;

        try {
            $createNewUser->create($input);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(ValidationException::class, $exception);
        $this->assertContains('パスワードを入力してください。', $exception->errors()['password']);
    }

    /**
     * パスワードを下限より短くすると、`create()` が `password` の長さの文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_password_is_too_short(): void
    {
        $createNewUser = new CreateNewUser;
        // 下限の1文字前の長さで止まることを試すため、パスワードと確認用のパスワードを7文字にする。
        $overrides = [
            'password' => 'passwor',
            'password_confirmation' => 'passwor',
        ];
        $input = $this->validInput($overrides);
        $exception = null;

        try {
            $createNewUser->create($input);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(ValidationException::class, $exception);
        $this->assertContains('パスワードは8文字以上で入力してください。', $exception->errors()['password']);
    }

    /**
     * パスワードを文字でない値にすると、`create()` が `password` の文字でない文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_password_is_not_string(): void
    {
        $createNewUser = new CreateNewUser;
        // 文字でない値で止まることを試すため、パスワードと確認用のパスワードを数値にする。
        $overrides = [
            'password' => 12345678,
            'password_confirmation' => 12345678,
        ];
        $input = $this->validInput($overrides);
        $exception = null;

        try {
            $createNewUser->create($input);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(ValidationException::class, $exception);
        $this->assertContains('パスワードは文字で入力してください。', $exception->errors()['password']);
    }

    /**
     * 確認用のパスワードをパスワードと違う値にすると、`create()` が `password` の一致しない文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_password_confirmation_does_not_match(): void
    {
        $createNewUser = new CreateNewUser;
        // 確認用のパスワードが違うときに止まることを試すため、確認用のパスワードをパスワードと違う値にする。
        $overrides = [
            'password_confirmation' => 'different',
        ];
        $input = $this->validInput($overrides);
        $exception = null;

        try {
            $createNewUser->create($input);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(ValidationException::class, $exception);
        $this->assertContains('確認用のパスワードが一致しないため、同じパスワードを入力してください。', $exception->errors()['password']);
    }

    /**
     * 会員登録の規則を全部守った入力に、渡した値を上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った入力から変える項目と値の組
     * @return array<string, mixed> `create()` に渡す入力
     */
    private function validInput(array $overrides = []): array
    {
        $values = [
            // 上限の長さでも通ることを基準の入力で試すため、名前を上限の255文字にする。
            'name' => str_repeat('あ', 255),
            // 上限の長さでも通ることを基準の入力で試すため、形の正しいメールアドレスを上限の255文字にする。
            'email' => $this->emailOfLength(255),
            // 下限の長さでも通ることを基準の入力で試すため、パスワードを下限の8文字にする。
            'password' => 'password',
            'password_confirmation' => 'password',
        ];

        return array_merge($values, $overrides);
    }

    /**
     * 渡した文字数の、形の正しいメールアドレスを返す。
     *
     * @param  int  $length  返すメールアドレスの文字数
     * @return string 形の正しいメールアドレス
     */
    private function emailOfLength(int $length): string
    {
        // メールアドレスの決まりの上限の長さで形の正しい値にするため、`@` の前を64文字にする。
        $localPart = str_repeat('a', 64);
        // `email` の規則がドメインの2つ目の区切りの63文字を止めたため、区切りを62文字までにする。
        $domainHead = str_repeat('b', 62).'.'.str_repeat('c', 62).'.';
        $domainTail = '.com';
        $domainMiddle = str_repeat('d', $length - strlen($localPart.'@'.$domainHead.$domainTail));

        return $localPart.'@'.$domainHead.$domainMiddle.$domainTail;
    }
}
