<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class IndexBookRequest extends FormRequest
{
    /**
     * 公開 API の書籍一覧の検索を送ってよいかを返す。
     *
     * @return bool いつも `true`
     */
    public function authorize(): bool
    {
        // 要件の公開 API の書籍一覧は認証が不要なので、だれが送っても止めない。
        return true;
    }

    /**
     * 公開 API の書籍一覧で使う入力規則を返す。
     *
     * @return array<string, array<int, mixed>> 入力項目の名前と規則の組
     */
    public function rules(): array
    {
        return [
            // 探す先の書籍のタイトルと著者は255文字までで、それより長いキーワードには当たる書籍がないため、キーワードを255文字までにする。
            'keyword' => ['nullable', 'string', 'max:255'],
            'genre' => ['nullable', 'integer', 'exists:genres,id'],
            'page' => ['nullable', 'integer', 'min:1'],
            // 1回に読む書籍が多すぎて応答が遅くならないように、1ページの件数を100件までにする。
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * 公開 API の書籍一覧で、入力の誤りがあるときに出す文言を返す。
     *
     * @return array<string, string> 入力項目と規則の組ごとの文言
     */
    public function messages(): array
    {
        return [
            'keyword.string' => 'キーワードは文字で入力してください。',
            'keyword.max' => 'キーワードは255文字以内で入力してください。',
            'genre.integer' => 'ジャンルは番号の数字で指定してください。',
            'genre.exists' => '指定したジャンルが見つからないため、ジャンルの番号を確かめてください。',
            'page.integer' => 'ページは数字で指定してください。',
            'page.min' => 'ページは1以上で指定してください。',
            'per_page.integer' => '1ページの件数は数字で指定してください。',
            'per_page.min' => '1ページの件数は1から100の間で指定してください。',
            'per_page.max' => '1ページの件数は1から100の間で指定してください。',
        ];
    }
}
