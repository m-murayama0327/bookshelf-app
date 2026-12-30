<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\Concerns\ValidatesBook;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBookRequest extends FormRequest
{
    use ValidatesBook;

    /**
     * 公開 API の書籍の更新を送ってよいかを返す。
     *
     * @return bool いつも `true`
     */
    public function authorize(): bool
    {
        // 基本の段階の公開 API の書籍の更新は認証が不要なので、だれが送っても止めない。
        return true;
    }

    /**
     * 公開 API の書籍の更新の入力の規則を返す。
     *
     * @return array<string, array<int, mixed>> 入力項目の名前と規則の組
     */
    public function rules(): array
    {
        $userIdRules = [
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ];

        return array_merge($this->bookRules(), $userIdRules);
    }

    /**
     * 公開 API の書籍の更新の入力の誤りの文言を返す。
     *
     * @return array<string, string> 入力項目と規則の組と文言
     */
    public function messages(): array
    {
        $userIdMessages = [
            'user_id.required' => '登録者IDを入力してください。',
            'user_id.integer' => '登録者IDは数字で入力してください。',
            'user_id.exists' => '指定した登録者が見つからないため、登録者IDを確かめてください。',
        ];

        return array_merge($this->bookMessages(), $userIdMessages);
    }
}
