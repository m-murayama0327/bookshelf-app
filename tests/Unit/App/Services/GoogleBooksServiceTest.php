<?php

namespace Tests\Unit\App\Services;

use App\Services\GoogleBooksService;
use Closure;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Throwable;

class GoogleBooksServiceTest extends TestCase
{
    /**
     * 鍵がないときに、Google Books に書籍がある ISBN を渡すと、`findByIsbn()` が鍵を付けずに問い合わせ、書籍の情報を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_find_by_isbn_returns_book_fields(): void
    {
        // `Http::recorded()` の記録には打ち切りの秒数が残らないため、見本の応答を返す関数が受け取る `$options` から取り出しておく。
        $respondAndKeepTimeout = function (Request $request, array $options) use (&$sentTimeout) {
            $sentTimeout = $options['timeout'];

            return Http::response($this->prepareVolumes());
        };
        $this->prepareGoogleBooks($respondAndKeepTimeout);
        $service = new GoogleBooksService;

        $bookInfo = $service->findByIsbn('9784062937061');

        $this->assertSame('こころ', $bookInfo['title']);
        $this->assertSame('夏目漱石', $bookInfo['author']);
        $this->assertSame('2026-12-15', $bookInfo['published_date']);
        $this->assertSame('先生と私の物語。', $bookInfo['description']);
        $this->assertSame('https://example.com/kokoro.jpg', $bookInfo['image_url']);
        [$sentRequest] = Http::recorded()->first();
        $this->assertSame('isbn:9784062937061', $sentRequest['q']);
        $this->assertArrayNotHasKey('key', $sentRequest->data());
        $this->assertSame(5, $sentTimeout);
    }

    /**
     * 鍵があるときに ISBN を渡すと、`findByIsbn()` がその鍵を付けて Google Books に問い合わせることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_find_by_isbn_sends_configured_key(): void
    {
        $this->prepareGoogleBooks(apiKey: 'test-key');
        $service = new GoogleBooksService;

        $service->findByIsbn('9784062937061');

        [$sentRequest] = Http::recorded()->first();
        $this->assertSame('test-key', $sentRequest->data()['key'] ?? null);
    }

    /**
     * 著者が2人の書籍の ISBN を渡すと、`findByIsbn()` が2人の名前を1つにつないで返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_find_by_isbn_joins_multiple_authors(): void
    {
        $overrides = [
            'authors' => ['岸見一郎', '古賀史健'],
        ];
        $volumes = $this->prepareVolumes($overrides);
        $this->prepareGoogleBooks(Http::response($volumes));
        $service = new GoogleBooksService;

        $bookInfo = $service->findByIsbn('9784062937061');

        $this->assertSame('岸見一郎・古賀史健', $bookInfo['author']);
    }

    /**
     * タイトルと著者の項目がない書籍の ISBN を渡すと、`findByIsbn()` がその2つを空の文字にして返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_find_by_isbn_returns_empty_strings_for_missing_title_and_author(): void
    {
        $volumes = $this->prepareVolumes(missingKeys: ['title', 'authors']);
        $this->prepareGoogleBooks(Http::response($volumes));
        $service = new GoogleBooksService;

        $bookInfo = $service->findByIsbn('9784062937061');

        $this->assertSame('', $bookInfo['title']);
        $this->assertSame('', $bookInfo['author']);
    }

    /**
     * 出版日、説明、画像の項目がない書籍の ISBN を渡すと、`findByIsbn()` がその3つを `null` にして返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_find_by_isbn_returns_null_for_missing_fields(): void
    {
        $volumes = $this->prepareVolumes(missingKeys: ['publishedDate', 'description', 'imageLinks']);
        $this->prepareGoogleBooks(Http::response($volumes));
        $service = new GoogleBooksService;

        $bookInfo = $service->findByIsbn('9784062937061');

        $this->assertNull($bookInfo['published_date']);
        $this->assertNull($bookInfo['description']);
        $this->assertNull($bookInfo['image_url']);
    }

    /**
     * Google Books に書籍がない ISBN を渡すと、`findByIsbn()` が `null` を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_find_by_isbn_returns_null_when_book_is_not_found(): void
    {
        $volumes = [
            'totalItems' => 0,
        ];
        $this->prepareGoogleBooks(Http::response($volumes));
        $service = new GoogleBooksService;

        $bookInfo = $service->findByIsbn('9784062937061');

        $this->assertNull($bookInfo);
    }

    /**
     * Google Books がエラーを返したときに ISBN を渡すと、`findByIsbn()` がエラーが返ったことを知らせる例外を投げることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_find_by_isbn_throws_request_exception_when_refused(): void
    {
        $this->prepareGoogleBooks(Http::response(status: 503));
        $service = new GoogleBooksService;
        $exception = null;

        try {
            $service->findByIsbn('9784062937061');
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(RequestException::class, $exception);
        $this->assertStringContainsString('503', $exception->getMessage());
    }

    /**
     * Google Books が時間内に答えないときに ISBN を渡すと、`findByIsbn()` がつながらなかったことを知らせる例外を投げることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_find_by_isbn_throws_connection_exception_on_timeout(): void
    {
        $this->prepareGoogleBooks(fn () => throw new ConnectionException('Operation timed out'));
        $service = new GoogleBooksService;
        $exception = null;

        try {
            $service->findByIsbn('9784062937061');
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(ConnectionException::class, $exception);
        $this->assertStringContainsString('Operation timed out', $exception->getMessage());
    }

    /**
     * 書籍が1件見つかったときの Google Books の応答の見本を作り、渡された項目だけを変えるか外して返す。
     *
     * @param  array<string, mixed>  $overrides  書籍の情報から変える項目と値の組
     * @param  array<int, string>  $missingKeys  書籍の情報から外す項目の名前
     * @return array<string, mixed> Google Books の応答の本文
     */
    private function prepareVolumes(array $overrides = [], array $missingKeys = []): array
    {
        $volumeInfo = [
            'title' => 'こころ',
            'authors' => ['夏目漱石'],
            'publishedDate' => '2026-12-15',
            'description' => '先生と私の物語。',
            'imageLinks' => [
                'thumbnail' => 'https://example.com/kokoro.jpg',
            ],
            ...$overrides,
        ];

        return [
            'items' => [
                [
                    'volumeInfo' => Arr::except($volumeInfo, $missingKeys),
                ],
            ],
        ];
    }

    /**
     * Google Books の鍵の設定と、問い合わせたときに返る応答を決める。
     *
     * @param  Closure|PromiseInterface|null  $response  返す応答か、応答を作る関数（渡さなければ書籍が1件見つかった応答）
     * @param  string|null  $apiKey  設定に入れる鍵（渡さなければ鍵なし）
     * @return void 返す値はない
     */
    private function prepareGoogleBooks(Closure|PromiseInterface|null $response = null, ?string $apiKey = null): void
    {
        $settings = [
            'services.google_books.key' => $apiKey,
        ];
        config($settings);
        $fakeResponses = [
            'www.googleapis.com/books/v1/volumes*' => $response ?? Http::response($this->prepareVolumes()),
        ];
        Http::fake($fakeResponses);
    }
}
