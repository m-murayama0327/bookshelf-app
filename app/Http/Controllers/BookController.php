<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use App\Models\Genre;
use App\Services\BookService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookController extends Controller
{
    // 要件の書籍一覧の「10件/ページ」のとおりにするため、1ページに出す書籍を10件にする。
    private const PER_PAGE = 10;

    /**
     * 書籍を登録の新しい順に10件ずつ、ジャンルとレビューの平均評価と一緒に読んで、書籍一覧の画面を返す。
     *
     * @return View 書籍一覧の画面
     */
    public function index(): View
    {
        $books = Book::with('genres')
            ->withAvg('reviews', 'rating')
            ->latestFirst()
            ->paginate(self::PER_PAGE);
        $viewData = [
            'books' => $books,
        ];

        return view('books.index', $viewData);
    }

    /**
     * 全部のジャンルを読んで、書籍登録の画面を返す。
     *
     * @return View 書籍登録の画面
     */
    public function create(): View
    {
        // データベースは並べ方を指定しない行の順を決めないため、開くたびに同じ並びになるようにジャンルを番号の小さい順に並べる。
        $genres = Genre::orderBy('id')
            ->get();
        $viewData = [
            'genres' => $genres,
        ];

        return view('books.create', $viewData);
    }

    /**
     * 確かめた入力で、ログインしている会員を登録者にして書籍を作り、作った書籍の詳細の画面に移す。
     *
     * @param  StoreBookRequest  $request  確かめた書籍の登録の入力
     * @param  BookService  $bookService  書籍を作る処理
     * @return RedirectResponse 作った書籍の詳細の画面に移す応答
     *
     * @throws ValidationException 確かめの後に、同じ ISBN の書籍ができたか選んだジャンルが消され、データベースの制約に止められたとき
     * @throws QueryException ISBN の一意の制約でもジャンルの外部キーの制約でもない理由でデータベースが書き込みを止めたとき
     */
    public function store(StoreBookRequest $request, BookService $bookService): RedirectResponse
    {
        try {
            $book = $bookService->create($request->user(), $request->validated());
        } catch (UniqueConstraintViolationException) {
            // 確かめの後に同じ ISBN が先に登録されたときも 500 のエラーの画面にせず、確かめの `unique` と同じ文言で入力の画面に戻す。
            $errors = [
                'isbn' => $request->messages()['isbn.unique'],
            ];

            throw ValidationException::withMessages($errors);
        } catch (QueryException $exception) {
            // MySQL は外部キーの制約がない親の行を指す行を止めるときに 1452 の番号を返すので、ほかの番号の例外はそのまま投げる。
            if ($exception->errorInfo[1] !== 1452) {
                throw $exception;
            }

            // 確かめの後に選んだジャンルが消されたときも 500 のエラーの画面にしないため、確かめの `exists` と同じ文言で入力の画面に戻す。
            $errors = [
                'genres' => $request->messages()['genres.*.exists'],
            ];

            throw ValidationException::withMessages($errors);
        }

        return redirect()->route('books.show', $book)->with('success', '書籍を登録しました。');
    }

    /**
     * 書籍を、ジャンル、レビューを書いた会員、レビューにいいねした会員と一緒に読んで、書籍詳細の画面を返す。
     *
     * @param  Book  $book  URL の番号で引いた書籍
     * @return View 書籍詳細の画面
     */
    public function show(Book $book): View
    {
        // 画面がレビューごとに書いた会員の名前といいねの数を出すので、レビューごとに読み直さないように先にまとめて読む。
        $book->load(['genres', 'reviews.user', 'reviews.likedByUsers']);
        $viewData = [
            'book' => $book,
        ];

        return view('books.show', $viewData);
    }

    /**
     * 登録者だけが開けるように確かめてから、書籍と全部のジャンルを渡して、書籍編集の画面を返す。
     *
     * @param  Book  $book  URL の番号で引いた書籍
     * @return View 書籍編集の画面
     */
    public function edit(Book $book): View
    {
        $this->authorize('update', $book);

        // データベースは並べ方を指定しない行の順を決めないため、開くたびに同じ並びになるようにジャンルを番号の小さい順に並べる。
        $genres = Genre::orderBy('id')
            ->get();
        $viewData = [
            'book' => $book,
            'genres' => $genres,
        ];

        return view('books.edit', $viewData);
    }

    /**
     * 登録者だけが送れるように確かめてから、確かめた値で書籍を更新し、更新した書籍の詳細に成功の文言と一緒に移す。
     *
     * @param  UpdateBookRequest  $request  確かめた書籍の更新の入力
     * @param  Book  $book  URL の番号で引いた書籍
     * @param  BookService  $bookService  書籍を更新するサービス
     * @return RedirectResponse 更新した書籍の詳細への移動
     *
     * @throws ValidationException 確かめの後に、同じ ISBN の書籍ができたか選んだジャンルが消され、データベースの制約に止められたとき
     * @throws ModelNotFoundException 確かめの後に更新する書籍が消されたとき
     * @throws QueryException ISBN の一意の制約でもジャンルの外部キーの制約でもない理由でデータベースが書き込みを止めたとき
     */
    public function update(UpdateBookRequest $request, Book $book, BookService $bookService): RedirectResponse
    {
        $this->authorize('update', $book);

        try {
            $bookService->update($book, $request->validated());
        } catch (UniqueConstraintViolationException) {
            // 確かめの後に同じ ISBN が先に登録されたときも 500 のエラーの画面にせず、確かめの `unique` と同じ文言で入力の画面に戻す。
            $errors = [
                'isbn' => $request->messages()['isbn.unique'],
            ];

            throw ValidationException::withMessages($errors);
        } catch (QueryException $exception) {
            // MySQL は外部キーの制約がない親の行を指す行を止めるときに 1452 の番号を返すので、ほかの番号の例外はそのまま投げる。
            if ($exception->errorInfo[1] !== 1452) {
                throw $exception;
            }

            // 確かめの後に選んだジャンルが消されたときも 500 のエラーの画面にしないため、確かめの `exists` と同じ文言で入力の画面に戻す。
            $errors = [
                'genres' => $request->messages()['genres.*.exists'],
            ];

            throw ValidationException::withMessages($errors);
        }

        return redirect()->route('books.show', $book)->with('success', '書籍を更新しました。');
    }

    /**
     * 登録者だけが消せるように確かめてから書籍を消し、書籍一覧に成功の文言と一緒に移す。
     *
     * @param  Book  $book  URL の番号で引いた書籍
     * @return RedirectResponse 書籍一覧への移動
     */
    public function destroy(Book $book): RedirectResponse
    {
        $this->authorize('delete', $book);

        // ジャンルの紐付け、レビュー、お気に入りは、外部キーの決まりで書籍と一緒に消えるので、ここでは書籍だけを消す。
        $book->delete();

        return redirect()->route('books.index')->with('success', '書籍を削除しました。');
    }
}
