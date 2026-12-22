<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Genre;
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

        return view('books.index', ['books' => $books]);
    }

    /**
     * 全部のジャンルを読んで、書籍登録の画面を返す。
     *
     * @return View 書籍登録の画面
     */
    public function create(): View
    {
        return view('books.create', ['genres' => Genre::all()]);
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

        return view('books.show', ['book' => $book]);
    }
}
