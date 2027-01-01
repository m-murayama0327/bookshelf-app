<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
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
     * 公開 API でトークンがないとき、書籍を操作する権限がないとき、書籍か URL が見つからないとき、送る回数が多すぎるときに返す応答を登録する。
     *
     * @return void 返す値はない
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        $renderApiUnauthenticated = function (AuthenticationException $exception, Request $request) {
            if ($request->is('api/*')) {
                $body = [
                    'message' => 'トークンを付けて送ってください。',
                ];

                return response()->json($body, 401);
            }
        };
        $this->renderable($renderApiUnauthenticated);

        $renderApiAccessDenied = function (AccessDeniedHttpException $exception, Request $request) {
            if ($request->is('api/*')) {
                $body = [
                    'message' => 'この書籍を操作する権限がありません。',
                ];

                return response()->json($body, 403);
            }
        };
        $this->renderable($renderApiAccessDenied);

        $renderApiNotFound = function (NotFoundHttpException $exception, Request $request) {
            if ($request->is('api/v1/books/*')) {
                $body = [
                    'message' => 'この番号の書籍が見つからないため、番号を確かめてください。',
                ];

                return response()->json($body, 404);
            }
            if ($request->is('api/*')) {
                $body = [
                    'message' => '指定したURLが見つからないため、URLを確かめてください。',
                ];

                return response()->json($body, 404);
            }
        };
        $this->renderable($renderApiNotFound);

        $renderApiThrottled = function (ThrottleRequestsException $exception, Request $request) {
            if ($request->is('api/*')) {
                $body = [
                    'message' => '試行回数が多すぎるため、1分ほど待ってからもう一度お試しください。',
                ];

                // 送る側のプログラムが待つ秒数を読めるように、Laravel が例外に付けた `Retry-After` を含むヘッダーをそのまま返す。
                return response()->json($body, 429, $exception->getHeaders());
            }
        };
        $this->renderable($renderApiThrottled);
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
