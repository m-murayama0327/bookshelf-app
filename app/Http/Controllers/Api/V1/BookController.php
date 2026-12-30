<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\IndexBookRequest;
use App\Http\Requests\Api\StoreBookRequest;
use App\Http\Requests\Api\UpdateBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Models\User;
use App\Services\BookService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class BookController extends Controller
{
    // 1ページの件数が送られなかったときに、要件の書籍一覧（トップ）の「10件/ページ」とそろえるため、10件にする。
    private const PER_PAGE = 10;

    /**
     * 検索条件に合う書籍を1ページ分読んで、一覧の JSON を返す。
     *
     * @param  IndexBookRequest  $request  入力チェックを通った公開 API の書籍一覧の検索条件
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

    /**
     * 送られた番号の会員を登録者にして書籍を作り、作った書籍の JSON を返す。
     *
     * @param  StoreBookRequest  $request  入力チェックを通った公開 API の書籍登録の入力
     * @param  BookService  $bookService  書籍を作ってジャンルを紐付けるサービス
     * @return JsonResponse 作った書籍の JSON（ステータスコードは 201）
     *
     * @throws ValidationException 入力チェックの後、保存する前に、同じ ISBN の書籍が登録されたか選んだジャンルが消されたとき
     * @throws ModelNotFoundException 入力チェックの後、保存する前に、登録者にする会員が消されたとき
     * @throws QueryException 一意の制約でも外部キーの制約でもない理由でデータベースが保存を止めたとき
     */
    public function store(StoreBookRequest $request, BookService $bookService): JsonResponse
    {
        $owner = User::findOrFail($request->validated('user_id'));

        try {
            $book = $bookService->create($owner, $request->validated());
        } catch (UniqueConstraintViolationException) {
            // 入力チェックの後、保存する前に同じ ISBN が登録されても 500 のエラーにしないため、入力チェックの `unique` と同じ文言で 422 を返す。
            $errors = [
                'isbn' => $request->messages()['isbn.unique'],
            ];

            throw ValidationException::withMessages($errors);
        } catch (QueryException $exception) {
            // 1452 は、存在しない会員やジャンルの番号を保存しようとしたときの MySQL のエラー番号なので、ほかの番号のエラーはここで扱わずにそのまま投げる。
            if ($exception->errorInfo[1] !== 1452) {
                throw $exception;
            }

            // 入力チェックの後、保存する前に選んだジャンルが消されても 500 のエラーにしないため、入力チェックの `exists` と同じ文言で 422 を返す。
            $errors = [
                'genres' => $request->messages()['genres.*.exists'],
            ];

            throw ValidationException::withMessages($errors);
        }

        // 作った書籍のままだとレビューの件数が書籍詳細の `0` と違う `null` になるため、書籍詳細と同じ `withRatingSummary()` で読み直す。
        $book = Book::with('genres')
            ->withRatingSummary()
            ->findOrFail($book->id);

        // 読み直した書籍は作ったばかりの印を持たず、Laravel が 200 にするため、作ったことを示す 201 を指定する。
        return (new BookResource($book))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * 書籍詳細の JSON を返す。
     *
     * @param  Book  $book  URL の番号で引いた書籍
     * @return BookResource 書籍の JSON
     */
    public function show(Book $book): BookResource
    {
        // ルートの番号で引いた書籍には平均評価と件数が付かないため、書籍一覧と同じ `withRatingSummary()` で読み直す。
        $book = Book::with(['genres', 'reviews.user'])
            ->withRatingSummary()
            ->findOrFail($book->id);

        return new BookResource($book);
    }

    /**
     * 書籍を更新し、更新した書籍の JSON を返す。
     *
     * @param  UpdateBookRequest  $request  入力チェックを通った公開 API の書籍更新の入力
     * @param  Book  $book  URL の番号で引いた書籍
     * @param  BookService  $bookService  書籍を更新してジャンルの紐付けを置き換えるサービス
     * @return BookResource 更新した書籍の JSON
     *
     * @throws ValidationException 入力チェックの後、保存する前に、同じ ISBN の書籍が登録されたか選んだジャンルが消されたとき
     * @throws ModelNotFoundException 入力チェックの後、保存する前に、更新する書籍が消されたとき
     * @throws QueryException 一意の制約でも外部キーの制約でもない理由でデータベースが保存を止めたとき
     */
    public function update(UpdateBookRequest $request, Book $book, BookService $bookService): BookResource
    {
        try {
            // 送られた `user_id` は `Book` の `$fillable` にないので書かれず、登録者は変わらない。
            $bookService->update($book, $request->validated());
        } catch (UniqueConstraintViolationException) {
            // 入力チェックの後、保存する前に同じ ISBN が登録されても 500 のエラーにしないため、入力チェックの `unique` と同じ文言で 422 を返す。
            $errors = [
                'isbn' => $request->messages()['isbn.unique'],
            ];

            throw ValidationException::withMessages($errors);
        } catch (QueryException $exception) {
            // 1452 は、存在しない会員やジャンルの番号を保存しようとしたときの MySQL のエラー番号なので、ほかの番号のエラーはここで扱わずにそのまま投げる。
            if ($exception->errorInfo[1] !== 1452) {
                throw $exception;
            }

            // 入力チェックの後、保存する前に選んだジャンルが消されても 500 のエラーにしないため、入力チェックの `exists` と同じ文言で 422 を返す。
            $errors = [
                'genres' => $request->messages()['genres.*.exists'],
            ];

            throw ValidationException::withMessages($errors);
        }

        // ルートの番号で引いた書籍のままだとレビューの平均評価と件数が `null` になるため、書籍詳細と同じ `withRatingSummary()` で読み直す。
        $book = Book::with('genres')
            ->withRatingSummary()
            ->findOrFail($book->id);

        return new BookResource($book);
    }

    /**
     * 書籍を消し、中身のない応答を返す。
     *
     * @param  Book  $book  URL の番号で引いた書籍
     * @return Response 中身のない応答（ステータスコードは 204）
     */
    public function destroy(Book $book): Response
    {
        // ジャンルの紐付け、レビュー、お気に入りは、外部キーの決まりで書籍と一緒に消えるので、ここでは書籍だけを消す。
        $book->delete();

        return response()->noContent();
    }
}
