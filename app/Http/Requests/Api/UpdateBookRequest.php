<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\Concerns\ValidatesBook;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBookRequest extends FormRequest
{
    use ValidatesBook;

    /**
     * 公開 API の書籍更新を送ってよいかを返す。
     *
     * @return bool いつも `true`
     */
    public function authorize(): bool
    {
        // 有効なトークンが付いているかはルートの `auth:sanctum` で、登録者かはコントローラーから呼ぶポリシーで確かめるので、ここでは止めない。
        return true;
    }

    /**
     * 公開 API の書籍更新で使う入力規則を返す。
     *
     * @return array<string, array<int, mixed>> 入力項目の名前と規則の組
     */
    public function rules(): array
    {
        $userIdRules = [
            'user_id' => ['prohibited'],
        ];

        return array_merge($this->bookRules(), $userIdRules);
    }

    /**
     * 公開 API の書籍更新で、入力の誤りがあるときに出す文言を返す。
     *
     * @return array<string, string> 入力項目と規則の組ごとの文言
     */
    public function messages(): array
    {
        $userIdMessages = [
            'user_id.prohibited' => '登録者IDは送らないでください。',
        ];

        return array_merge($this->bookMessages(), $userIdMessages);
    }
}
