<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\View\View;

class RankingController extends Controller
{
    // 要件の画面設計のランキングの「レビュー平均評価TOP10を表示」のとおりにするため、画面に出す書籍を10件にする。
    private const LIMIT = 10;

    /**
     * レビューの平均評価の高い順に並べた書籍を10件読んで、ランキングの画面を返す。
     *
     * @return View ランキングの画面
     */
    public function index(): View
    {
        $rankedBooks = Book::ranked()
            ->take(self::LIMIT)
            ->get();

        $viewData = [
            'rankedBooks' => $rankedBooks,
        ];

        return view('ranking.index', $viewData);
    }
}
