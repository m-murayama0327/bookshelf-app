<?php

namespace Tests\Feature\App\Http\Requests;

use App\Http\Requests\ShowBookIsbnRequest;
use App\Rules\Isbn13;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use ReflectionMethod;
use Tests\TestCase;

class ShowBookIsbnRequestTest extends TestCase
{
    /**
     * `authorize()` を呼ぶと、ISBN 検索を送ってよいという答えを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_authorize_returns_true(): void
    {
        $request = new ShowBookIsbnRequest;

        $isAuthorized = $request->authorize();

        $this->assertTrue($isAuthorized);
    }

    /**
     * URL のパスに ISBN を付けて送ると、`prepareForValidation()` がその ISBN を入力項目に加えることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_path_isbn_is_added_to_input(): void
    {
        $values = $this->runPrepareForValidation('9784167158057');

        $this->assertSame('9784167158057', $values['isbn'] ?? null);
    }

    /**
     * 正しい ISBN を渡すと、`isbn` が `rules()` のどの規則でも止まらないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_valid_isbn_passes(): void
    {
        $rejectingRules = $this->validateWithRules('9784167158057');

        $this->assertArrayNotHasKey('isbn', $rejectingRules);
    }

    /**
     * 最後の桁が計算式に合わない ISBN を渡すと、`isbn` が `rules()` の `Isbn13` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_isbn_with_wrong_check_digit_gets_isbn_error(): void
    {
        $rejectingRules = $this->validateWithRules('9784167158058');

        $this->assertContains(Isbn13::class, $rejectingRules['isbn'] ?? []);
    }

    /**
     * 1桁少ない ISBN を渡すと、`isbn` が `rules()` の `digits` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_isbn_of_12_digits_gets_isbn_error(): void
    {
        $rejectingRules = $this->validateWithRules('978416715805');

        $this->assertContains('Digits', $rejectingRules['isbn'] ?? []);
    }

    /**
     * 1桁多い ISBN を渡すと、`isbn` が `rules()` の `digits` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_isbn_of_14_digits_gets_isbn_error(): void
    {
        $rejectingRules = $this->validateWithRules('97841671580570');

        $this->assertContains('Digits', $rejectingRules['isbn'] ?? []);
    }

    /**
     * 数字でない文字を含む ISBN を渡すと、`isbn` が `rules()` の `digits` で止まることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_isbn_with_letter_gets_isbn_error(): void
    {
        $rejectingRules = $this->validateWithRules('978416715805X');

        $this->assertContains('Digits', $rejectingRules['isbn'] ?? []);
    }

    /**
     * `messages()` を呼ぶと、入力項目と規則ごとに決めた文言を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_messages_returns_error_messages(): void
    {
        $request = new ShowBookIsbnRequest;

        $messages = $request->messages();

        $expectedMessages = [
            'isbn.digits' => 'ISBNは13桁の数字で入力してください。',
        ];
        $this->assertSame($expectedMessages, $messages);
    }

    /**
     * 桁の足りない ISBN の入力チェックの結果を渡すと、`failedValidation()` が最初の文言を JSON で返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_failed_validation_returns_first_error_as_json(): void
    {
        $request = new ShowBookIsbnRequest;
        $values = [
            'isbn' => '978416715805',
        ];
        $validator = Validator::make($values, $request->rules(), $request->messages());
        $failedValidation = new ReflectionMethod($request, 'failedValidation');
        $exception = null;

        try {
            $failedValidation->invoke($request, $validator);
        } catch (HttpResponseException $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(HttpResponseException::class, $exception);
        $response = $exception->getResponse();
        $body = json_decode($response->getContent(), true);
        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame('ISBNは13桁の数字で入力してください。', $body['error'] ?? null);
    }

    /**
     * 渡した ISBN を URL のパスに付けたリクエストを `prepareForValidation()` に通し、できた入力項目を返す。
     *
     * @param  string  $isbn  URL のパスに付ける ISBN
     * @return array<string, mixed> `prepareForValidation()` を通した後の入力項目と値の組
     */
    private function runPrepareForValidation(string $isbn): array
    {
        $request = ShowBookIsbnRequest::create("/books/isbn/{$isbn}", 'GET');
        // 自分で作ったリクエストにはルートが付かず、URL のパスの ISBN を取り出せないため、URL に合うルートを探して付ける。
        $route = Route::getRoutes()->match($request);
        $request->setRouteResolver(fn () => $route);
        $prepareMethod = new ReflectionMethod($request, 'prepareForValidation');
        $prepareMethod->invoke($request);

        return $request->all();
    }

    /**
     * 渡された ISBN を `rules()` の規則で確かめ、止まった入力項目ごとに止めた規則の名前を返す。
     *
     * @param  string  $isbn  規則に合うかを確かめる ISBN
     * @return array<string, array<int, string>> 値を止めた規則の名前の一覧（キーは止まった入力項目の名前）
     */
    private function validateWithRules(string $isbn): array
    {
        $request = new ShowBookIsbnRequest;
        $values = [
            'isbn' => $isbn,
        ];
        $validator = Validator::make($values, $request->rules());
        // `failed()` は入力チェックを動かす前だと空を返すので、先に `fails()` で入力チェックを動かす。
        $validator->fails();

        return collect($validator->failed())->map(fn (array $rules) => array_keys($rules))
            ->all();
    }
}
