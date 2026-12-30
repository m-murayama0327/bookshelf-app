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
     * 登録済みのメールアドレスを渡すと、`create()` が登録済みであることを知らせる `email` の文言で止めることを確かめる。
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
        // 登録済みのメールアドレスでは登録できないことを確かめるため、入力のメールアドレスを登録済みの会員と同じにする。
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
        // 保存するときの一意の制約で止まっても同じ文言になるので、入力チェックで止まったことは規則の名前で確かめる。
        $this->assertArrayHasKey('Unique', $exception->validator->failed()['email'] ?? []);
    }

    /**
     * `create()` の入力チェックの後、保存する前に同じメールアドレスの会員が登録されると、登録済みであることを知らせる `email` の文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_email_is_taken_after_validation(): void
    {
        $createNewUser = new CreateNewUser;
        $input = $this->validInput();
        // 入力チェックの後に同じメールアドレスが登録されても、登録済みと知らせる文言を出すことを確かめるため、会員を保存する直前に同じメールアドレスの会員を入れる。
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
     * 名前を空にすると、`create()` が入力を求める `name` の文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_name_is_empty(): void
    {
        $createNewUser = new CreateNewUser;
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
     * 名前を上限より長くすると、`create()` が長すぎることを知らせる `name` の文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_name_is_too_long(): void
    {
        $createNewUser = new CreateNewUser;
        // 上限より長い名前では登録できないことを確かめるため、名前を上限より1文字長い256文字にする。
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
     * 名前を文字でない値にすると、`create()` が文字でないことを知らせる `name` の文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_name_is_not_string(): void
    {
        $createNewUser = new CreateNewUser;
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
     * メールアドレスを空にすると、`create()` が入力を求める `email` の文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_email_is_empty(): void
    {
        $createNewUser = new CreateNewUser;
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
     * メールアドレスの形でない値にすると、`create()` が正しい形を求める `email` の文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_email_is_invalid(): void
    {
        $createNewUser = new CreateNewUser;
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
     * メールアドレスを上限より長くすると、`create()` が長すぎることを知らせる `email` の文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_email_is_too_long(): void
    {
        $createNewUser = new CreateNewUser;
        // 上限より長いメールアドレスでは登録できないことを確かめるため、形の正しいメールアドレスを上限より1文字長い256文字にする。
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
     * メールアドレスを文字でない値にすると、`create()` が文字でないことを知らせる `email` の文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_email_is_not_string(): void
    {
        $createNewUser = new CreateNewUser;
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
     * パスワードを空にすると、`create()` が入力を求める `password` の文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_password_is_empty(): void
    {
        $createNewUser = new CreateNewUser;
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
     * パスワードを下限より短くすると、`create()` が短すぎることを知らせる `password` の文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_password_is_too_short(): void
    {
        $createNewUser = new CreateNewUser;
        // 下限より短いパスワードでは登録できないことを確かめるため、パスワードと確認用のパスワードを下限より1文字短い7文字にする。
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
     * パスワードを文字でない値にすると、`create()` が文字でないことを知らせる `password` の文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_password_is_not_string(): void
    {
        $createNewUser = new CreateNewUser;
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
     * 確認用のパスワードをパスワードと違う値にすると、`create()` が確認用と一致しないことを知らせる `password` の文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_message_when_password_confirmation_does_not_match(): void
    {
        $createNewUser = new CreateNewUser;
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
     * 会員登録の入力規則を全部守った入力を作り、渡した値で上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った入力から変える項目と値の組
     * @return array<string, mixed> `create()` に渡す入力
     */
    private function validInput(array $overrides = []): array
    {
        $values = [
            // 上限ちょうどの長さでも登録できることを確かめるため、名前を255文字にする。
            'name' => str_repeat('あ', 255),
            // 上限ちょうどの長さでも登録できることを確かめるため、形の正しいメールアドレスを255文字にする。
            'email' => $this->emailOfLength(255),
            // 下限ちょうどの長さでも登録できることを確かめるため、パスワードを8文字にする。
            'password' => 'password',
            'password_confirmation' => 'password',
        ];

        return array_merge($values, $overrides);
    }

    /**
     * 渡した文字数で形の正しいメールアドレスを作って返す。
     *
     * @param  int  $length  返すメールアドレスの文字数
     * @return string 形の正しいメールアドレス
     */
    private function emailOfLength(int $length): string
    {
        // 255文字や256文字の長いメールアドレスを作るため、`@` の前をメールアドレスで使える上限の64文字にする。
        $localPart = str_repeat('a', 64);
        // `email` の規則は、`@` の後を `.` で区切った2つ目からの部分が63文字だと止めるため、どの部分も62文字までにする。
        $domainHead = str_repeat('b', 62).'.'.str_repeat('c', 62).'.';
        $domainTail = '.com';
        $domainMiddle = str_repeat('d', $length - strlen($localPart.'@'.$domainHead.$domainTail));

        return $localPart.'@'.$domainHead.$domainMiddle.$domainTail;
    }
}
