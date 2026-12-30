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
     * 名前が上限ちょうどの文字数のジャンルを同じ名前のまま更新すると、`rules()` のどの規則でも止まらないことを確かめる。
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
     * ジャンルの名前をほかのジャンルと同じ名前に変えると、`name` が `rules()` の `unique` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_other_genres_name_gets_name_error(): void
    {
        [, $values] = $this->prepareGenreAndValues();
        $genre = Genre::factory()
            ->create();

        $rejectingRules = $this->rejectingRules($genre, $values);

        $this->assertContains('Unique', $rejectingRules['name'] ?? []);
    }

    /**
     * ジャンルの名前を空にして更新すると、`name` が `rules()` の `required` で止まることを確かめる。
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
     * ジャンルの名前を上限より1文字長くして更新すると、`name` が `rules()` の `max` で止まることを確かめる。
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
     * ジャンルの名前を配列にして更新すると、`name` が `rules()` の `string` で止まることを確かめる。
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

        // 文言の中身は `ValidatesGenreTest` で確かめるので、ここでは `genreMessages()` の文言のうち1つだけを見て、返し忘れていないかを確かめる。
        $this->assertSame('ジャンル名を入力してください。', $messages['name.required'] ?? null);
    }

    /**
     * 更新するジャンルとその更新で送る値を作り、送る値を渡した値で上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @return array{0: Genre, 1: array<string, mixed>} 更新するジャンルとその更新で送る値
     */
    private function prepareGenreAndValues(array $overrides = []): array
    {
        // 名前が上限ちょうどの長さでも、名前を変えずに更新できることを確かめるため、ジャンルの名前と送る名前を同じ255文字にする。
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
     * 渡されたジャンルを更新する場面の `rules()` の規則で値を確かめ、止まった入力項目ごとに止めた規則の名前を返す。
     *
     * @param  Genre  $genre  更新するジャンル
     * @param  array<string, mixed>  $values  規則に合うかを確かめる値
     * @return array<string, array<int, string>> 値を止めた規則の名前の一覧（キーは止まった入力項目の名前）
     */
    private function rejectingRules(Genre $genre, array $values): array
    {
        $request = UpdateGenreRequest::create("/genres/{$genre->id}", 'PUT');
        // 画面から送ったときと同じく `$this->route('genre')` で更新するジャンルの番号を読めるように、`/genres/{genre}` のルートをリクエストに結び付ける。
        $request->setRouteResolver(fn () => (new Route('PUT', '/genres/{genre}', []))->bind($request));

        $validator = Validator::make($values, $request->rules());
        // `failed()` は入力チェックを動かす前だと空を返すので、先に `fails()` で入力チェックを動かす。
        $validator->fails();

        return collect($validator->failed())->map(fn (array $rules) => array_keys($rules))
            ->all();
    }
}
