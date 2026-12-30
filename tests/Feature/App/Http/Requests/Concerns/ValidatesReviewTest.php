<?php

namespace Tests\Feature\App\Http\Requests\Concerns;

use App\Http\Requests\Concerns\ValidatesReview;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ValidatesReviewTest extends TestCase
{
    /**
     * 評価に下限の1を、コメントに空を渡すと、`reviewRules()` のどの規則でも止まらないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_review_rules_pass_valid_values(): void
    {
        $values = $this->prepareValues();

        $rejectingRules = $this->rejectingRules($values);

        $this->assertSame([], $rejectingRules);
    }

    /**
     * 評価に上限の5を渡すと、`reviewRules()` のどの規則でも止まらないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_rating_five_passes(): void
    {
        $overrides = [
            'rating' => 5,
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertSame([], $rejectingRules);
    }

    /**
     * 上限ちょうどの文字数のコメントを渡すと、`reviewRules()` のどの規則でも止まらないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_comment_of_10000_chars_passes(): void
    {
        $overrides = [
            'comment' => str_repeat('あ', 10000),
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertSame([], $rejectingRules);
    }

    /**
     * 空の評価を渡すと、`rating` が `required` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_empty_rating_gets_rating_error(): void
    {
        $overrides = [
            'rating' => '',
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Required', $rejectingRules['rating'] ?? []);
    }

    /**
     * 下限より1小さい評価を渡すと、`rating` が `between` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_rating_zero_gets_rating_error(): void
    {
        $overrides = [
            'rating' => 0,
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Between', $rejectingRules['rating'] ?? []);
    }

    /**
     * 上限より1大きい評価を渡すと、`rating` が `between` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_rating_six_gets_rating_error(): void
    {
        $overrides = [
            'rating' => 6,
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Between', $rejectingRules['rating'] ?? []);
    }

    /**
     * 数字でない評価を渡すと、`rating` が `integer` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_non_numeric_rating_gets_rating_error(): void
    {
        $overrides = [
            'rating' => 'abc',
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Integer', $rejectingRules['rating'] ?? []);
    }

    /**
     * 上限より1文字長いコメントを渡すと、`comment` が `max` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_comment_of_10001_chars_gets_comment_error(): void
    {
        $overrides = [
            'comment' => str_repeat('あ', 10001),
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Max', $rejectingRules['comment'] ?? []);
    }

    /**
     * 配列のコメントを渡すと、`comment` が `string` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_array_comment_gets_comment_error(): void
    {
        $overrides = [
            'comment' => ['面白かった'],
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('String', $rejectingRules['comment'] ?? []);
    }

    /**
     * `reviewMessages()` を呼ぶと、入力項目と規則ごとに決めた文言を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_review_messages_returns_error_messages(): void
    {
        $validatingClass = $this->validatingClass();

        $messages = $validatingClass->messages();

        $expectedMessages = [
            'rating.required' => '評価を選択してください。',
            'rating.integer' => '評価は1から5の中から選択してください。',
            'rating.between' => '評価は1から5の中から選択してください。',
            'comment.string' => 'コメントは文字で入力してください。',
            'comment.max' => 'コメントは10000文字以内で入力してください。',
        ];
        $this->assertSame($expectedMessages, $messages);
    }

    /**
     * レビューの入力の規則を全部守った値を作り、渡した値で上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @return array<string, mixed> レビューの投稿で送る値
     */
    private function prepareValues(array $overrides = []): array
    {
        $values = [
            'rating' => 1,
            'comment' => null,
        ];

        return array_merge($values, $overrides);
    }

    /**
     * 渡された値を `reviewRules()` の規則で確かめ、止まった入力項目ごとに止めた規則の名前を返す。
     *
     * @param  array<string, mixed>  $values  確かめる送る値
     * @return array<string, array<int, string>> 止まった入力項目ごとに止めた規則の名前の一覧
     */
    private function rejectingRules(array $values): array
    {
        $validatingClass = $this->validatingClass();
        $validator = Validator::make($values, $validatingClass->rules());
        // `failed()` は確かめを動かした後でないと空を返すので、結果を使わずに先に確かめを動かす。
        $validator->fails();

        return collect($validator->failed())->map(fn (array $rules) => array_keys($rules))
            ->all();
    }

    /**
     * 規則と文言をテストから呼べるように `ValidatesReview` を使ったクラスを返す。
     *
     * @return object `rules()` と `messages()` を持つクラス
     */
    private function validatingClass(): object
    {
        return new class
        {
            use ValidatesReview;

            /**
             * `ValidatesReview` の規則を返す。
             *
             * @return array<string, array<int, string>> 入力項目の名前と規則の組
             */
            public function rules(): array
            {
                return $this->reviewRules();
            }

            /**
             * `ValidatesReview` の文言を返す。
             *
             * @return array<string, string> 入力項目と規則の組と文言
             */
            public function messages(): array
            {
                return $this->reviewMessages();
            }
        };
    }
}
