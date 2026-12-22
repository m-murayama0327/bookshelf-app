<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesBook;
use Illuminate\Foundation\Http\FormRequest;

class StoreBookRequest extends FormRequest
{
    use ValidatesBook;

    /**
     * 書籍の登録を送ってよいかを返す。
     *
     * @return bool いつも `true`
     */
    public function authorize(): bool
    {
        // 書籍の登録はログインしている会員ならだれでも送れ、ログインしているかはルートの `auth` で確かめるので、ここでは止めない。
        return true;
    }

    /**
     * 書籍の登録の入力の規則を返す。
     *
     * @return array<string, array<int, mixed>> 入力項目の名前と規則の組
     */
    public function rules(): array
    {
        return $this->bookRules();
    }

    /**
     * 書籍の登録の入力の誤りの文言を返す。
     *
     * @return array<string, string> 入力項目と規則の組と文言
     */
    public function messages(): array
    {
        return $this->bookMessages();
    }
}
