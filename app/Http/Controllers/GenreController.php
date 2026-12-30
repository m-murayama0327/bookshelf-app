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
     * ジャンルを紐付く書籍の数と一緒に番号の小さい順に読んで、ジャンル一覧の画面を返す。
     *
     * @return View ジャンル一覧の画面
     */
    public function index(): View
    {
        // 要件が並べ順を決めていない一覧でも開くたびに同じ並びになるように、ジャンルを番号の小さい順に並べる。
        $genres = Genre::withCount('books')->orderBy('id')->get();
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
     * 確かめた入力でジャンルを作り、ジャンル一覧の画面に移す。
     *
     * @param  StoreGenreRequest  $request  確かめたジャンルの登録の入力
     * @return RedirectResponse ジャンル一覧の画面に移す応答
     *
     * @throws ValidationException 同じ名前のジャンルが同時に登録され、データベースの一意の制約に止められたとき
     */
    public function store(StoreGenreRequest $request): RedirectResponse
    {
        try {
            Genre::create($request->validated());
        } catch (UniqueConstraintViolationException) {
            // 確かめの後に同じ名前が先に登録されたときも 500 のエラーの画面にしないため、確かめの `unique` と同じ文言で入力の画面に戻す。
            $errors = [
                'name' => $request->messages()['name.unique'],
            ];

            throw ValidationException::withMessages($errors);
        }

        return redirect()->route('genres.index')->with('success', 'ジャンルを登録しました。');
    }

    /**
     * ジャンルとそのジャンルに紐付く書籍を登録の新しい順に10件ずつ読んで、ジャンル詳細の画面を返す。
     *
     * @param  Genre  $genre  URL の番号で引いたジャンル
     * @return View ジャンル詳細の画面
     */
    public function show(Genre $genre): View
    {
        // 画面が書籍ごとにジャンルの名前を出すので、書籍ごとに読み直さないように書籍のジャンルを先にまとめて読む。
        $books = $genre->books()->with('genres')->latestFirst()->paginate(self::PER_PAGE);
        $viewData = [
            'genre' => $genre,
            'books' => $books,
        ];

        return view('genres.show', $viewData);
    }

    /**
     * ジャンルを渡して、ジャンル編集の画面を返す。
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
     * 確かめた入力でジャンルを更新し、ジャンル一覧の画面に移す。
     *
     * @param  UpdateGenreRequest  $request  確かめたジャンルの更新の入力
     * @param  Genre  $genre  URL の番号で引いたジャンル
     * @return RedirectResponse ジャンル一覧の画面に移す応答
     *
     * @throws ValidationException ほかのジャンルが同時に同じ名前になり、データベースの一意の制約に止められたとき
     */
    public function update(UpdateGenreRequest $request, Genre $genre): RedirectResponse
    {
        try {
            $genre->update($request->validated());
        } catch (UniqueConstraintViolationException) {
            // 確かめの後にほかのジャンルが同じ名前になったときも 500 のエラーの画面にしないため、確かめの `unique` と同じ文言で入力の画面に戻す。
            $errors = [
                'name' => $request->messages()['name.unique'],
            ];

            throw ValidationException::withMessages($errors);
        }

        return redirect()->route('genres.index')->with('success', 'ジャンルを更新しました。');
    }

    /**
     * 書籍が紐付いていないジャンルを消し、ジャンル一覧の画面に移す。
     *
     * @param  Genre  $genre  URL の番号で引いたジャンル
     * @return RedirectResponse ジャンル一覧の画面に移す応答
     *
     * @throws QueryException 書籍の紐付けではない理由でデータベースが削除を止めたとき
     */
    public function destroy(Genre $genre): RedirectResponse
    {
        if ($genre->hasBooks()) {
            return redirect()->route('genres.index')->with('error', self::BOOKS_LINKED_MESSAGE);
        }

        try {
            $genre->delete();
        } catch (QueryException $exception) {
            // MySQL は外部キーの制約が親の行を消させないときに 1451 の番号を返すので、ほかの番号の例外はそのまま投げる。
            if ($exception->errorInfo[1] !== 1451) {
                throw $exception;
            }

            // 確かめの後に書籍が紐付いたときも 500 のエラーの画面にしないため、紐付いているときと同じ文言でジャンル一覧に戻す。
            return redirect()->route('genres.index')->with('error', self::BOOKS_LINKED_MESSAGE);
        }

        return redirect()->route('genres.index')->with('success', 'ジャンルを削除しました。');
    }
}
