<?php

namespace Tests\Feature\App\Http\Requests;

use App\Http\Requests\UpdateGenreRequest;
use App\Models\Genre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class UpdateGenreRequestTest extends TestCase
{
    use RefreshDatabase;

    /**
     * `authorize()` を呼ぶと、ジャンルの更新を送ってよいという答えを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_authorize_returns_true(): void
    {
        $request = new UpdateGenreRequest;

        $isAuthorized = $request->authorize();

        $this->assertTrue($isAuthorized);
    }

    /**
     * 名前が255文字のジャンルがあるときに、そのジャンルの更新で同じ名前を渡すと、`rules()` のどの規則でも止まらないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_rules_pass_valid_values(): void
    {
        [$genre, $values] = $this->prepareGenreAndValues();

        $rejectingRules = $this->rejectingRules($genre, $values);

        $this->assertSame([], $rejectingRules);
    }

    /**
     * 名前が255文字のジャンルと別のジャンルがあるときに、別のジャンルの更新で255文字のジャンルと同じ名前を渡すと、`name` が `unique` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_other_genres_name_gets_name_error(): void
    {
        [, $values] = $this->prepareGenreAndValues();
        $genre = Genre::factory()->create();

        $rejectingRules = $this->rejectingRules($genre, $values);

        $this->assertContains('Unique', $rejectingRules['name'] ?? []);
    }

    /**
     * 名前が255文字のジャンルがあるときに、そのジャンルの更新で空の名前を渡すと、`name` が `required` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_empty_name_gets_name_error(): void
    {
        $overrides = [
            'name' => '',
        ];
        [$genre, $values] = $this->prepareGenreAndValues($overrides);

        $rejectingRules = $this->rejectingRules($genre, $values);

        $this->assertContains('Required', $rejectingRules['name'] ?? []);
    }

    /**
     * 名前が255文字のジャンルがあるときに、そのジャンルの更新で上限より1文字長い名前を渡すと、`name` が `max` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_name_of_256_chars_gets_name_error(): void
    {
        $overrides = [
            'name' => str_repeat('あ', 256),
        ];
        [$genre, $values] = $this->prepareGenreAndValues($overrides);

        $rejectingRules = $this->rejectingRules($genre, $values);

        $this->assertContains('Max', $rejectingRules['name'] ?? []);
    }

    /**
     * 名前が255文字のジャンルがあるときに、そのジャンルの更新で配列の名前を渡すと、`name` が `string` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_array_name_gets_name_error(): void
    {
        $overrides = [
            'name' => ['文学'],
        ];
        [$genre, $values] = $this->prepareGenreAndValues($overrides);

        $rejectingRules = $this->rejectingRules($genre, $values);

        $this->assertContains('String', $rejectingRules['name'] ?? []);
    }

    /**
     * `messages()` を呼ぶと、`genreMessages()` の文言を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_messages_returns_error_messages(): void
    {
        $request = new UpdateGenreRequest;

        $messages = $request->messages();

        // 文言の中身は `ValidatesGenreTest` で確かめるので、ここでは `genreMessages()` の文言のうちの1つが入っているかで返し忘れを見分ける。
        $this->assertSame('ジャンル名を入力してください。', $messages['name.required'] ?? null);
    }

    /**
     * 名前が255文字のジャンルとそのジャンルと同じ名前の送る値を作り、送る値を渡した値で上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @return array{0: Genre, 1: array<string, mixed>} 作ったジャンルとジャンルの更新で送る値
     */
    private function prepareGenreAndValues(array $overrides = []): array
    {
        $genreValues = [
            'name' => str_repeat('あ', 255),
        ];
        $genre = Genre::factory()
            ->create($genreValues);
        $validValues = [
            'name' => str_repeat('あ', 255),
        ];
        $values = array_merge($validValues, $overrides);

        return [$genre, $values];
    }

    /**
     * 渡されたジャンルの更新の `rules()` の規則で渡された値を確かめ、止まった入力項目ごとに止めた規則の名前を返す。
     *
     * @param  Genre  $genre  更新するジャンル
     * @param  array<string, mixed>  $values  確かめる送る値
     * @return array<string, array<int, string>> 止まった入力項目ごとに止めた規則の名前の一覧
     */
    private function rejectingRules(Genre $genre, array $values): array
    {
        $request = UpdateGenreRequest::create("/genres/{$genre->id}", 'PUT');
        // 画面から送ったときと同じく `$this->route('genre')` で更新するジャンルの番号を読めるように、`/genres/{genre}` のルートと突き合わせた結果を渡す。
        $request->setRouteResolver(fn () => (new Route('PUT', '/genres/{genre}', []))->bind($request));

        $validator = Validator::make($values, $request->rules());
        // `failed()` は確かめを動かした後でないと空を返すので、結果を使わずに先に確かめを動かす。
        $validator->fails();

        return collect($validator->failed())->map(fn (array $rules) => array_keys($rules))
            ->all();
    }
}
