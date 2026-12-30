<?php

namespace Tests\Feature\App\Http\Controllers;

use App\Models\Book;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class RankingControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * レビューのある書籍がランキングに出す件数ちょうどあるときに、ランキングを開くと、`index()` が全部の書籍を渡すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_passes_all_books_when_ten_exist(): void
    {
        $books = $this->prepareReviewedBooks([5, 4, 3, 2, 1, 5, 4, 3, 2, 1]);

        $response = $this->get('/ranking');

        $response->assertOk();
        $response->assertViewIs('ranking.index');
        $shownBookIds = $response->viewData('rankedBooks')
            ->pluck('id')
            ->all();
        $bookIds = $books->pluck('id')
            ->all();
        $this->assertEqualsCanonicalizing($bookIds, $shownBookIds);
    }

    /**
     * レビューのある書籍がランキングに出す件数より1件多いときに、ランキングを開くと、`index()` が平均評価のいちばん低い書籍を外して渡すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_passes_ten_books_when_eleven_exist(): void
    {
        // 平均評価のいちばん低い書籍を最後に作ると、番号の順に10件を読んでも外れて気づけないため、11冊の途中に作る。
        $books = $this->prepareReviewedBooks([5, 5, 5, 5, 5, 1, 5, 5, 5, 5, 5]);

        $response = $this->get('/ranking');

        $lowestRatedBook = $books[5];
        $response->assertOk();
        $response->assertViewIs('ranking.index');
        $shownBookIds = $response->viewData('rankedBooks')
            ->pluck('id');
        $this->assertCount(10, $shownBookIds);
        $this->assertNotContains($lowestRatedBook->id, $shownBookIds);
    }

    /**
     * 渡した評価ごとに、その評価のレビューが1件ある書籍を作り、作った順に返す。
     *
     * @param  array<int, int>  $ratings  書籍ごとのレビューの評価
     * @return Collection<int, Book> 作った書籍
     */
    private function prepareReviewedBooks(array $ratings): Collection
    {
        $createReviewedBook = function (int $rating) {
            $book = Book::factory()
                ->create();
            $reviewValues = [
                'book_id' => $book->id,
                'rating' => $rating,
            ];
            Review::factory()
                ->create($reviewValues);

            return $book;
        };

        return collect($ratings)
            ->map($createReviewedBook);
    }
}
