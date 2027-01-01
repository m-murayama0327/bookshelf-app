<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexBookRequest;
use App\Http\Requests\ShowBookIsbnRequest;
use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use App\Models\Genre;
use App\Services\BookService;
use App\Services\GoogleBooksService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookController extends Controller
{
    // 要件の書籍一覧の「10件/ページ」のとおりにするため、1ページに出す書籍を10件にする。
    private const PER_PAGE = 10;

    // 要件が登録日の新しい順を初めの並び順と決めているため、並び順が選ばれていないときは新しい順にする。
    private const DEFAULT_SORT = 'newest';

    /**
     * 検索条件に合う書籍を選ばれた順に並べて1ページ分を読み、全部のジャンルも読んで、書籍一覧の画面を返す。
     *
     * @param  IndexBookRequest  $request  入力チェックを通った書籍一覧の検索条件
     * @return View 書籍一覧の画面
     */
    public function index(IndexBookRequest $request): View
    {
        $keyword = $request->validated('keyword');
        $genreId = $request->validated('genre');
        $sort = $request->validated('sort') ?? self::DEFAULT_SORT;
        $books = Book::with('genres')
            ->withAvg('reviews', 'rating')
            // `when()` に値をそのまま渡すと、PHP が偽と見なす文字の `0` のキーワードで検索しなくなるため、`null` でないかを渡す。
            ->when($keyword !== null, fn (Builder $query) => $query->search($keyword))
            ->when($genreId !== null, fn (Builder $query) => $query->inGenre($genreId))
            ->sortBy($sort)
            ->paginate(self::PER_PAGE)
            ->withQueryString();
        // データベースは並べ方を指定しない行の順を決めないため、開くたびに同じ並びになるようにジャンルを番号の小さい順に並べる。
        $genres = Genre::orderBy('id')
            ->get();
        $viewData = [
            'books' => $books,
            'genres' => $genres,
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
     * ログイン中の会員を登録者にして書籍を作り、作った書籍の詳細の画面に移す。
     *
     * @param  StoreBookRequest  $request  入力チェックを通った書籍登録の入力
     * @param  BookService  $bookService  書籍を作るサービス
     * @return RedirectResponse 作った書籍の詳細の画面に移す応答
     *
     * @throws ValidationException 入力チェックの後、保存する前に、同じ ISBN の書籍が登録されたか選んだジャンルが消されたとき
     * @throws QueryException 一意の制約でも外部キーの制約でもない理由でデータベースが保存を止めたとき
     */
    public function store(StoreBookRequest $request, BookService $bookService): RedirectResponse
    {
        try {
            $book = $bookService->create($request->user(), $request->validated());
        } catch (UniqueConstraintViolationException) {
            // 入力チェックの後、保存する前に同じ ISBN が登録されても 500 のエラーの画面にしないため、入力チェックの `unique` と同じ文言で入力の画面に戻す。
            $errors = [
                'isbn' => $request->messages()['isbn.unique'],
            ];

            throw ValidationException::withMessages($errors);
        } catch (QueryException $exception) {
            // 1452 は、存在しない会員やジャンルの番号を保存しようとしたときの MySQL のエラー番号なので、ほかの番号のエラーはここで扱わずにそのまま投げる。
            if ($exception->errorInfo[1] !== 1452) {
                throw $exception;
            }

            // 入力チェックの後、保存する前に選んだジャンルが消されても 500 のエラーの画面にしないため、入力チェックの `exists` と同じ文言で入力の画面に戻す。
            $errors = [
                'genres' => $request->messages()['genres.*.exists'],
            ];

            throw ValidationException::withMessages($errors);
        }

        return redirect()->route('books.show', $book)
            ->with('success', '書籍を登録しました。');
    }

    /**
     * 書籍詳細の画面を返す。
     *
     * @param  Book  $book  URL の番号で引いた書籍
     * @return View 書籍詳細の画面
     */
    public function show(Book $book): View
    {
        // 画面がレビューごとに投稿者の名前といいねの数を出すので、レビューごとに読み直さないように、投稿者といいねを先にまとめて読む。
        $book->load(['genres', 'reviews.user', 'reviews.likedByUsers']);
        $viewData = [
            'book' => $book,
        ];

        return view('books.show', $viewData);
    }

    /**
     * ISBN で Google Books の書籍を探し、書籍の情報か誤りの文言を JSON で返す。
     *
     * @param  ShowBookIsbnRequest  $request  入力チェックを通った ISBN
     * @param  GoogleBooksService  $googleBooksService  Google Books で書籍を探すサービス
     * @return JsonResponse 書籍の情報の JSON（見つからないか取得できなければ `error` に文言を入れた JSON）
     */
    public function isbn(ShowBookIsbnRequest $request, GoogleBooksService $googleBooksService): JsonResponse
    {
        try {
            $bookInfo = $googleBooksService->findByIsbn($request->validated('isbn'));
        } catch (ConnectionException|RequestException) {
            $body = [
                'error' => '書籍情報を取得できなかったため、時間をおいてもう一度お試しください。',
            ];

            return response()->json($body, 502);
        }

        if ($bookInfo === null) {
            $body = [
                'error' => 'このISBNの書籍が見つからないため、番号を確かめてください。',
            ];

            return response()->json($body, 404);
        }

        return response()->json($bookInfo);
    }

    /**
     * 登録者が開いたときだけ、書籍編集の画面を返す。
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
     * 登録者の更新だけを受け付けて書籍を更新し、更新した書籍の詳細の画面に移す。
     *
     * @param  UpdateBookRequest  $request  入力チェックを通った書籍更新の入力
     * @param  Book  $book  URL の番号で引いた書籍
     * @param  BookService  $bookService  書籍を更新するサービス
     * @return RedirectResponse 更新した書籍の詳細の画面に移す応答
     *
     * @throws ValidationException 入力チェックの後、保存する前に、同じ ISBN の書籍が登録されたか選んだジャンルが消されたとき
     * @throws ModelNotFoundException 入力チェックの後、保存する前に、更新する書籍が消されたとき
     * @throws QueryException 一意の制約でも外部キーの制約でもない理由でデータベースが保存を止めたとき
     */
    public function update(UpdateBookRequest $request, Book $book, BookService $bookService): RedirectResponse
    {
        $this->authorize('update', $book);

        try {
            $bookService->update($book, $request->validated());
        } catch (UniqueConstraintViolationException) {
            // 入力チェックの後、保存する前に同じ ISBN が登録されても 500 のエラーの画面にしないため、入力チェックの `unique` と同じ文言で入力の画面に戻す。
            $errors = [
                'isbn' => $request->messages()['isbn.unique'],
            ];

            throw ValidationException::withMessages($errors);
        } catch (QueryException $exception) {
            // 1452 は、存在しない会員やジャンルの番号を保存しようとしたときの MySQL のエラー番号なので、ほかの番号のエラーはここで扱わずにそのまま投げる。
            if ($exception->errorInfo[1] !== 1452) {
                throw $exception;
            }

            // 入力チェックの後、保存する前に選んだジャンルが消されても 500 のエラーの画面にしないため、入力チェックの `exists` と同じ文言で入力の画面に戻す。
            $errors = [
                'genres' => $request->messages()['genres.*.exists'],
            ];

            throw ValidationException::withMessages($errors);
        }

        return redirect()->route('books.show', $book)
            ->with('success', '書籍を更新しました。');
    }

    /**
     * 登録者の削除だけを受け付けて書籍を消し、書籍一覧の画面に移す。
     *
     * @param  Book  $book  URL の番号で引いた書籍
     * @return RedirectResponse 書籍一覧の画面に移す応答
     */
    public function destroy(Book $book): RedirectResponse
    {
        $this->authorize('delete', $book);

        // ジャンルの紐付け、レビュー、お気に入りは、外部キーの決まりで書籍と一緒に消えるので、ここでは書籍だけを消す。
        $book->delete();

        return redirect()->route('books.index')
            ->with('success', '書籍を削除しました。');
    }
}
