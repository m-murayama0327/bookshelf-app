<?php

namespace Tests\Unit\Lang;

use Tests\TestCase;

class JaJsonTest extends TestCase
{
    /**
     * アプリの言語が日本語のときに、`lang/ja.json` の `Not Found` の文言が日本語で返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_not_found_message_is_japanese(): void
    {
        $message = __('Not Found');

        $this->assertSame('ページが見つからないため、書籍一覧から探し直してください。', $message);
    }
}
