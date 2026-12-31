<?php

namespace Tests\Feature\App\Http\Requests;

use App\Http\Requests\IndexBookRequest;
use App\Models\Genre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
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
     * 空のキーワードを渡すと、`rules()` のどの規則でも止まらないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_rules_pass_valid_values(): void
    {
        $values = $this->prepareValues();

        $rejectingRules = $this->validateWithRules($values);

        $this->assertArrayNotHasKey('keyword', $rejectingRules);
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
     * 規則を全部守った検索条件を用意し、渡した値で上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @return array<string, mixed> `rules()` で確かめる値
     */
    private function prepareValues(array $overrides = []): array
    {
        $values = [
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
