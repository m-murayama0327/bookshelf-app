<?php

namespace App\Http\Controllers;

use App\Models\Genre;
use Illuminate\View\View;

class GenreController extends Controller
{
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
}
