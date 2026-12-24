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
     * ログイン中の会員のお気に入りの書籍をお気に入りに足した日時の新しい順に10件ずつ読んで、お気に入り一覧の画面を返す。
     *
     * @param  Request  $request  ログイン中の会員を引く要求
     * @return View お気に入り一覧の画面
     */
    public function index(Request $request): View
    {
        // 同じ秒に足したお気に入りでも開くたびに同じ並びになるように、足した日時の後に書籍の番号でも並べる。
        $books = $request->user()
            ->favoriteBooks()
            ->orderByPivot('created_at', 'desc')
            ->orderByDesc('books.id')
            ->paginate(self::PER_PAGE);

        $viewData = [
            'books' => $books,
        ];

        return view('favorites.index', $viewData);
    }

    /**
     * ログイン中の会員のお気に入りに書籍を足すか外し、ボタンを押した画面に結果の文言と一緒に戻す。
     *
     * @param  Request  $request  ログイン中の会員を引く要求
     * @param  Book  $book  URL の番号で引いた書籍
     * @param  FavoriteService  $favoriteService  お気に入りに足すか外すサービス
     * @return RedirectResponse ボタンを押した画面に戻す応答
     *
     * @throws NotFoundHttpException 確かめの後に書籍が消され、データベースの外部キーの制約に止められたとき
     * @throws QueryException 書籍の外部キーの制約ではない理由でデータベースが書き込みを止めたとき
     */
    public function toggle(Request $request, Book $book, FavoriteService $favoriteService): RedirectResponse
    {
        try {
            $isAdded = $favoriteService->toggle($request->user(), $book);
        } catch (QueryException $exception) {
            // MySQL は外部キーの制約がない親の行を指す行を止めるときに 1452 の番号を返すので、ほかの番号の例外はそのまま投げる。
            if ($exception->errorInfo[1] !== 1452) {
                throw $exception;
            }

            // 確かめの後に書籍が消されたときも 500 のエラーの画面にしないため、消えた書籍を開いたときと同じ 404 の画面にする。
            abort(404);
        }

        return back()->with('success', $isAdded ? 'お気に入りに追加しました。' : 'お気に入りから削除しました。');
    }
}
