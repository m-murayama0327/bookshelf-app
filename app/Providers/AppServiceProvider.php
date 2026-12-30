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
     * 本番でない環境で、関係の遅延読み込みをエラーにする。
     *
     * @return void 返す値はない
     */
    public function boot(): void
    {
        // 開発とテストで関係の読み忘れ（N+1）に気づけるようにするため、本番でないときは遅延読み込みをエラーにする。
        // 読み忘れが残っていても画面を出せるようにするため、本番では遅延読み込みをエラーにしない。
        Model::preventLazyLoading(! $this->app->isProduction());
    }
}
