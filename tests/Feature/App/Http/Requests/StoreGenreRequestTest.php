<?php

namespace Tests\Feature\App\Http\Requests;

use App\Http\Requests\StoreGenreRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreGenreRequestTest extends TestCase
{
    use RefreshDatabase;

    /**
     * `authorize()` を呼ぶと、ジャンルの登録を送ってよいという答えを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_authorize_returns_true(): void
    {
        $request = new StoreGenreRequest;

        $isAuthorized = $request->authorize();

        $this->assertTrue($isAuthorized);
    }

    /**
     * 上限ちょうどの文字数の名前を渡すと、`rules()` のどの規則でも止まらないことを確かめる。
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
     * 空の名前を渡すと、`name` が `rules()` の `required` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_empty_name_gets_name_error(): void
    {
        $overrides = [
            'name' => '',
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Required', $rejectingRules['name'] ?? []);
    }

    /**
     * 上限より1文字長い名前を渡すと、`name` が `rules()` の `max` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_name_of_256_chars_gets_name_error(): void
    {
        $overrides = [
            'name' => str_repeat('あ', 256),
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Max', $rejectingRules['name'] ?? []);
    }

    /**
     * 配列の名前を渡すと、`name` が `rules()` の `string` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_array_name_gets_name_error(): void
    {
        $overrides = [
            'name' => ['小説'],
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('String', $rejectingRules['name'] ?? []);
    }

    /**
     * `messages()` を呼ぶと、`genreMessages()` の文言を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_messages_returns_error_messages(): void
    {
        $request = new StoreGenreRequest;

        $messages = $request->messages();

        // 文言の中身は `ValidatesGenreTest` で確かめるので、ここでは `genreMessages()` の文言のうち1つだけを見て、返し忘れていないかを確かめる。
        $this->assertSame('ジャンル名を入力してください。', $messages['name.required'] ?? null);
    }

    /**
     * ジャンルの入力規則を全部守った値を作り、渡した値で上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @return array<string, mixed> ジャンルの登録で送る値
     */
    private function prepareValues(array $overrides = []): array
    {
        $values = [
            'name' => str_repeat('あ', 255),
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
        $validator = Validator::make($values, (new StoreGenreRequest)->rules());
        // `failed()` は入力チェックを動かす前だと空を返すので、先に `fails()` で入力チェックを動かす。
        $validator->fails();

        return collect($validator->failed())->map(fn (array $rules) => array_keys($rules))
            ->all();
    }
}
