<?php

namespace Tests\Feature\App\Http\Requests;

use App\Http\Requests\IndexBookRequest;
use App\Models\Genre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use ReflectionMethod;
use Tests\TestCase;

class IndexBookRequestTest extends TestCase
{
    use RefreshDatabase;

    /**
     * `authorize()` を呼ぶと、書籍一覧の検索を送ってよいという答えを返すことを確かめる。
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
     * 選択肢にあるジャンルの番号と並び順を送ると、`prepareForValidation()` がどちらの値も残すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_prepare_keeps_valid_values(): void
    {
        $values = $this->prepareValues();

        $remainingConditions = $this->runPrepareForValidation($values);

        $this->assertSame(1, $remainingConditions['genre'] ?? null);
        $this->assertSame('title', $remainingConditions['sort'] ?? null);
    }

    /**
     * ジャンルがないときに、ジャンルの番号を送ると、`prepareForValidation()` がその番号を外すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_missing_genre_is_dropped(): void
    {
        $values = $this->prepareValues(hasGenre: false);

        $remainingConditions = $this->runPrepareForValidation($values);

        $this->assertArrayNotHasKey('genre', $remainingConditions);
    }

    /**
     * 数字でないジャンルの番号を送ると、`prepareForValidation()` がその値を外すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_non_numeric_genre_is_dropped(): void
    {
        $overrides = [
            'genre' => 'abc',
        ];
        $values = $this->prepareValues($overrides);

        $remainingConditions = $this->runPrepareForValidation($values);

        $this->assertArrayNotHasKey('genre', $remainingConditions);
    }

    /**
     * 選択肢にない並び順を送ると、`prepareForValidation()` がその値を外すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_sort_not_in_options_is_dropped(): void
    {
        $overrides = [
            'sort' => 'price',
        ];
        $values = $this->prepareValues($overrides);

        $remainingConditions = $this->runPrepareForValidation($values);

        $this->assertArrayNotHasKey('sort', $remainingConditions);
    }

    /**
     * ジャンルがあるときに、その番号、選択肢にある並び順、空のキーワードを渡すと、`rules()` のどの規則でも止まらないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_rules_pass_valid_values(): void
    {
        $values = $this->prepareValues();

        $rejectingRules = $this->validateWithRules($values);

        $this->assertArrayNotHasKey('genre', $rejectingRules);
        $this->assertArrayNotHasKey('sort', $rejectingRules);
        $this->assertArrayNotHasKey('keyword', $rejectingRules);
    }

    /**
     * ジャンルがないときに、ジャンルの番号を渡すと、`genre` が `rules()` の `exists` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_missing_genre_is_stopped_by_rules(): void
    {
        $values = $this->prepareValues(hasGenre: false);

        $rejectingRules = $this->validateWithRules($values);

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

        $rejectingRules = $this->validateWithRules($values);

        $this->assertArrayNotHasKey('genre', $rejectingRules);
    }

    /**
     * 空の並び順を渡すと、`sort` が `rules()` のどの規則でも止まらないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_empty_sort_passes(): void
    {
        $overrides = [
            'sort' => null,
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->validateWithRules($values);

        $this->assertArrayNotHasKey('sort', $rejectingRules);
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

        $rejectingRules = $this->validateWithRules($values);

        $this->assertArrayNotHasKey('keyword', $rejectingRules);
    }

    /**
     * 数字でないジャンルの番号を渡すと、`genre` が `rules()` の `integer` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_non_numeric_genre_is_stopped_by_rules(): void
    {
        $overrides = [
            'genre' => 'abc',
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->validateWithRules($values);

        $this->assertContains('Integer', $rejectingRules['genre'] ?? []);
    }

    /**
     * 選択肢にない並び順を渡すと、`sort` が `rules()` の `in` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_sort_not_in_options_is_stopped_by_rules(): void
    {
        $overrides = [
            'sort' => 'price',
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->validateWithRules($values);

        $this->assertContains('In', $rejectingRules['sort'] ?? []);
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

        $rejectingRules = $this->validateWithRules($values);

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

        $rejectingRules = $this->validateWithRules($values);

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
        ];
        $this->assertSame($expectedMessages, $messages);
    }

    /**
     * ジャンルと並び順を選び、長すぎるキーワードを入れて検索すると、`failedValidation()` が入力した条件を全部残して書籍一覧の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_failed_validation_redirects_to_book_list_with_conditions(): void
    {
        $genre = Genre::factory()
            ->create();
        $conditions = [
            'genre' => $genre->id,
            'sort' => 'title',
        ];
        $longKeyword = str_repeat('あ', 256);
        $query = [
            'keyword' => $longKeyword,
            ...$conditions,
        ];

        $response = $this->get('/books?'.http_build_query($query));

        $response->assertStatus(302);
        $response->assertRedirect('/books?'.http_build_query($conditions));
        $response->assertSessionHas('error', 'キーワードは255文字以内で入力してください。');
        $response->assertSessionHasInput('keyword', $longKeyword);
    }

    /**
     * ジャンルと並び順を選び、配列のキーワードで検索すると、`failedValidation()` がジャンルと並び順だけを残して書籍一覧の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_failed_validation_drops_array_keyword(): void
    {
        $genre = Genre::factory()
            ->create();
        $conditions = [
            'genre' => $genre->id,
            'sort' => 'title',
        ];
        $query = [
            'keyword' => ['猫'],
            ...$conditions,
        ];

        $response = $this->get('/books?'.http_build_query($query));

        $response->assertStatus(302);
        $response->assertRedirect('/books?'.http_build_query($conditions));
        $response->assertSessionMissing('_old_input.keyword');
    }

    /**
     * 渡した検索条件を `prepareForValidation()` に通し、残った検索条件を返す。
     *
     * @param  array<string, mixed>  $values  URL に付ける検索条件
     * @return array<string, mixed> `prepareForValidation()` を通した後に残った検索条件
     */
    private function runPrepareForValidation(array $values): array
    {
        $request = IndexBookRequest::create('/books', 'GET', $values);
        $prepareMethod = new ReflectionMethod($request, 'prepareForValidation');
        $prepareMethod->invoke($request);

        return $request->all();
    }

    /**
     * ジャンルを作り、そのジャンルで絞り込んでタイトルの順に並べる正しい検索条件を用意し、渡した値で上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @param  bool  $hasGenre  絞り込むジャンルをデータベースに作るか
     * @return array<string, mixed> URL に付ける検索条件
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
            'sort' => 'title',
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
    private function validateWithRules(array $values): array
    {
        $request = new IndexBookRequest;
        $validator = Validator::make($values, $request->rules());
        // `failed()` は入力チェックを動かす前だと空を返すので、先に `fails()` で入力チェックを動かす。
        $validator->fails();

        return collect($validator->failed())->map(fn (array $rules) => array_keys($rules))
            ->all();
    }
}
