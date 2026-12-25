<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\IndexBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BookController extends Controller
{
    // 1ページの件数が送られなかったときに、要件の書籍一覧（トップ）の「10件/ページ」とそろえるため、10件にする。
    private const PER_PAGE = 10;

    /**
     * 検索条件に合う書籍を、1ページ分の一覧の JSON で返す。
     *
     * @param  IndexBookRequest  $request  確かめた公開 API の書籍一覧の検索条件
     * @return AnonymousResourceCollection 1ページ分の書籍とページの情報を持つ JSON
     */
    public function index(IndexBookRequest $request): AnonymousResourceCollection
    {
        $keyword = $request->validated('keyword');
        $genreId = $request->validated('genre');
        $perPage = $request->validated('per_page', self::PER_PAGE);
        $books = Book::with('genres')
            ->withRatingSummary()
            // `when()` に値をそのまま渡すと、PHP が偽と見なす文字の `0` のキーワードで検索しなくなるため、`null` でないかを渡す。
            ->when($keyword !== null, fn (Builder $query) => $query->search($keyword))
            ->when($genreId !== null, fn (Builder $query) => $query->inGenre($genreId))
            ->latestFirst()
            ->paginate($perPage);

        return BookResource::collection($books);
    }
}
