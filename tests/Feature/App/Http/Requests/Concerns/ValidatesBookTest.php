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
     * どの項目も規則を守った値を渡すと、`bookRules()` のどの規則でも止まらないことを確かめる。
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
     * データベースにないジャンルを選ぶと、`genres.*` が `bookRules()` の `exists` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_missing_genre_gets_genres_error(): void
    {
        $values = $this->prepareValues(hasSelectedGenre: false);

        $rejectingRules = $this->rejectingRules($values);

        $this->assertContains('Exists', $rejectingRules['genres.0'] ?? []);
    }

    /**
     * 同じ ISBN の書籍がすでにあると、`isbn` が `bookRules()` の `unique` で止まることを確かめる。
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
     * 説明が上限ちょうどの文字数だと、`bookRules()` のどの規則でも止まらないことを確かめる。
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
     * 画像URL が上限ちょうどの文字数だと、`bookRules()` のどの規則でも止まらないことを確かめる。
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
     * タイトルが空だと、`title` が `bookRules()` の `required` で止まることを確かめる。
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
     * タイトルが上限より1文字長いと、`title` が `bookRules()` の `max` で止まることを確かめる。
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
     * タイトルが配列だと、`title` が `bookRules()` の `string` で止まることを確かめる。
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
     * 著者が空だと、`author` が `bookRules()` の `required` で止まることを確かめる。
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
     * 著者が上限より1文字長いと、`author` が `bookRules()` の `max` で止まることを確かめる。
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
     * 著者が配列だと、`author` が `bookRules()` の `string` で止まることを確かめる。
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
     * ISBN が空だと、`isbn` が `bookRules()` の `required` で止まることを確かめる。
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
     * ISBN の13桁目が計算式に合わないと、`isbn` が `bookRules()` の `Isbn13` で止まることを確かめる。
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
     * ISBN が1桁少ないと、`isbn` が `bookRules()` の `digits` で止まることを確かめる。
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
     * ISBN が1桁多いと、`isbn` が `bookRules()` の `digits` で止まることを確かめる。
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
     * ISBN に数字でない文字があると、`isbn` が `bookRules()` の `digits` で止まることを確かめる。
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
     * ISBN が配列だと、`isbn` が `bookRules()` の `string` で止まることを確かめる。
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
     * ISBN が数値だと、`isbn` が `bookRules()` の `string` で止まることを確かめる。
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
     * 出版日が空だと、`published_date` が `bookRules()` の `required` で止まることを確かめる。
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
     * 出版日が日付でないと、`published_date` が `bookRules()` の `date_format` で止まることを確かめる。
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
     * 出版日の年が5桁だと、`published_date` が `bookRules()` の `date_format` で止まることを確かめる。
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
     * 説明が上限より1文字長いと、`description` が `bookRules()` の `max` で止まることを確かめる。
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
     * 説明が配列だと、`description` が `bookRules()` の `string` で止まることを確かめる。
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
     * 画像URL が URL の形でないと、`image_url` が `bookRules()` の `url` で止まることを確かめる。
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
     * 画像URL が上限より1文字長いと、`image_url` が `bookRules()` の `max` で止まることを確かめる。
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
     * ジャンルを選ばないと、`genres` が `bookRules()` の `required` で止まることを確かめる。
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
     * ジャンルが配列でないと、`genres` が `bookRules()` の `array` で止まることを確かめる。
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
     * 違う2つのジャンルを選ぶと、`bookRules()` のどの規則でも止まらないことを確かめる。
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
     * 同じジャンルを2つ選ぶと、`genres.*` が `bookRules()` の `distinct` で止まることを確かめる。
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
     * ジャンルの番号が数字でないと、`genres.*` が `bookRules()` の `integer` で止まることを確かめる。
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
     * `bookMessages()` を呼ぶと、入力項目と規則ごとに決めた文言を返すことを確かめる。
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
     * ジャンルを作り、そのジャンルを選んだ正しい書籍の値を用意し、渡した値で上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @param  bool  $hasSelectedGenre  送る値で選ぶジャンルをデータベースに作るか
     * @return array<string, mixed> `bookRules()` で確かめる値
     */
    private function prepareValues(array $overrides = [], bool $hasSelectedGenre = true): array
    {
        // 規則を全部守った値の `genres` には実際にあるジャンルの番号が要るので、ジャンルもここで作る。
        // 選んだ番号のジャンルがないときも試せるように、ジャンルを作るかを引数で選べるようにする。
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
     * @param  array<string, mixed>  $values  規則に合うかを確かめる値
     * @return array<string, array<int, string>> 値を止めた規則の名前の一覧（キーは止まった入力項目の名前）
     */
    private function rejectingRules(array $values): array
    {
        $validatingClass = $this->validatingClass();
        $validator = Validator::make($values, $validatingClass->rules());
        // `failed()` は入力チェックを動かす前だと空を返すので、先に `fails()` で入力チェックを動かす。
        $validator->fails();

        return collect($validator->failed())->map(fn (array $rules) => array_keys($rules))
            ->all();
    }

    /**
     * `ValidatesBook` を使ったクラスのオブジェクトを返す。
     *
     * @return object `rules()` と `messages()` を持つオブジェクト
     */
    private function validatingClass(): object
    {
        // `bookRules()` と `bookMessages()` は `protected` でテストから直に呼べないため、`public` の `rules()` と `messages()` から2つを呼ぶクラスを作る。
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
             * @return array<string, string> 入力項目と規則の組ごとの文言
             */
            public function messages(): array
            {
                return $this->bookMessages();
            }

            /**
             * 書籍登録の画面と同じように、URL に書籍の番号がないことを表す `null` を返す。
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
