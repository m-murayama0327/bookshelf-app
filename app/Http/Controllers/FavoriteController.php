<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Services\FavoriteService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FavoriteController extends Controller
{
    // 要件のお気に入り一覧の「10件/ページ」のとおりにするため、1ページに出す書籍を10件にする。
    private const PER_PAGE = 10;

    /**
     * ログイン中の会員のお気に入りの書籍を1ページ分読んで、お気に入り一覧の画面を返す。
     *
     * @param  Request  $request  ログイン中の会員を取り出すのに使うリクエスト
     * @return View お気に入り一覧の画面
     */
    public function index(Request $request): View
    {
        $books = $request->user()
            ->favoriteBooks()
            ->orderByPivot('created_at', 'desc')
            // データベースは並べる値が同じ行の順を決めないため、開くたびに同じ並びになるように、足した日時の後に書籍の番号でも並べる。
            ->orderByDesc('books.id')
            ->paginate(self::PER_PAGE);

        $viewData = [
            'books' => $books,
        ];

        return view('favorites.index', $viewData);
    }

    /**
     * ログイン中の会員のお気に入りに書籍を足すか外し、ボタンを押した画面に戻す。
     *
     * @param  Request  $request  ログイン中の会員を取り出すのに使うリクエスト
     * @param  Book  $book  URL の番号で引いた書籍
     * @param  FavoriteService  $favoriteService  お気に入りに足すか外すサービス
     * @return RedirectResponse ボタンを押した画面に戻す応答
     *
     * @throws NotFoundHttpException 書籍を読み込んだ後、保存する前にその書籍が消されたとき
     * @throws QueryException 外部キーの制約ではない理由でデータベースが保存を止めたとき
     */
    public function toggle(Request $request, Book $book, FavoriteService $favoriteService): RedirectResponse
    {
        try {
            $isAdded = $favoriteService->toggle($request->user(), $book);
        } catch (QueryException $exception) {
            // 1452 は、存在しない会員や書籍の番号を保存しようとしたときの MySQL のエラー番号なので、ほかの番号のエラーはここで扱わずにそのまま投げる。
            if ($exception->errorInfo[1] !== 1452) {
                throw $exception;
            }

            // 書籍を読み込んだ後、保存する前に書籍が消されても 500 のエラーの画面にしないため、消えた書籍を開いたときと同じ 404 の画面にする。
            abort(404);
        }

        return back()->with('success', $isAdded ? 'お気に入りに追加しました。' : 'お気に入りから削除しました。');
    }
}
