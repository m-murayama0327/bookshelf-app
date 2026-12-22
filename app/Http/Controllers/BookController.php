<?php

namespace App\Http\Controllers;

use App\Models\Book;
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
}
