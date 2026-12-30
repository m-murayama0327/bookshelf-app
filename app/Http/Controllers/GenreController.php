<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGenreRequest;
use App\Http\Requests\UpdateGenreRequest;
use App\Models\Genre;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GenreController extends Controller
{
    // 要件のジャンル詳細の「10件/ページ」のとおりにするため、1ページに出す書籍を10件にする。
    private const PER_PAGE = 10;

    // 書籍が紐付いていると分かったときと消そうとして紐付けに止められたときに同じ文言を出すため、文言を1か所に置く。
    private const BOOKS_LINKED_MESSAGE = '書籍が紐付いているジャンルは削除できません。';

    /**
     * 全部のジャンルを読んで、ジャンル一覧の画面を返す。
     *
     * @return View ジャンル一覧の画面
     */
    public function index(): View
    {
        // データベースは並べ方を指定しない行の順を決めないため、開くたびに同じ並びになるようにジャンルを番号の小さい順に並べる。
        $genres = Genre::withCount('books')
            ->orderBy('id')
            ->get();
        $viewData = [
            'genres' => $genres,
        ];

        return view('genres.index', $viewData);
    }

    /**
     * ジャンル登録の画面を返す。
     *
     * @return View ジャンル登録の画面
     */
    public function create(): View
    {
        return view('genres.create');
    }

    /**
     * ジャンルを作り、ジャンル一覧の画面に移す。
     *
     * @param  StoreGenreRequest  $request  入力チェックを通ったジャンル登録の入力
     * @return RedirectResponse ジャンル一覧の画面に移す応答
     *
     * @throws ValidationException 入力チェックの後、保存する前に同じ名前のジャンルが登録されたとき
     */
    public function store(StoreGenreRequest $request): RedirectResponse
    {
        try {
            Genre::create($request->validated());
        } catch (UniqueConstraintViolationException) {
            // 入力チェックの後、保存する前に同じ名前が登録されても 500 のエラーの画面にしないため、入力チェックの `unique` と同じ文言で入力の画面に戻す。
            $errors = [
                'name' => $request->messages()['name.unique'],
            ];

            throw ValidationException::withMessages($errors);
        }

        return redirect()->route('genres.index')
            ->with('success', 'ジャンルを登録しました。');
    }

    /**
     * ジャンルとそのジャンルに紐付く書籍を1ページ分読んで、ジャンル詳細の画面を返す。
     *
     * @param  Genre  $genre  URL の番号で引いたジャンル
     * @return View ジャンル詳細の画面
     */
    public function show(Genre $genre): View
    {
        // 画面が書籍ごとにジャンルの名前を出すので、書籍ごとに読み直さないように書籍のジャンルを先にまとめて読む。
        $books = $genre->books()
            ->with('genres')
            ->latestFirst()
            ->paginate(self::PER_PAGE);
        $viewData = [
            'genre' => $genre,
            'books' => $books,
        ];

        return view('genres.show', $viewData);
    }

    /**
     * ジャンル編集の画面を返す。
     *
     * @param  Genre  $genre  URL の番号で引いたジャンル
     * @return View ジャンル編集の画面
     */
    public function edit(Genre $genre): View
    {
        $viewData = [
            'genre' => $genre,
        ];

        return view('genres.edit', $viewData);
    }

    /**
     * ジャンルを更新し、ジャンル一覧の画面に移す。
     *
     * @param  UpdateGenreRequest  $request  入力チェックを通ったジャンル更新の入力
     * @param  Genre  $genre  URL の番号で引いたジャンル
     * @return RedirectResponse ジャンル一覧の画面に移す応答
     *
     * @throws ValidationException 入力チェックの後、保存する前にほかのジャンルが同じ名前になったとき
     */
    public function update(UpdateGenreRequest $request, Genre $genre): RedirectResponse
    {
        try {
            $genre->update($request->validated());
        } catch (UniqueConstraintViolationException) {
            // 入力チェックの後、保存する前にほかのジャンルが同じ名前になっても 500 のエラーの画面にしないため、入力チェックの `unique` と同じ文言で入力の画面に戻す。
            $errors = [
                'name' => $request->messages()['name.unique'],
            ];

            throw ValidationException::withMessages($errors);
        }

        return redirect()->route('genres.index')
            ->with('success', 'ジャンルを更新しました。');
    }

    /**
     * 書籍が紐付いていないジャンルを消し、ジャンル一覧の画面に移す。
     *
     * @param  Genre  $genre  URL の番号で引いたジャンル
     * @return RedirectResponse ジャンル一覧の画面に移す応答
     *
     * @throws QueryException 書籍が紐付いていること以外の理由でデータベースが削除を止めたとき
     */
    public function destroy(Genre $genre): RedirectResponse
    {
        if ($genre->hasBooks()) {
            return redirect()->route('genres.index')
                ->with('error', self::BOOKS_LINKED_MESSAGE);
        }

        try {
            $genre->delete();
        } catch (QueryException $exception) {
            // 1451 は、書籍が紐付いているジャンルなど、ほかの行が使っている行を消そうとしたときの MySQL のエラー番号なので、ほかの番号のエラーはここで扱わずにそのまま投げる。
            if ($exception->errorInfo[1] !== 1451) {
                throw $exception;
            }

            // 書籍が紐付いていないと確かめた後、消す前に書籍が紐付いても 500 のエラーの画面にしないため、紐付いているときと同じ文言でジャンル一覧に戻す。
            return redirect()->route('genres.index')
                ->with('error', self::BOOKS_LINKED_MESSAGE);
        }

        return redirect()->route('genres.index')
            ->with('success', 'ジャンルを削除しました。');
    }
}
