<?php

namespace App\Http\Requests\Concerns;

trait ValidatesReview
{
    /**
     * レビューの投稿と更新で使う入力規則を返す。
     *
     * @return array<string, array<int, string>> 入力項目の名前と規則の組
     */
    protected function reviewRules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /**
     * レビューの投稿と更新で、入力の誤りがあるときに出す文言を返す。
     *
     * @return array<string, string> 入力項目と規則の組ごとの文言
     */
    protected function reviewMessages(): array
    {
        return [
            'rating.required' => '評価を選択してください。',
            'rating.integer' => '評価は1から5の中から選択してください。',
            'rating.between' => '評価は1から5の中から選択してください。',
            'comment.string' => 'コメントは文字で入力してください。',
            'comment.max' => 'コメントは10000文字以内で入力してください。',
        ];
    }
}
