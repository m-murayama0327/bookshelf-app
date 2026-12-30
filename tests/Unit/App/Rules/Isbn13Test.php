<?php

namespace Tests\Unit\App\Rules;

use App\Rules\Isbn13;
use Tests\TestCase;
use Throwable;

class Isbn13Test extends TestCase
{
    /**
     * 13桁目が計算式に合う ISBN は、`validate()` が止めないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_valid_isbn_passes(): void
    {
        $messages = $this->rejectionMessages('9784062937061');

        $this->assertSame([], $messages);
    }

    /**
     * 13桁目を求める計算の途中で2桁の数になる ISBN も、`validate()` が止めないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_isbn_with_check_digit_zero_passes(): void
    {
        $messages = $this->rejectionMessages('9784000000000');

        $this->assertSame([], $messages);
    }

    /**
     * 数字でない文字がある値は、`digits:13` に任せて `validate()` が止めないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_value_with_non_digit_passes(): void
    {
        $messages = $this->rejectionMessages('978406293706A');

        $this->assertSame([], $messages);
    }

    /**
     * 1桁少ない値は、`digits:13` に任せて `validate()` が止めないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_twelve_digits_pass(): void
    {
        $messages = $this->rejectionMessages('978406293706');

        $this->assertSame([], $messages);
    }

    /**
     * 1桁多い値は、`digits:13` に任せて `validate()` が止めないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_fourteen_digits_pass(): void
    {
        // 13桁目が計算式に合う値だと、14桁の値まで計算式で確かめていても気づけないため、合わない値にする。
        $messages = $this->rejectionMessages('97840629370621');

        $this->assertSame([], $messages);
    }

    /**
     * 配列の値は、`digits:13` に任せて `validate()` が例外も出さずに通すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_array_value_passes(): void
    {
        $error = null;

        try {
            $messages = $this->rejectionMessages(['9784062937061']);
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $this->assertNull($error);
        $this->assertSame([], $messages);
    }

    /**
     * 13桁目が計算式に合わない ISBN は、`validate()` が誤りの文言で止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_wrong_check_digit_fails(): void
    {
        $messages = $this->rejectionMessages('9784062937062');

        $this->assertSame(['正しいISBNを入力してください。'], $messages);
    }

    /**
     * `Isbn13` の `validate()` で値を確かめ、`$fail` に渡された文言を返す。
     *
     * @param  mixed  $value  確かめる値（文字でない値も渡せる）
     * @return array<int, string> `$fail` に渡された文言（止めなければ空）
     */
    private function rejectionMessages(mixed $value): array
    {
        $messages = [];
        $fail = function (string $message) use (&$messages) {
            $messages[] = $message;
        };
        (new Isbn13)->validate('isbn', $value, $fail);

        return $messages;
    }
}
