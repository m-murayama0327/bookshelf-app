<?php

namespace App\Http\Controllers;

use App\Models\Genre;
use Illuminate\View\View;

class GenreController extends Controller
{
    // 要件のジャンル詳細の「10件/ページ」のとおりにするため、1ページに出す書籍を10件にする。
    private const PER_PAGE = 10;

    /**
     * ジャンルを紐付く書籍の数と一緒に番号の小さい順に読んで、ジャンル一覧の画面を返す。
     *
     * @return View ジャンル一覧の画面
     */
    public function index(): View
    {
        // 要件が並べ順を決めていない一覧でも開くたびに同じ並びになるように、ジャンルを番号の小さい順に並べる。
        $genres = Genre::withCount('books')->orderBy('id')->get();

        return view('genres.index', ['genres' => $genres]);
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
     * ジャンルとそのジャンルに紐付く書籍を登録の新しい順に10件ずつ読んで、ジャンル詳細の画面を返す。
     *
     * @param  Genre  $genre  URL の番号で引いたジャンル
     * @return View ジャンル詳細の画面
     */
    public function show(Genre $genre): View
    {
        // 画面が書籍ごとにジャンルの名前を出すので、書籍ごとに読み直さないように書籍のジャンルを先にまとめて読む。
        $books = $genre->books()->with('genres')->latestFirst()->paginate(self::PER_PAGE);

        return view('genres.show', ['genre' => $genre, 'books' => $books]);
    }
}
