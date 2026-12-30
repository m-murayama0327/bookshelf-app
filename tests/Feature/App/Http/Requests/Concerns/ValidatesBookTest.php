<?php

namespace Tests\Feature\App\Http\Requests\Concerns;

use App\Http\Requests\Concerns\ValidatesBook;
use App\Models\Book;
use App\Models\Genre;
use App\Rules\Isbn13;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ValidatesBookTest extends TestCase
{
    use RefreshDatabase;

    /**
     * どの項目も規則を守った値は、`bookRules()` のどの規則でも止まらないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_book_rules_pass_valid_values(): void
    {
        $values = $this->prepareValues();

        $rejectingRules = $this->rejectingRules($values);

        $this->assertSame([], $rejectingRules);
    }

    /**
     * 選んだジャンルがないと、`genres.*` が `exists` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_missing_genre_gets_genres_error(): void
    {
        $values = $this->prepareValues([], hasSelectedGenre: false);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Exists', $rejectingRules['genres.0'] ?? []);
    }

    /**
     * 同じ ISBN の書籍がすでにあると、`isbn` が `unique` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_registered_isbn_gets_isbn_error(): void
    {
        $bookValues = [
            'isbn' => '9784167158057',
        ];
        Book::factory()
            ->create($bookValues);
        $values = $this->prepareValues();

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Unique', $rejectingRules['isbn'] ?? []);
    }

    /**
     * 説明が上限ちょうどの文字数なら、止まらないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_description_of_10000_chars_passes(): void
    {
        $overrides = [
            'description' => str_repeat('あ', 10000),
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertSame([], $rejectingRules);
    }

    /**
     * 画像URL が上限ちょうどの文字数なら、止まらないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_image_url_of_2048_chars_passes(): void
    {
        $overrides = [
            'image_url' => $this->urlOfLength(2048),
        ];
        $values = $this->prepareValues($overrides);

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
     * 著者が空だと、`author` が `required` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_empty_author_gets_author_error(): void
    {
        $overrides = [
            'author' => '',
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Required', $rejectingRules['author'] ?? []);
    }

    /**
     * 著者が上限より1文字長いと、`author` が `max` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_author_of_256_chars_gets_author_error(): void
    {
        $overrides = [
            'author' => str_repeat('あ', 256),
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Max', $rejectingRules['author'] ?? []);
    }

    /**
     * 著者が配列だと、`author` が `string` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_array_author_gets_author_error(): void
    {
        $overrides = [
            'author' => ['夏目漱石'],
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('String', $rejectingRules['author'] ?? []);
    }

    /**
     * ISBN が空だと、`isbn` が `required` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_empty_isbn_gets_isbn_error(): void
    {
        $overrides = [
            'isbn' => '',
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Required', $rejectingRules['isbn'] ?? []);
    }

    /**
     * ISBN の13桁目が計算式に合わないと、`isbn` が `Isbn13` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_isbn_with_wrong_check_digit_gets_isbn_error(): void
    {
        $overrides = [
            'isbn' => '9784167158058',
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains(Isbn13::class, $rejectingRules['isbn'] ?? []);
    }

    /**
     * ISBN が1桁少ないと、`isbn` が `digits` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_isbn_of_12_digits_gets_isbn_error(): void
    {
        $overrides = [
            'isbn' => '978416715805',
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Digits', $rejectingRules['isbn'] ?? []);
    }

    /**
     * ISBN が1桁多いと、`isbn` が `digits` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_isbn_of_14_digits_gets_isbn_error(): void
    {
        $overrides = [
            'isbn' => '97841671580570',
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Digits', $rejectingRules['isbn'] ?? []);
    }

    /**
     * ISBN に数字でない文字があると、`isbn` が `digits` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_isbn_with_letter_gets_isbn_error(): void
    {
        $overrides = [
            'isbn' => '978416715805X',
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Digits', $rejectingRules['isbn'] ?? []);
    }

    /**
     * ISBN が配列だと、`isbn` が `string` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_array_isbn_gets_isbn_error(): void
    {
        $overrides = [
            'isbn' => ['9784167158057'],
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('String', $rejectingRules['isbn'] ?? []);
    }

    /**
     * ISBN が数値だと、`isbn` が `string` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_integer_isbn_gets_isbn_error(): void
    {
        $overrides = [
            'isbn' => 9784167158058,
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('String', $rejectingRules['isbn'] ?? []);
    }

    /**
     * 出版日が空だと、`published_date` が `required` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_empty_published_date_gets_published_date_error(): void
    {
        $overrides = [
            'published_date' => '',
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Required', $rejectingRules['published_date'] ?? []);
    }

    /**
     * 出版日が日付でないと、`published_date` が `date_format` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_invalid_published_date_gets_published_date_error(): void
    {
        $overrides = [
            'published_date' => 'abc',
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('DateFormat', $rejectingRules['published_date'] ?? []);
    }

    /**
     * 出版日の年が5桁だと、`published_date` が `date_format` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_published_date_with_five_digit_year_gets_published_date_error(): void
    {
        $overrides = [
            'published_date' => '12026-12-15',
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('DateFormat', $rejectingRules['published_date'] ?? []);
    }

    /**
     * 説明が上限より1文字長いと、`description` が `max` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_description_of_10001_chars_gets_description_error(): void
    {
        $overrides = [
            'description' => str_repeat('あ', 10001),
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Max', $rejectingRules['description'] ?? []);
    }

    /**
     * 説明が配列だと、`description` が `string` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_array_description_gets_description_error(): void
    {
        $overrides = [
            'description' => ['説明'],
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('String', $rejectingRules['description'] ?? []);
    }

    /**
     * 画像URL が URL の形でないと、`image_url` が `url` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_invalid_image_url_gets_image_url_error(): void
    {
        $overrides = [
            'image_url' => 'abc',
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Url', $rejectingRules['image_url'] ?? []);
    }

    /**
     * 画像URL が上限より1文字長いと、`image_url` が `max` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_image_url_of_2049_chars_gets_image_url_error(): void
    {
        $overrides = [
            'image_url' => $this->urlOfLength(2049),
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Max', $rejectingRules['image_url'] ?? []);
    }

    /**
     * ジャンルを選ばないと、`genres` が `required` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_missing_genres_get_genres_error(): void
    {
        $overrides = [
            'genres' => [],
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Required', $rejectingRules['genres'] ?? []);
    }

    /**
     * ジャンルが配列でないと、`genres` が `array` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_non_array_genres_get_genres_error(): void
    {
        $overrides = [
            'genres' => 1,
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Array', $rejectingRules['genres'] ?? []);
    }

    /**
     * 違う2つのジャンルを選んでも、止まらないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_two_different_genres_pass(): void
    {
        $genreValues = [
            'id' => 2,
        ];
        Genre::factory()
            ->create($genreValues);
        $overrides = [
            'genres' => [1, 2],
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertSame([], $rejectingRules);
    }

    /**
     * 同じジャンルを2つ選ぶと、`genres.*` が `distinct` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_duplicated_genres_get_genres_error(): void
    {
        $overrides = [
            'genres' => [1, 1],
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Distinct', $rejectingRules['genres.0'] ?? []);
    }

    /**
     * ジャンルの番号が数字でないと、`genres.*` が `integer` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_non_numeric_genre_gets_genres_error(): void
    {
        $overrides = [
            'genres' => ['abc'],
        ];
        $values = $this->prepareValues($overrides);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Integer', $rejectingRules['genres.0'] ?? []);
    }

    /**
     * `bookMessages()` が入力項目と規則ごとの文言を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_book_messages_returns_error_messages(): void
    {
        $validatingClass = $this->validatingClass();

        $messages = $validatingClass->messages();

        $expectedMessages = [
            'title.required' => 'タイトルを入力してください。',
            'title.string' => 'タイトルは文字で入力してください。',
            'title.max' => 'タイトルは255文字以内で入力してください。',
            'author.required' => '著者を入力してください。',
            'author.string' => '著者は文字で入力してください。',
            'author.max' => '著者は255文字以内で入力してください。',
            'isbn.required' => 'ISBNを入力してください。',
            'isbn.string' => 'ISBNは13桁の数字で入力してください。',
            'isbn.digits' => 'ISBNは13桁の数字で入力してください。',
            'isbn.unique' => 'このISBNはすでに登録されているため、別のISBNを入力してください。',
            'published_date.required' => '出版日を入力してください。',
            'published_date.date_format' => '出版日は正しい日付で入力してください。',
            'description.string' => '説明は文字で入力してください。',
            'description.max' => '説明は10000文字以内で入力してください。',
            'image_url.url' => '画像URLはURLの形で入力してください。',
            'image_url.max' => '画像URLは2048文字以内で入力してください。',
            'genres.required' => 'ジャンルを1つ以上選択してください。',
            'genres.array' => 'ジャンルを1つ以上選択してください。',
            'genres.min' => 'ジャンルを1つ以上選択してください。',
            'genres.*.integer' => '選択したジャンルが見つからないため、選び直してください。',
            'genres.*.exists' => '選択したジャンルが見つからないため、選び直してください。',
            'genres.*.distinct' => '同じジャンルは1回だけ選択してください。',
        ];
        $this->assertSame($expectedMessages, $messages);
    }

    /**
     * 送る値が選ぶジャンルを作り、書籍の入力の規則を全部守った値に、渡した値を上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @param  bool  $hasSelectedGenre  送る値が選ぶジャンルを作るか
     * @return array<string, mixed> `bookRules()` で確かめる値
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
            'author' => str_repeat('い', 255),
            'isbn' => '9784167158057',
            'published_date' => '2026-12-15',
            'description' => null,
            'image_url' => null,
            'genres' => [1],
        ];

        return array_merge($values, $overrides);
    }

    /**
     * 渡された値を `bookRules()` の規則で確かめ、止まった入力項目ごとに止めた規則の名前を返す。
     *
     * @param  array<string, mixed>  $values  確かめる送る値
     * @return array<string, array<int, string>> 止まった入力項目と、止めた規則の名前の一覧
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
     * `ValidatesBook` を使い、規則と文言をテストから呼べるようにしたクラスを返す。
     *
     * @return object `rules()` と `messages()` を持つクラス
     */
    private function validatingClass(): object
    {
        return new class
        {
            use ValidatesBook;

            /**
             * `ValidatesBook` の規則を返す。
             *
             * @return array<string, array<int, mixed>> 入力項目の名前と規則の組
             */
            public function rules(): array
            {
                return $this->bookRules();
            }

            /**
             * `ValidatesBook` の文言を返す。
             *
             * @return array<string, string> 入力項目と規則の組と文言
             */
            public function messages(): array
            {
                return $this->bookMessages();
            }

            /**
             * 書籍登録の画面と同じく、URL に書籍の番号がないことにする。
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

    /**
     * 決めた文字数の URL を返す。
     *
     * @param  int  $length  URL の文字数
     * @return string 決めた文字数の URL
     */
    private function urlOfLength(int $length): string
    {
        $prefix = 'https://example.com/';

        return $prefix.str_repeat('a', $length - strlen($prefix));
    }
}
