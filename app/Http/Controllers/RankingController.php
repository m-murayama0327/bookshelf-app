<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\View\View;

class RankingController extends Controller
{
    // 要件の画面設計に「レビュー平均評価TOP10を表示」とあるため、画面に出す書籍を10件にする。
    private const LIMIT = 10;

    /**
     * 平均評価の高い上位の書籍を読んで、ランキングの画面を返す。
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
