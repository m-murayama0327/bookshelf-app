<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesGenre;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGenreRequest extends FormRequest
{
    use ValidatesGenre;

    /**
     * ジャンルの更新を送ってよいかを返す。
     *
     * @return bool いつも `true`
     */
    public function authorize(): bool
    {
        // ログインしているかはルートの `auth` で確かめるので、ここでは止めない。
        return true;
    }

    /**
     * ジャンルの更新の入力の規則を返す。
     *
     * @return array<string, array<int, mixed>> 入力項目の名前と規則の組
     */
    public function rules(): array
    {
        return $this->genreRules();
    }

    /**
     * ジャンルの更新の入力の誤りの文言を返す。
     *
     * @return array<string, string> 入力項目と規則の組と文言
     */
    public function messages(): array
    {
        return $this->genreMessages();
    }
}
