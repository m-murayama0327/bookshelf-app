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
     * ログイン中の会員のいいねを足すか外し、ボタンを押した画面に結果の文言と一緒に戻す。
     *
     * @param  Request  $request  ログイン中の会員を引く要求
     * @param  Review  $review  URL の番号で引いたレビュー
     * @param  ReviewLikeService  $reviewLikeService  いいねを足すか外すサービス
     * @return RedirectResponse ボタンを押した画面に戻す応答
     *
     * @throws NotFoundHttpException 確かめの後にレビューが消され、データベースの外部キーの制約に止められたとき
     * @throws QueryException レビューの外部キーの制約ではない理由でデータベースが書き込みを止めたとき
     */
    public function toggle(Request $request, Review $review, ReviewLikeService $reviewLikeService): RedirectResponse
    {
        try {
            $isAdded = $reviewLikeService->toggle($request->user(), $review);
        } catch (QueryException $exception) {
            // MySQL は外部キーの制約がない親の行を指す行を止めるときに 1452 の番号を返すので、ほかの番号の例外はそのまま投げる。
            if ($exception->errorInfo[1] !== 1452) {
                throw $exception;
            }

            // 確かめの後にレビューが消されたときも 500 のエラーの画面にしないため、見つからないページを開いたときと同じ 404 の画面にする。
            abort(404);
        }

        return back()->with('success', $isAdded ? 'いいねを追加しました。' : 'いいねを解除しました。');
    }
}
