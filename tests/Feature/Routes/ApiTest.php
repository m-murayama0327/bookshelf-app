<?php

namespace Tests\Feature\Routes;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * トークンを付けない人が公開 API の書籍一覧に送ると、`Api/V1/BookController` の `index()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_reaches_api_books_index(): void
    {
        $headers = [
            'Accept' => 'application/json',
        ];

        $response = $this->get('/api/v1/books', $headers);

        $response->assertOk();
        $response->assertJsonStructure(['data', 'links', 'meta']);
    }
}
