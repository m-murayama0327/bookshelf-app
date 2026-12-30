<?php

namespace Tests\Feature\App\Http\Requests;

use App\Http\Requests\StoreBookRequest;
use App\Models\Genre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreBookRequestTest extends TestCase
{
    use RefreshDatabase;

    /**
     * `authorize()` が `true` を返すことを確かめる。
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
     * タイトルが上限ちょうどの文字数でも、`rules()` のどの規則でも止まらないことを確かめる。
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
     * タイトルが空だと、`title` が `required` で止まることを確かめる。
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
     * タイトルが上限より1文字長いと、`title` が `max` で止まることを確かめる。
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
     * タイトルが配列だと、`title` が `string` で止まることを確かめる。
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
     * `messages()` が `bookMessages()` の文言を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_messages_returns_error_messages(): void
    {
        $request = new StoreBookRequest;

        $messages = $request->messages();

        // 文言の中身は `ValidatesBookTest` で確かめるので、ここでは `bookMessages()` の文言のうちの1つが入っているかで、返し忘れを見分ける。
        $this->assertSame('タイトルを入力してください。', $messages['title.required'] ?? null);
    }

    /**
     * 送る値が選ぶジャンルを作り、書籍の入力の規則を全部守った値に、渡した値を上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @param  bool  $hasSelectedGenre  送る値が選ぶジャンルを作るか
     * @return array<string, mixed> 書籍の登録で送る値
     */
    private function prepareValues(array $overrides = [], bool $hasSelectedGenre = true): array
    {
        // テストごとにどの項目も止まらない状態から1つだけ変えて試せるように、送る値が選ぶジャンルも値と一緒にここで作る。
        if ($hasSelectedGenre) {
            $genreValues = [
                'id' => 1,
            ];
            Genre::factory()
                ->create($genreValues);
        }

        $values = [
            'title' => str_repeat('あ', 255),
            'author' => '夏目漱石',
            'isbn' => '9784167158057',
            'published_date' => '2026-12-15',
            'genres' => [1],
        ];

        return array_merge($values, $overrides);
    }

    /**
     * 渡された値を `rules()` の規則で確かめ、止まった入力項目ごとに止めた規則の名前を返す。
     *
     * @param  array<string, mixed>  $values  確かめる送る値
     * @return array<string, array<int, string>> 止まった入力項目と、止めた規則の名前の一覧
     */
    private function rejectingRules(array $values): array
    {
        $validator = Validator::make($values, (new StoreBookRequest)->rules());
        // `failed()` は確かめを動かした後でないと空を返すので、結果を使わずに先に確かめを動かす。
        $validator->fails();

        return collect($validator->failed())->map(fn (array $rules) => array_keys($rules))
            ->all();
    }
}
