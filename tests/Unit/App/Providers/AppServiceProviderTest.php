<?php

namespace Tests\Unit\App\Providers;

use App\Providers\AppServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Tests\TestCase;

class AppServiceProviderTest extends TestCase
{
    /**
     * 本番でない環境でアプリを起動すると、`boot()` が遅延読み込みを止めることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_lazy_loading_is_prevented_outside_production(): void
    {
        $isPrevented = Model::preventsLazyLoading();

        $this->assertTrue($isPrevented);
    }

    /**
     * 本番の環境でアプリを起動すると、`boot()` が遅延読み込みを止めないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_lazy_loading_is_allowed_in_production(): void
    {
        $this->app['env'] = 'production';
        $provider = new AppServiceProvider($this->app);

        $provider->boot();
        $isPrevented = Model::preventsLazyLoading();

        $this->assertFalse($isPrevented);
    }
}
