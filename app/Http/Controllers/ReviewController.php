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
     * ログイン中の会員のレビューを書籍に作り、書籍詳細の画面に移す。
     *
     * @param  StoreReviewRequest  $request  入力チェックを通ったレビュー投稿の入力
     * @param  Book  $book  URL の番号で引いた書籍
     * @return RedirectResponse 書籍詳細の画面に移す応答
     *
     * @throws ValidationException 同じ会員が同じ書籍に2件目のレビューを送ったとき
     * @throws NotFoundHttpException 書籍を読み込んだ後、保存する前にその書籍が消されたとき
     * @throws QueryException 一意の制約でも外部キーの制約でもない理由でデータベースが保存を止めたとき
     */
    public function store(StoreReviewRequest $request, Book $book): RedirectResponse
    {
        try {
            $review = $book->reviews()
                ->make($request->validated());
            $review->user()
                ->associate($request->user());
            $review->save();
        } catch (UniqueConstraintViolationException) {
            // 同じ会員の同じ書籍の2件目は一意の制約で止まるので、500 のエラーの画面にせず書籍詳細の画面に戻す。
            // 提供された書籍詳細の画面は評価とコメントの欄の下にしか誤りを出せないので、先にある評価の欄に出す。
            $errors = [
                'rating' => 'すでにこの書籍のレビューを投稿しているため、投稿したレビューを編集してください。',
            ];

            throw ValidationException::withMessages($errors);
        } catch (QueryException $exception) {
            // 1452 は、存在しない会員や書籍の番号を保存しようとしたときの MySQL のエラー番号なので、ほかの番号のエラーはここで扱わずにそのまま投げる。
            if ($exception->errorInfo[1] !== 1452) {
                throw $exception;
            }

            // 書籍を読み込んだ後、保存する前に書籍が消されても 500 のエラーの画面にしないため、消えた書籍を開いたときと同じ 404 の画面にする。
            abort(404);
        }

        return redirect()->route('books.show', $book)
            ->with('success', 'レビューを投稿しました。');
    }

    /**
     * 投稿者が開いたときだけ、レビュー編集の画面を返す。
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
     * 投稿者の更新だけを受け付けてレビューを更新し、書籍詳細の画面に移す。
     *
     * @param  UpdateReviewRequest  $request  入力チェックを通ったレビュー更新の入力
     * @param  Review  $review  URL の番号で引いたレビュー
     * @return RedirectResponse 書籍詳細の画面に移す応答
     */
    public function update(UpdateReviewRequest $request, Review $review): RedirectResponse
    {
        $this->authorize('update', $review);

        $review->update($request->validated());

        return redirect()->route('books.show', $review->book_id)
            ->with('success', 'レビューを更新しました。');
    }

    /**
     * 投稿者の削除だけを受け付けてレビューを消し、書籍詳細の画面に移す。
     *
     * @param  Review  $review  URL の番号で引いたレビュー
     * @return RedirectResponse 書籍詳細の画面に移す応答
     */
    public function destroy(Review $review): RedirectResponse
    {
        $this->authorize('delete', $review);

        // いいねは、外部キーの決まりでレビューと一緒に消えるので、ここではレビューだけを消す。
        $review->delete();

        return redirect()->route('books.show', $review->book_id)
            ->with('success', 'レビューを削除しました。');
    }
}
