<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Arr;

class IndexBookRequest extends FormRequest
{
    /**
     * 書籍一覧の検索を送ってよいかを返す。
     *
     * @return bool いつも `true`
     */
    public function authorize(): bool
    {
        // 要件の書籍一覧は認証が不要なので、だれが送っても止めない。
        return true;
    }

    /**
     * 選択肢にないジャンルと並び順の値を検索条件から外す。
     *
     * @return void 返す値はない
     */
    protected function prepareForValidation(): void
    {
        $optionRules = Arr::only($this->rules(), ['genre', 'sort']);
        $invalidFields = validator($this->all(), $optionRules)->errors()
            ->keys();
        // ジャンルと並び順は選択肢から選ぶ項目で、選択肢にない値が送られても利用者に入力し直してもらう欄がないため、入力の誤りとして戻さずに、その値を検索条件から外す。
        $this->replace($this->except($invalidFields));
    }

    /**
     * 書籍一覧の検索で使う入力規則を返す。
     *
     * @return array<string, array<int, mixed>> 入力項目の名前と規則の組
     */
    public function rules(): array
    {
        return [
            // 探す先の書籍のタイトルと著者は255文字までで、それより長いキーワードには当たる書籍がないため、キーワードを255文字までにする。
            'keyword' => ['nullable', 'string', 'max:255'],
            'genre' => ['nullable', 'integer', 'exists:genres,id'],
            'sort' => ['nullable', 'in:newest,oldest,rating,title'],
        ];
    }

    /**
     * 書籍一覧の検索で、入力の誤りがあるときに出す文言を返す。
     *
     * @return array<string, string> 入力項目と規則の組ごとの文言
     */
    public function messages(): array
    {
        return [
            'keyword.string' => 'キーワードは文字で入力してください。',
            'keyword.max' => 'キーワードは255文字以内で入力してください。',
        ];
    }

    /**
     * 入力の誤りがあるときに、入力した条件を残し、文言を付けて書籍一覧の画面に戻す。
     *
     * @param  Validator  $validator  誤りを見つけた入力チェックの結果
     * @return void 返す値はない
     *
     * @throws HttpResponseException 書籍一覧の画面に戻す応答を返すため、いつも投げる
     */
    protected function failedValidation(Validator $validator): void
    {
        // 書籍一覧の画面は選んだジャンルと並び順を URL から読むため、戻った画面でも選んだままになるように URL に付ける。
        $conditions = $this->only(['genre', 'sort']);
        $keyword = $this->input('keyword');
        // 誤りのあるキーワードは、URL に付けると戻った先でまた入力の誤りになって戻り続けるため、URL に付けずにセッションに残す。
        // 文字でないキーワードは、入力欄に出そうとするとエラーになるため、残さない。
        $keptInput = is_string($keyword) ? $this->only('keyword') : [];
        $errorMessage = $validator->errors()
            ->first();
        $response = redirect()->route('books.index', $conditions)
            ->with('error', $errorMessage)
            ->withInput($keptInput);

        throw new HttpResponseException($response);
    }
}
