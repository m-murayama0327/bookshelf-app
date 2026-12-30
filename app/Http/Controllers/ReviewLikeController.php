<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Services\ReviewLikeService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ReviewLikeController extends Controller
{
    /**
     * レビューにログイン中の会員のいいねを足すか外し、ボタンを押した画面に戻す。
     *
     * @param  Request  $request  ログイン中の会員を取り出すのに使うリクエスト
     * @param  Review  $review  URL の番号で引いたレビュー
     * @param  ReviewLikeService  $reviewLikeService  いいねを足すか外すサービス
     * @return RedirectResponse ボタンを押した画面に戻す応答
     *
     * @throws NotFoundHttpException レビューを読み込んだ後、保存する前にそのレビューが消されたとき
     * @throws QueryException 外部キーの制約ではない理由でデータベースが保存を止めたとき
     */
    public function toggle(Request $request, Review $review, ReviewLikeService $reviewLikeService): RedirectResponse
    {
        try {
            $isAdded = $reviewLikeService->toggle($request->user(), $review);
        } catch (QueryException $exception) {
            // 1452 は、存在しない会員やレビューの番号を保存しようとしたときの MySQL のエラー番号なので、ほかの番号のエラーはここで扱わずにそのまま投げる。
            if ($exception->errorInfo[1] !== 1452) {
                throw $exception;
            }

            // レビューを読み込んだ後、保存する前にレビューが消されても 500 のエラーの画面にしないため、見つからないページを開いたときと同じ 404 の画面にする。
            abort(404);
        }

        return back()->with('success', $isAdded ? 'いいねを追加しました。' : 'いいねを解除しました。');
    }
}
