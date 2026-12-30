<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Http\Requests\UpdateReviewRequest;
use App\Models\Book;
use App\Models\Review;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ReviewController extends Controller
{
    /**
     * 確かめた入力でログイン中の会員のレビューを書籍に作り、書籍詳細の画面に移す。
     *
     * @param  StoreReviewRequest  $request  確かめたレビューの投稿の入力
     * @param  Book  $book  URL の番号で引いた書籍
     * @return RedirectResponse 書籍詳細の画面に移す応答
     *
     * @throws ValidationException 同じ会員が同じ書籍に2件目のレビューを送り、データベースの一意の制約に止められたとき
     * @throws NotFoundHttpException 確かめの後に書籍が消され、データベースの外部キーの制約に止められたとき
     * @throws QueryException 一意の制約と書籍の外部キーの制約ではない理由でデータベースが保存を止めたとき
     */
    public function store(StoreReviewRequest $request, Book $book): RedirectResponse
    {
        try {
            $review = $book->reviews()->make($request->validated());
            $review->user()->associate($request->user());
            $review->save();
        } catch (UniqueConstraintViolationException) {
            // 同じ会員の同じ書籍の2件目は一意の制約で止めるので、500 のエラーの画面にせず、評価の欄の誤りとして書籍詳細の画面に戻す。
            $errors = [
                'rating' => 'すでにこの書籍のレビューを投稿しているため、投稿したレビューを編集してください。',
            ];

            throw ValidationException::withMessages($errors);
        } catch (QueryException $exception) {
            // MySQL は外部キーの制約がない親の行を指す行を止めるときに 1452 の番号を返すので、ほかの番号の例外はそのまま投げる。
            if ($exception->errorInfo[1] !== 1452) {
                throw $exception;
            }

            // 確かめの後に書籍が消されたときも 500 のエラーの画面にしないため、消えた書籍を開いたときと同じ 404 の画面にする。
            abort(404);
        }

        return redirect()->route('books.show', $book)->with('success', 'レビューを投稿しました。');
    }

    /**
     * 投稿者だけが開けるように確かめてから、レビューを渡して、レビュー編集の画面を返す。
     *
     * @param  Review  $review  URL の番号で引いたレビュー
     * @return View レビュー編集の画面
     */
    public function edit(Review $review): View
    {
        $this->authorize('update', $review);

        $viewData = [
            'review' => $review,
        ];

        return view('reviews.edit', $viewData);
    }

    /**
     * 投稿者だけが送れるように確かめてから、確かめた入力でレビューを更新し、そのレビューの書籍詳細の画面に移す。
     *
     * @param  UpdateReviewRequest  $request  確かめたレビューの更新の入力
     * @param  Review  $review  URL の番号で引いたレビュー
     * @return RedirectResponse 書籍詳細の画面に移す応答
     */
    public function update(UpdateReviewRequest $request, Review $review): RedirectResponse
    {
        $this->authorize('update', $review);

        $review->update($request->validated());

        return redirect()->route('books.show', $review->book_id)->with('success', 'レビューを更新しました。');
    }

    /**
     * 投稿者だけが消せるように確かめてからレビューを消し、そのレビューの書籍詳細の画面に移す。
     *
     * @param  Review  $review  URL の番号で引いたレビュー
     * @return RedirectResponse 書籍詳細の画面に移す応答
     */
    public function destroy(Review $review): RedirectResponse
    {
        $this->authorize('delete', $review);

        // いいねは、外部キーの決まりでレビューと一緒に消えるので、ここではレビューだけを消す。
        $review->delete();

        return redirect()->route('books.show', $review->book_id)->with('success', 'レビューを削除しました。');
    }
}
