<?php

namespace Tests\Unit\Config;

use Tests\TestCase;

class ServicesTest extends TestCase
{
    /**
     * 環境変数に Google Books の鍵を入れて `config/services.php` を読み込むと、`google_books` の `key` にその鍵が入ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_google_books_key_reads_env(): void
    {
        $_SERVER['GOOGLE_BOOKS_API_KEY'] = 'test-key';

        try {
            $config = require base_path('config/services.php');
        } finally {
            unset($_SERVER['GOOGLE_BOOKS_API_KEY']);
        }

        $this->assertSame('test-key', $config['google_books']['key']);
    }

    /**
     * 環境変数に Google Books の鍵がないときに `config/services.php` を読み込むと、`google_books` の `key` が `null` になることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_google_books_key_is_null_without_env(): void
    {
        // 手元の `.env` に鍵の行があっても、鍵がないときの値を確かめられるように、Laravel が `.env` から読み込んだ鍵を3か所とも消す。
        unset($_SERVER['GOOGLE_BOOKS_API_KEY'], $_ENV['GOOGLE_BOOKS_API_KEY']);
        putenv('GOOGLE_BOOKS_API_KEY');

        $config = require base_path('config/services.php');

        $this->assertArrayHasKey('key', $config['google_books']);
        $this->assertNull($config['google_books']['key']);
    }
}
