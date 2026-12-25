<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * エラーの応答を JSON で返すかを返す。
     *
     * @param  Request  $request  エラーが起きたリクエスト
     * @param  Throwable  $e  起きたエラー
     * @return bool JSON で返すときは `true`
     */
    protected function shouldReturnJson($request, Throwable $e): bool
    {
        // `api/` で始まる URL に送る人は画面への転送を読めないため、`Accept` で JSON を求めなくても JSON で返す。
        return $request->is('api/*') || parent::shouldReturnJson($request, $e);
    }
}
