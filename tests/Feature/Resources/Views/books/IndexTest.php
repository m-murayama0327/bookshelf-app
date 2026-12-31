<?php

namespace Tests\Feature\Resources\Views\books;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndexTest extends TestCase
{
    use RefreshDatabase;

    /**
     * キーワードで検索すると、`index.blade.php` が検索したキーワードをキーワードの欄に出すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_shows_searched_keyword(): void
    {
        $query = [
            'keyword' => '猫',
        ];

        $response = $this->get('/books?'.http_build_query($query));

        $response->assertSee('id="keyword" value="猫"', false);
    }

    /**
     * 長すぎるキーワードで検索して書籍一覧の画面に戻されると、`index.blade.php` が入力したキーワードをキーワードの欄に出すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_shows_rejected_keyword(): void
    {
        $longKeyword = str_repeat('猫', 256);
        $query = [
            'keyword' => $longKeyword,
        ];

        $response = $this->followingRedirects()
            ->get('/books?'.http_build_query($query));

        $response->assertSee("id=\"keyword\" value=\"{$longKeyword}\"", false);
    }
}
