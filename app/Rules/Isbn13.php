<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class Isbn13 implements ValidationRule
{
    /**
     * ISBN の13桁目が計算式に合わない値を入力の誤りにする。
     *
     * @param  string  $attribute  確かめる入力項目の名前
     * @param  mixed  $value  確かめる値
     * @param  Closure(string): void  $fail  エラーの文言を渡して呼ぶと、値を入力の誤りにする関数
     * @return void 返す値はない
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // 13桁の数字でない値は `digits:13` の規則が止めるので、文言を2つ重ねて出さないように、この規則では止めずに通す。
        if (! is_string($value) || preg_match('/^\d{13}$/', $value) !== 1) {
            return;
        }

        $digits = collect(str_split($value))->map(fn (string $digit) => (int) $digit);
        // ISBN-13 の決まりのとおり、左から奇数番目の数に1、偶数番目の数に3を掛けて、12桁目までを足す。
        $sum = $digits->take(12)
            ->map(fn (int $digit, int $index) => $index % 2 === 0 ? $digit : $digit * 3)
            ->sum();
        // ISBN-13 の13桁目は、12桁目までの合計に足すと10の倍数になる数のため、10 から合計の1の位を引き、10 になったときは 0 にする。
        $checkDigit = (10 - $sum % 10) % 10;

        if ($checkDigit !== $digits[12]) {
            $fail('正しいISBNを入力してください。');
        }
    }
}
