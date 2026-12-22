<?php

namespace Tests\Unit\App\Providers;

use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\RegisterViewResponse;
use Tests\TestCase;

class FortifyServiceProviderTest extends TestCase
{
    /**
     * アプリを起動したときに、`boot()` が会員登録の画面の応答に `auth.register` の Blade を結び付けることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_register_view_is_auth_register(): void
    {
        $registerViewResponse = $this->app->make(RegisterViewResponse::class);

        $view = $registerViewResponse->toResponse(Request::create('/register'));

        $this->assertSame('auth.register', $view->name());
    }
}
