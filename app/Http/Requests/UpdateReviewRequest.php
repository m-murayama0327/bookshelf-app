<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesReview;
use Illuminate\Foundation\Http\FormRequest;

class UpdateReviewRequest extends FormRequest
{
    use ValidatesReview;

    /**
     * レビューの更新を送ってよいかを返す。
     *
     * @return bool いつも `true`
     */
    public function authorize(): bool
    {
        // ログインしているかはルートの `auth` で、投稿者かはコントローラーから呼ぶポリシーで確かめるので、ここでは止めない。
        return true;
    }

    /**
     * レビューの更新で使う入力規則を返す。
     *
     * @return array<string, array<int, string>> 入力項目の名前と規則の組
     */
    public function rules(): array
    {
        return $this->reviewRules();
    }

    /**
     * レビューの更新で、入力の誤りがあるときに出す文言を返す。
     *
     * @return array<string, string> 入力項目と規則の組ごとの文言
     */
    public function messages(): array
    {
        return $this->reviewMessages();
    }
}
