<?php

namespace App\Http\Requests\Concerns;

use App\Rules\Isbn13;
use Illuminate\Validation\Rule;

trait ValidatesBook
{
    /**
     * 書籍の登録と更新の入力の規則を返す。
     *
     * @return array<string, array<int, mixed>> 入力項目の名前と規則の組
     */
    protected function bookRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            // 更新では、ISBN を変えずに送ったときに自分の行と重なって止まらないように、URL の書籍の行を重なりの確かめから外す。
            'isbn' => ['required', 'digits:13', new Isbn13, Rule::unique('books', 'isbn')->ignore($this->route('book'))],
            'published_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:10000'],
            'image_url' => ['nullable', 'url', 'max:2048'],
            'genres' => ['required', 'array', 'min:1'],
            'genres.*' => ['integer', 'distinct', 'exists:genres,id'],
        ];
    }

    /**
     * 書籍の登録と更新の入力の誤りの文言を返す。
     *
     * @return array<string, string> 入力項目と規則の組と文言
     */
    protected function bookMessages(): array
    {
        return [
            'title.required' => 'タイトルを入力してください。',
            'title.string' => 'タイトルは文字で入力してください。',
            'title.max' => 'タイトルは255文字以内で入力してください。',
            'author.required' => '著者を入力してください。',
            'author.string' => '著者は文字で入力してください。',
            'author.max' => '著者は255文字以内で入力してください。',
            'isbn.required' => 'ISBNを入力してください。',
            'isbn.digits' => 'ISBNは13桁の数字で入力してください。',
            'isbn.unique' => 'このISBNはすでに登録されているため、別のISBNを入力してください。',
            'published_date.required' => '出版日を入力してください。',
            'published_date.date' => '出版日は正しい日付で入力してください。',
            'description.string' => '説明は文字で入力してください。',
            'description.max' => '説明は10000文字以内で入力してください。',
            'image_url.url' => '画像URLはURLの形で入力してください。',
            'image_url.max' => '画像URLは2048文字以内で入力してください。',
            'genres.required' => 'ジャンルを1つ以上選択してください。',
            'genres.array' => 'ジャンルを1つ以上選択してください。',
            'genres.min' => 'ジャンルを1つ以上選択してください。',
            'genres.*.integer' => '選択したジャンルが見つからないため、選び直してください。',
            'genres.*.exists' => '選択したジャンルが見つからないため、選び直してください。',
            'genres.*.distinct' => '同じジャンルは1回だけ選択してください。',
        ];
    }
}
