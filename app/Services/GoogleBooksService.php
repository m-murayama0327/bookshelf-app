<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class GoogleBooksService
{
    private const VOLUMES_URL = 'https://www.googleapis.com/books/v1/volumes';

    // Google Books の答えが遅いときに利用者を長く待たせないため、5秒で打ち切る。
    private const TIMEOUT_SECONDS = 5;

    /**
     * ISBN で Google Books の書籍を探し、書籍の情報を返す。
     *
     * @param  string  $isbn  探す書籍の13桁の ISBN
     * @return array{title: string, author: string, published_date: string|null, description: string|null, image_url: string|null}|null 書籍の情報（見つからなければ `null`）
     *
     * @throws ConnectionException Google Books が時間内に答えないとき
     * @throws RequestException Google Books がエラーのステータスコードを返したとき
     */
    public function findByIsbn(string $isbn): ?array
    {
        $query = [
            'q' => "isbn:{$isbn}",
        ];
        $apiKey = config('services.google_books.key');
        // `.env` に鍵を入れていない環境では、空の鍵を送らないように `key` を付けない。
        if (filled($apiKey)) {
            $query['key'] = $apiKey;
        }

        $response = Http::timeout(self::TIMEOUT_SECONDS)
            ->get(self::VOLUMES_URL, $query)
            ->throw();
        $volumeInfo = $response->json('items.0.volumeInfo');
        // 書籍が見つからないときは答えに書籍が入っていないため、`null` を返して呼んだ側に知らせる。
        if ($volumeInfo === null) {
            return null;
        }

        return [
            // Google Books の API の定義は、タイトルと著者の項目が必ずあるとは決めていないため、ない項目は空の文字にする。
            'title' => $volumeInfo['title'] ?? '',
            'author' => collect($volumeInfo['authors'] ?? [])->implode('・'),
            'published_date' => $volumeInfo['publishedDate'] ?? null,
            'description' => $volumeInfo['description'] ?? null,
            'image_url' => $volumeInfo['imageLinks']['thumbnail'] ?? null,
        ];
    }
}
