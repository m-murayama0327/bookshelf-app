<?php

namespace App\Http\Requests;

use App\Rules\Isbn13;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class ShowBookIsbnRequest extends FormRequest
{
    /**
     * ISBN 検索を送ってよいかを返す。
     *
     * @return bool いつも `true`
     */
    public function authorize(): bool
    {
        // ログインしているかはルートの `auth` で確かめるので、ここでは止めない。
        return true;
    }

    /**
     * URL のパスの ISBN を入力項目に加える。
     *
     * @return void 返す値はない
     */
    protected function prepareForValidation(): void
    {
        // 入力チェックは URL のパスの値を見ないため、パスの ISBN を入力項目に入れて `rules()` で確かめられるようにする。
        $pathValues = [
            'isbn' => $this->route('isbn'),
        ];
        $this->merge($pathValues);
    }

    /**
     * ISBN 検索で使う入力規則を返す。
     *
     * @return array<string, array<int, mixed>> 入力項目の名前と規則の組
     */
    public function rules(): array
    {
        return [
            'isbn' => ['digits:13', new Isbn13],
        ];
    }

    /**
     * ISBN 検索で、入力の誤りがあるときに出す文言を返す。
     *
     * @return array<string, string> 入力項目と規則の組ごとの文言
     */
    public function messages(): array
    {
        return [
            'isbn.digits' => 'ISBNは13桁の数字で入力してください。',
        ];
    }

    /**
     * 入力の誤りがあるときに、最初の文言を JSON で返す。
     *
     * @param  Validator  $validator  誤りを見つけた入力チェックの結果
     * @return void 返す値はない
     *
     * @throws HttpResponseException 文言の JSON を返すため、いつも投げる
     */
    protected function failedValidation(Validator $validator): void
    {
        // 画面の JavaScript は `error` の項目だけを読んで誤りを出すが、Laravel が入力の誤りで返す JSON には `error` の項目がないため、`error` に文言を入れた JSON を返す。
        $body = [
            'error' => $validator->errors()
                ->first(),
        ];

        throw new HttpResponseException(response()->json($body, 422));
    }
}
