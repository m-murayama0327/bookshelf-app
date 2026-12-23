<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // 開発とテストでは関係の読み忘れ（N+1）を見つけ、本番では読み忘れが残っても画面を止めないように、本番でないときだけ遅延読み込みを止める。
        Model::preventLazyLoading(! $this->app->isProduction());
    }
}
