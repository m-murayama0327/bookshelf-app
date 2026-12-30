<?php

namespace Tests\Feature\App\Http\Requests;

use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use App\Models\Genre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class UpdateBookRequestTest extends TestCase
{
    use RefreshDatabase;

    /**
     * `authorize()` が `true` を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_authorize_returns_true(): void
    {
        $request = new UpdateBookRequest;

        $isAuthorized = $request->authorize();

        $this->assertTrue($isAuthorized);
    }

    /**
     * 書籍を自分の ISBN のまま更新すると、`rules()` のどの規則でも止まらないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_rules_pass_valid_values(): void
    {
        [$book, $values] = $this->prepareBookAndValues();

        $rejectingRules = $this->rejectingRules($book, $values);

        $this->assertSame([], $rejectingRules);
    }

    /**
     * 書籍の ISBN をほかの書籍と同じものに変えると、`isbn` が `unique` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_other_books_isbn_gets_isbn_error(): void
    {
        [$otherBook, $values] = $this->prepareBookAndValues();
        $bookValues = [
            'user_id' => $otherBook->user_id,
            'isbn' => '9784062937061',
        ];
        $book = Book::factory()
            ->create($bookValues);

        $rejectingRules = $this->rejectingRules($book, $values);

        $this->assertContains('Unique', $rejectingRules['isbn'] ?? []);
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
        [$book, $values] = $this->prepareBookAndValues($overrides);

        $rejectingRules = $this->rejectingRules($book, $values);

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
        [$book, $values] = $this->prepareBookAndValues($overrides);

        $rejectingRules = $this->rejectingRules($book, $values);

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
        [$book, $values] = $this->prepareBookAndValues($overrides);

        $rejectingRules = $this->rejectingRules($book, $values);

        $this->assertContains('String', $rejectingRules['title'] ?? []);
    }

    /**
     * `messages()` が `bookMessages()` の文言を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_messages_returns_error_messages(): void
    {
        $request = new UpdateBookRequest;

        $messages = $request->messages();

        // 文言の中身は `ValidatesBookTest` で確かめるので、ここでは `bookMessages()` の文言のうちの1つが入っているかで、返し忘れを見分ける。
        $this->assertSame('タイトルを入力してください。', $messages['title.required'] ?? null);
    }

    /**
     * 更新する書籍と、その書籍の更新で送る値を作って返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @return array{0: Book, 1: array<string, mixed>} 更新する書籍と、書籍の更新で送る値
     */
    private function prepareBookAndValues(array $overrides = []): array
    {
        $genreValues = [
            'id' => 1,
        ];
        Genre::factory()
            ->create($genreValues);
        $bookValues = [
            'isbn' => '9784167158057',
        ];
        $book = Book::factory()
            ->create($bookValues);
        $validValues = [
            'title' => str_repeat('あ', 255),
            'author' => '夏目漱石',
            'isbn' => '9784167158057',
            'published_date' => '2026-12-15',
            'genres' => [1],
        ];
        $values = array_merge($validValues, $overrides);

        return [$book, $values];
    }

    /**
     * 渡された書籍を更新する場面の `rules()` の規則で値を確かめ、止まった入力項目ごとに止めた規則の名前を返す。
     *
     * @param  Book  $book  更新する書籍
     * @param  array<string, mixed>  $values  確かめる送る値
     * @return array<string, array<int, string>> 止まった入力項目と、止めた規則の名前の一覧
     */
    private function rejectingRules(Book $book, array $values): array
    {
        $request = UpdateBookRequest::create("/books/{$book->id}", 'PUT');
        // 画面から送ったときと同じく `$this->route('book')` で更新する書籍の番号を読めるように、`/books/{book}` のルートと突き合わせた結果を渡す。
        $request->setRouteResolver(fn () => (new Route('PUT', '/books/{book}', []))->bind($request));

        $validator = Validator::make($values, $request->rules());
        // `failed()` は確かめを動かした後でないと空を返すので、結果を使わずに先に確かめを動かす。
        $validator->fails();

        return collect($validator->failed())->map(fn (array $rules) => array_keys($rules))
            ->all();
    }
}
