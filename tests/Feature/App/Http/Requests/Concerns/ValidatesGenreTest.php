<?php

namespace Tests\Feature\App\Http\Requests\Concerns;

use App\Http\Requests\Concerns\ValidatesGenre;
use App\Models\Genre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ValidatesGenreTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 同じ名前のジャンルがないときに、上限ちょうどの文字数の名前を渡すと、`genreRules()` のどの規則でも止まらないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_genre_rules_pass_valid_values(): void
    {
        $values = $this->prepareValues();

        $rejectingRules = $this->rejectingRules($values);

        $this->assertSame([], $rejectingRules);
    }

    /**
     * 同じ名前のジャンルがあるときに、その名前を渡すと、`name` が `unique` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_registered_name_gets_name_error(): void
    {
        $values = $this->prepareValues();
        $genreValues = [
            'name' => $values['name'],
        ];
        Genre::factory()
            ->create($genreValues);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Unique', $rejectingRules['name'] ?? []);
    }

    /**
     * 空の名前を渡すと、`name` が `required` で止まることを確かめる。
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
     * 上限より1文字長い名前を渡すと、`name` が `max` で止まることを確かめる。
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
     * 配列の名前を渡すと、`name` が `string` で止まることを確かめる。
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
     * `genreMessages()` を呼ぶと、入力項目と規則ごとに決めた文言を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_genre_messages_returns_error_messages(): void
    {
        $validatingClass = $this->validatingClass();

        $messages = $validatingClass->messages();

        $expectedMessages = [
            'name.required' => 'ジャンル名を入力してください。',
            'name.string' => 'ジャンル名は文字で入力してください。',
            'name.max' => 'ジャンル名は255文字以内で入力してください。',
            'name.unique' => 'このジャンル名はすでに登録されているため、別のジャンル名を入力してください。',
        ];
        $this->assertSame($expectedMessages, $messages);
    }

    /**
     * ジャンルの入力の規則を全部守った値を作り、渡した値で上書きして返す。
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
     * 渡された値を `genreRules()` の規則で確かめ、止まった入力項目ごとに止めた規則の名前を返す。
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
     * 規則と文言をテストから呼べるように `ValidatesGenre` を使ったクラスを返す。
     *
     * @return object `rules()` と `messages()` を持つクラス
     */
    private function validatingClass(): object
    {
        return new class
        {
            use ValidatesGenre;

            /**
             * `ValidatesGenre` の規則を返す。
             *
             * @return array<string, array<int, mixed>> 入力項目の名前と規則の組
             */
            public function rules(): array
            {
                return $this->genreRules();
            }

            /**
             * `ValidatesGenre` の文言を返す。
             *
             * @return array<string, string> 入力項目と規則の組と文言
             */
            public function messages(): array
            {
                return $this->genreMessages();
            }

            /**
             * URL にジャンルの番号がないことにして、いつも `null` を返す。
             *
             * @param  string  $name  URL の値の名前
             * @return null いつも `null`
             */
            public function route(string $name): null
            {
                return null;
            }
        };
    }
}
