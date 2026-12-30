<?php

namespace Tests\Feature\App\Http\Requests\Api;

use App\Http\Requests\Api\StoreBookRequest;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreBookRequestTest extends TestCase
{
    use RefreshDatabase;

    /**
     * `authorize()` を呼ぶと、公開 API の書籍登録を送ってよいという答えを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_authorize_returns_true(): void
    {
        $request = new StoreBookRequest;

        $isAuthorized = $request->authorize();

        $this->assertTrue($isAuthorized);
    }

    /**
     * 会員がいるときに、上限ちょうどの文字数のタイトルとその会員の番号を渡すと、`rules()` のどの規則でも止まらないことを確かめる。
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
     * 会員がいないときに、会員の番号を渡すと、`user_id` が `rules()` の `exists` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_missing_user_gets_user_id_error(): void
    {
        $values = $this->prepareValues(hasOwner: false);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Exists', $rejectingRules['user_id'] ?? []);
    }

    /**
     * タイトルが空だと、`title` が `rules()` の `required` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_empty_title_gets_title_error(): void
    {
        $overrides = [
            'title' => '',
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Required', $rejectingRules['title'] ?? []);
    }

    /**
     * タイトルが上限より1文字長いと、`title` が `rules()` の `max` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_title_of_256_chars_gets_title_error(): void
    {
        $overrides = [
            'title' => str_repeat('あ', 256),
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Max', $rejectingRules['title'] ?? []);
    }

    /**
     * タイトルが配列だと、`title` が `rules()` の `string` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_array_title_gets_title_error(): void
    {
        $overrides = [
            'title' => ['吾輩は猫である'],
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('String', $rejectingRules['title'] ?? []);
    }

    /**
     * 登録者の番号を送らないと、`user_id` が `rules()` の `required` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_no_user_id_gets_user_id_error(): void
    {
        $values = $this->prepareValues();
        unset($values['user_id']);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Required', $rejectingRules['user_id'] ?? []);
    }

    /**
     * 登録者の番号が数字でないと、`user_id` が `rules()` の `integer` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_non_numeric_user_id_gets_user_id_error(): void
    {
        $overrides = [
            'user_id' => 'abc',
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Integer', $rejectingRules['user_id'] ?? []);
    }

    /**
     * `messages()` を呼ぶと、`bookMessages()` の文言と登録者の番号の文言を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_messages_returns_error_messages(): void
    {
        $request = new StoreBookRequest;

        $messages = $request->messages();

        // 書籍の文言の中身は `ValidatesBookTest` で確かめるので、ここでは `bookMessages()` の文言のうち1つだけを見て、返し忘れていないかを確かめる。
        $this->assertSame('タイトルを入力してください。', $messages['title.required'] ?? null);
        $expectedUserIdMessages = [
            'user_id.required' => '登録者IDを入力してください。',
            'user_id.integer' => '登録者IDは数字で入力してください。',
            'user_id.exists' => '指定した登録者が見つからないため、登録者IDを確かめてください。',
        ];
        $this->assertSame($expectedUserIdMessages, array_intersect_key($messages, $expectedUserIdMessages));
    }

    /**
     * ジャンルと登録者にする会員を作り、その2つを入れた公開 API の正しい書籍登録の値を用意し、渡した値で上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @param  bool  $hasOwner  登録者にする会員をデータベースに作るか
     * @return array<string, mixed> 公開 API の書籍登録で送る値
     */
    private function prepareValues(array $overrides = [], bool $hasOwner = true): array
    {
        $genreValues = [
            'id' => 1,
        ];
        Genre::factory()
            ->create($genreValues);
        if ($hasOwner) {
            $ownerValues = [
                'id' => 1,
            ];
            User::factory()
                ->create($ownerValues);
        }
        $values = [
            'title' => str_repeat('あ', 255),
            'author' => '夏目漱石',
            'isbn' => '9784167158057',
            'published_date' => '2026-12-15',
            'genres' => [1],
            'user_id' => 1,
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
        $request = new StoreBookRequest;
        $validator = Validator::make($values, $request->rules());
        // `failed()` は入力チェックを動かす前だと空を返すので、先に `fails()` で入力チェックを動かす。
        $validator->fails();

        return collect($validator->failed())->map(fn (array $rules) => array_keys($rules))
            ->all();
    }
}
