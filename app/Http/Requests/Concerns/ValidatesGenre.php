<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Rule;

trait ValidatesGenre
{
    /**
     * ジャンルの登録と更新で使う入力規則を返す。
     *
     * @return array<string, array<int, mixed>> 入力項目の名前と規則の組
     */
    protected function genreRules(): array
    {
        // 更新では、名前を変えずに送っても重複の誤りにならないように、更新するジャンルを `unique` で調べる行から外す。
        $uniqueRule = Rule::unique('genres', 'name')
            ->ignore($this->route('genre'));

        return [
            'name' => ['required', 'string', 'max:255', $uniqueRule],
        ];
    }

    /**
     * ジャンルの登録と更新で、入力の誤りがあるときに出す文言を返す。
     *
     * @return array<string, string> 入力項目と規則の組ごとの文言
     */
    protected function genreMessages(): array
    {
        return [
            'name.required' => 'ジャンル名を入力してください。',
            'name.string' => 'ジャンル名は文字で入力してください。',
            'name.max' => 'ジャンル名は255文字以内で入力してください。',
            'name.unique' => 'このジャンル名はすでに登録されているため、別のジャンル名を入力してください。',
        ];
    }
}
