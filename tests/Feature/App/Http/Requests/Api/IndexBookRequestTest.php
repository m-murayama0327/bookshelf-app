<?php

namespace Tests\Feature\App\Http\Requests\Api;

use App\Http\Requests\Api\IndexBookRequest;
use App\Models\Genre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class IndexBookRequestTest extends TestCase
{
    use RefreshDatabase;

    /**
     * `authorize()` を呼ぶと、公開 API の書籍一覧の検索を送ってよいという答えを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_authorize_returns_true(): void
    {
        $request = new IndexBookRequest;

        $isAuthorized = $request->authorize();

        $this->assertTrue($isAuthorized);
    }

    /**
     * ジャンルがあるときに、その番号だけを渡すと、`rules()` のどの規則でも止まらないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_rules_pass_valid_values(): void
    {
        $values = $this->prepareValues();

        $rejectingRules = $this->rejectingRules($values);

        $this->assertArrayNotHasKey('genre', $rejectingRules);
        $this->assertArrayNotHasKey('page', $rejectingRules);
        $this->assertArrayNotHasKey('per_page', $rejectingRules);
        $this->assertArrayNotHasKey('keyword', $rejectingRules);
    }

    /**
     * ジャンルがないときに、ジャンルの番号を渡すと、`genre` が `rules()` の `exists` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_missing_genre_gets_genre_error(): void
    {
        $values = $this->prepareValues(hasGenre: false);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Exists', $rejectingRules['genre'] ?? []);
    }

    /**
     * 空のジャンルの番号を渡すと、`genre` が `rules()` のどの規則でも止まらないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_empty_genre_passes(): void
    {
        $overrides = [
            'genre' => null,
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertArrayNotHasKey('genre', $rejectingRules);
    }

    /**
     * 下限のページを渡すと、`page` が `rules()` のどの規則でも止まらないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_page_one_passes(): void
    {
        $overrides = [
            'page' => 1,
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertArrayNotHasKey('page', $rejectingRules);
    }

    /**
     * 下限の件数を渡すと、`per_page` が `rules()` のどの規則でも止まらないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_per_page_one_passes(): void
    {
        $overrides = [
            'per_page' => 1,
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertArrayNotHasKey('per_page', $rejectingRules);
    }

    /**
     * 上限の件数を渡すと、`per_page` が `rules()` のどの規則でも止まらないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_per_page_hundred_passes(): void
    {
        $overrides = [
            'per_page' => 100,
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertArrayNotHasKey('per_page', $rejectingRules);
    }

    /**
     * 上限ちょうどの文字数のキーワードを渡すと、`keyword` が `rules()` のどの規則でも止まらないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_keyword_of_255_chars_passes(): void
    {
        $overrides = [
            'keyword' => str_repeat('あ', 255),
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertArrayNotHasKey('keyword', $rejectingRules);
    }

    /**
     * 数字でないジャンルの番号を渡すと、`genre` が `rules()` の `integer` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_non_numeric_genre_gets_genre_error(): void
    {
        $overrides = [
            'genre' => 'abc',
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Integer', $rejectingRules['genre'] ?? []);
    }

    /**
     * 下限より1小さいページを渡すと、`page` が `rules()` の `min` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_page_zero_gets_page_error(): void
    {
        $overrides = [
            'page' => 0,
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Min', $rejectingRules['page'] ?? []);
    }

    /**
     * 数字でないページを渡すと、`page` が `rules()` の `integer` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_non_numeric_page_gets_page_error(): void
    {
        $overrides = [
            'page' => 'abc',
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Integer', $rejectingRules['page'] ?? []);
    }

    /**
     * 下限より1小さい件数を渡すと、`per_page` が `rules()` の `min` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_per_page_zero_gets_per_page_error(): void
    {
        $overrides = [
            'per_page' => 0,
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Min', $rejectingRules['per_page'] ?? []);
    }

    /**
     * 上限より1大きい件数を渡すと、`per_page` が `rules()` の `max` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_per_page_over_hundred_gets_per_page_error(): void
    {
        $overrides = [
            'per_page' => 101,
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Max', $rejectingRules['per_page'] ?? []);
    }

    /**
     * 数字でない件数を渡すと、`per_page` が `rules()` の `integer` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_non_numeric_per_page_gets_per_page_error(): void
    {
        $overrides = [
            'per_page' => 'abc',
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Integer', $rejectingRules['per_page'] ?? []);
    }

    /**
     * 上限より1文字長いキーワードを渡すと、`keyword` が `rules()` の `max` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_keyword_of_256_chars_gets_keyword_error(): void
    {
        $overrides = [
            'keyword' => str_repeat('あ', 256),
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Max', $rejectingRules['keyword'] ?? []);
    }

    /**
     * 配列のキーワードを渡すと、`keyword` が `rules()` の `string` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_array_keyword_gets_keyword_error(): void
    {
        $overrides = [
            'keyword' => ['猫'],
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('String', $rejectingRules['keyword'] ?? []);
    }

    /**
     * `messages()` を呼ぶと、入力項目と規則ごとに決めた文言を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_messages_returns_error_messages(): void
    {
        $request = new IndexBookRequest;

        $messages = $request->messages();

        $expectedMessages = [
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
        $this->assertSame($expectedMessages, $messages);
    }

    /**
     * ジャンルを作り、そのジャンルで絞り込む正しい検索条件を用意し、渡した値で上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @param  bool  $hasGenre  絞り込むジャンルをデータベースに作るか
     * @return array<string, mixed> `rules()` で確かめる値
     */
    private function prepareValues(array $overrides = [], bool $hasGenre = true): array
    {
        if ($hasGenre) {
            $genreValues = [
                'id' => 1,
            ];
            Genre::factory()
                ->create($genreValues);
        }
        $values = [
            'genre' => 1,
            'page' => null,
            'per_page' => null,
            'keyword' => null,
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
        $request = new IndexBookRequest;
        $validator = Validator::make($values, $request->rules());
        // `failed()` は入力チェックを動かす前だと空を返すので、先に `fails()` で入力チェックを動かす。
        $validator->fails();

        return collect($validator->failed())->map(fn (array $rules) => array_keys($rules))
            ->all();
    }
}
