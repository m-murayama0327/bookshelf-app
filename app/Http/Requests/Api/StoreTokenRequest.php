<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class StoreTokenRequest extends FormRequest
{
    /**
     * トークンの発行を送ってよいかを返す。
     *
     * @return bool いつも `true`
     */
    public function authorize(): bool
    {
        // トークンをまだ持たない人が送るので、だれが送っても止めない。
        return true;
    }

    /**
     * トークンの発行で使う入力規則を返す。
     *
     * @return array<string, array<int, mixed>> 入力項目の名前と規則の組
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * トークンの発行で、入力の誤りがあるときに出す文言を返す。
     *
     * @return array<string, string> 入力項目と規則の組ごとの文言
     */
    public function messages(): array
    {
        return [
            'email.required' => 'メールアドレスを入力してください。',
            'email.email' => 'メールアドレスの形で入力してください。',
            'password.required' => 'パスワードを入力してください。',
            'password.string' => 'パスワードは文字で入力してください。',
        ];
    }
}
