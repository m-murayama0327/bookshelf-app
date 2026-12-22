<?php

namespace Tests\Unit\App\Providers;

use App\Providers\RouteServiceProvider;
use Tests\TestCase;

class RouteServiceProviderTest extends TestCase
{
    /**
     * `HOME` を読むと、書籍一覧のパスを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_home_is_book_index(): void
    {
        $home = RouteServiceProvider::HOME;

        $this->assertSame('/', $home);
    }
}
