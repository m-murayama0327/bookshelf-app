<?php

namespace Tests\Unit\Config;

use App\Providers\FortifyServiceProvider;
use Illuminate\Support\Facades\App;
use Tests\TestCase;

class AppTest extends TestCase
{
    /**
     * アプリを起動したときに、`config/app.php` の `timezone` の設定で、`now()` が返す時刻の時間帯が日本の時間帯になることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_timezone_is_asia_tokyo(): void
    {
        $timezone = now()->getTimezone()
            ->getName();

        $this->assertSame('Asia/Tokyo', $timezone);
    }

    /**
     * アプリを起動したときに、`config/app.php` の `locale` の設定で、アプリの言語が日本語になることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_locale_is_ja(): void
    {
        $locale = App::getLocale();

        $this->assertSame('ja', $locale);
    }

    /**
     * アプリを起動したときに、`config/app.php` の `providers` の設定で、`FortifyServiceProvider` が読み込まれることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_fortify_service_provider_is_loaded(): void
    {
        $isLoaded = $this->app->providerIsLoaded(FortifyServiceProvider::class);

        $this->assertTrue($isLoaded);
    }
}
