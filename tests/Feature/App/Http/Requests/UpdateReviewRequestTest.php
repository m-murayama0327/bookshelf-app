<?php

namespace Tests\Feature\App\Http\Requests;

use App\Http\Requests\UpdateReviewRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class UpdateReviewRequestTest extends TestCase
{
    /**
     * `authorize()` を呼ぶと、レビューの更新を送ってよいという答えを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_authorize_returns_true(): void
    {
        $request = new UpdateReviewRequest;

        $isAuthorized = $request->authorize();

        $this->assertTrue($isAuthorized);
    }

    /**
     * 下限の評価を渡すと、`rules()` のどの規則でも止まらないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_rules_pass_valid_values(): void
    {
        $values = $this->prepareValues();

        $rejectingRules = $this->rejectingRules($values);

        $this->assertSame([], $rejectingRules);
    }

    /**
     * 上限の評価を渡すと、`rules()` のどの規則でも止まらないことを確かめる。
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
     * 空の評価を渡すと、`rating` が `rules()` の `required` で止まることを確かめる。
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
     * 下限より1小さい評価を渡すと、`rating` が `rules()` の `between` で止まることを確かめる。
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
     * 上限より1大きい評価を渡すと、`rating` が `rules()` の `between` で止まることを確かめる。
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
     * 数字でない評価を渡すと、`rating` が `rules()` の `integer` で止まることを確かめる。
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
     * `messages()` を呼ぶと、`reviewMessages()` の文言を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_messages_returns_error_messages(): void
    {
        $request = new UpdateReviewRequest;

        $messages = $request->messages();

        // 文言の中身は `ValidatesReviewTest` で確かめるので、ここでは `reviewMessages()` の文言のうち1つだけを見て、返し忘れていないかを確かめる。
        $this->assertSame('評価を選択してください。', $messages['rating.required'] ?? null);
    }

    /**
     * レビューの入力規則を全部守った値を作り、渡した値で上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @return array<string, mixed> レビューの更新で送る値
     */
    private function prepareValues(array $overrides = []): array
    {
        $values = [
            'rating' => 1,
            'comment' => '面白かった',
        ];

        return array_merge($values, $overrides);
    }

    /**
     * 渡された値を `rules()` の規則で確かめ、止まった入力項目ごとに止めた規則の名前を返す。
     *
     * @param  array<string, mixed>  $values  規則に合うかを確かめる値
     * @return array<string, array<int, string>> 値を止めた規則の名前の一覧（キーは止まった入力項目の名前）
     */
    private function rejectingRules(array $values): array
    {
        $validator = Validator::make($values, (new UpdateReviewRequest)->rules());
        // `failed()` は入力チェックを動かす前だと空を返すので、先に `fails()` で入力チェックを動かす。
        $validator->fails();

        return collect($validator->failed())->map(fn (array $rules) => array_keys($rules))
            ->all();
    }
}
