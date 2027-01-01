<?php

namespace Tests\Feature\App\Http\Controllers\Api\V1;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use App\Services\BookService;
use Exception;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PDOException;
use Tests\TestCase;

class BookControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 書籍が1ページの件数ちょうどあるときに、公開 API の書籍一覧に送ると、`index()` が全部の書籍に平均評価と件数を付けて返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_returns_all_books_when_ten_exist(): void
    {
        // 10冊が全部1ページ目に出ることを確かめるため、1ページの件数と同じ10冊を作る。
        $books = Book::factory()
            ->count(10)
            ->create();
        [$ratedBook, $otherRatedBook] = $books;
        $lowerReviewValues = [
            'book_id' => $ratedBook->id,
            'rating' => 3,
        ];
        $higherReviewValues = [
            'book_id' => $ratedBook->id,
            'rating' => 4,
        ];
        // 平均評価と件数にほかの書籍のレビューが混ざらないことを確かめるため、ほかの書籍にもレビューを書く。
        $otherBookReviewValues = [
            'book_id' => $otherRatedBook->id,
            'rating' => 5,
        ];
        Review::factory()
            ->count(3)
            ->sequence($lowerReviewValues, $higherReviewValues, $otherBookReviewValues)
            ->create();

        $response = $this->getJson('/api/v1/books');

        $response->assertOk();
        $expectedBookIds = $books->pluck('id')
            ->all();
        $this->assertEqualsCanonicalizing($expectedBookIds, $this->responseBookIds($response));
        $ratedBookItem = collect($response->json('data'))->firstWhere('id', $ratedBook->id);
        $this->assertSame(3.5, $ratedBookItem['reviews_avg_rating'] ?? null);
        $this->assertSame(2, $ratedBookItem['reviews_count'] ?? null);
    }

    /**
     * 書籍が1ページの件数より1冊多いときに、公開 API の書籍一覧に送ると、`index()` がいちばん古い書籍を外して1ページの件数だけを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_returns_ten_books_when_eleven_exist(): void
    {
        // いちばん古い書籍を最後に作ると、新しい順に並べ忘れても1ページ目から外れて気づけないため、11冊の途中に作る。
        $createdAt = fn (Sequence $sequence) => [
            'created_at' => $sequence->index === 5 ? '2026-12-01 10:00:00' : '2026-12-02 10:00:00',
        ];
        // 1ページに10冊までしか出ないことを確かめるため、1冊多い11冊を作る。
        $books = Book::factory()
            ->count(11)
            ->sequence($createdAt)
            ->create();

        $response = $this->getJson('/api/v1/books');

        $response->assertOk();
        $responseBookIds = $this->responseBookIds($response);
        $this->assertCount(10, $responseBookIds);
        $oldestBook = $books[5];
        $this->assertNotContains($oldestBook->id, $responseBookIds);
    }

    /**
     * タイトルにキーワードを含む書籍があるときに、そのキーワードを送ると、`index()` がその書籍だけを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_filters_by_keyword_in_title(): void
    {
        $matchingBookValues = [
            'title' => '吾輩は猫である',
        ];
        $matchingBook = Book::factory()
            ->create($matchingBookValues);
        // キーワードを含まない書籍は返らないことを確かめるため、キーワードを含まない書籍も9冊作る。
        Book::factory()
            ->count(9)
            ->create();
        $query = [
            'keyword' => '猫',
        ];

        $response = $this->getJson('/api/v1/books?'.http_build_query($query));

        $response->assertOk();
        $this->assertSame([$matchingBook->id], $this->responseBookIds($response));
    }

    /**
     * 著者にキーワードを含む書籍があるときに、そのキーワードを送ると、`index()` がその書籍だけを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_filters_by_keyword_in_author(): void
    {
        $matchingBookValues = [
            'author' => '夏目漱石',
        ];
        $matchingBook = Book::factory()
            ->create($matchingBookValues);
        // キーワードを含まない書籍は返らないことを確かめるため、キーワードを含まない書籍も9冊作る。
        Book::factory()
            ->count(9)
            ->create();
        $query = [
            'keyword' => '漱石',
        ];

        $response = $this->getJson('/api/v1/books?'.http_build_query($query));

        $response->assertOk();
        $this->assertSame([$matchingBook->id], $this->responseBookIds($response));
    }

    /**
     * PHP が偽と見なす文字のキーワードを送っても、`index()` がそのキーワードを含む書籍だけを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_filters_by_falsy_keyword(): void
    {
        $matchingBookValues = [
            'title' => '0から始める家計簿',
        ];
        $matchingBook = Book::factory()
            ->create($matchingBookValues);
        // キーワードが `0` のときも `0` を含む書籍だけが返ることを確かめるため、`0` を含まない書籍も作る。
        $otherBookValues = [
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
        ];
        Book::factory()
            ->create($otherBookValues);
        $query = [
            'keyword' => '0',
        ];

        $response = $this->getJson('/api/v1/books?'.http_build_query($query));

        $response->assertOk();
        $this->assertSame([$matchingBook->id], $this->responseBookIds($response));
    }

    /**
     * 2つのジャンルの書籍があるときに、ジャンルの番号を送ると、`index()` がそのジャンルの書籍だけを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_filters_by_genre(): void
    {
        [$novelGenre, $technicalGenre] = $this->prepareNovelAndTechnicalGenres();
        $novelBook = Book::factory()
            ->hasAttached($novelGenre)
            ->create();
        Book::factory()
            ->count(9)
            ->hasAttached($technicalGenre)
            ->create();
        $query = [
            'genre' => $novelGenre->id,
        ];

        $response = $this->getJson('/api/v1/books?'.http_build_query($query));

        $response->assertOk();
        $this->assertSame([$novelBook->id], $this->responseBookIds($response));
    }

    /**
     * 書籍の数より少ない1ページの件数を送ると、`index()` がその件数だけの書籍を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_uses_sent_per_page(): void
    {
        Book::factory()
            ->count(10)
            ->create();
        $query = [
            'per_page' => 5,
        ];

        $response = $this->getJson('/api/v1/books?'.http_build_query($query));

        $response->assertOk();
        $this->assertCount(5, $this->responseBookIds($response));
    }

    /**
     * 数字でないジャンルの番号を送ると、`index()` が入力の誤りを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_rejects_invalid_genre(): void
    {
        Book::factory()
            ->count(10)
            ->create();
        $query = [
            'genre' => 'abc',
        ];

        $response = $this->getJson('/api/v1/books?'.http_build_query($query));

        $response->assertStatus(422);
    }

    /**
     * タイトルにキーワードを含む書籍が2つのジャンルにあるときに、キーワードとジャンルの番号を送ると、`index()` が両方に合う書籍だけを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_filters_by_keyword_and_genre(): void
    {
        [$novelGenre, $technicalGenre] = $this->prepareNovelAndTechnicalGenres();
        $catBookValues = [
            'title' => '吾輩は猫である',
        ];
        $matchingBook = Book::factory()
            ->hasAttached($novelGenre)
            ->create($catBookValues);
        // キーワードを含んでいても、選んだジャンルでない書籍は返らないことを確かめるため、タイトルに「猫」を含む技術書も作る。
        Book::factory()
            ->hasAttached($technicalGenre)
            ->create($catBookValues);
        Book::factory()
            ->count(8)
            ->create();
        $query = [
            'keyword' => '猫',
            'genre' => $novelGenre->id,
        ];

        $response = $this->getJson('/api/v1/books?'.http_build_query($query));

        $response->assertOk();
        $this->assertSame([$matchingBook->id], $this->responseBookIds($response));
    }

    /**
     * 会員がトークンを付けて、正しい値を公開 API の書籍登録に送ると、`store()` がその会員を登録者にして書籍を作り、作った書籍を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_creates_book_for_token_user(): void
    {
        $owner = User::factory()
            ->create();
        $token = $owner->createToken('api');
        $values = $this->prepareStoreValues();

        $response = $this->withToken($token->plainTextToken)
            ->postJson('/api/v1/books', $values);

        $response->assertCreated();
        $this->assertSame($values['title'], $response->json('data.title'));
        $this->assertSame(0, $response->json('data.reviews_count'));
        $book = Book::sole();
        $this->assertSame($owner->id, $book->user_id);
    }

    /**
     * 会員がトークンを付けて、正しい値を公開 API の書籍登録に送り、入力チェックの後、保存する前に同じ ISBN の書籍が登録されると、`store()` が ISBN の入力の誤りを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_returns_isbn_error_on_unique_violation_with_token(): void
    {
        $member = User::factory()
            ->create();
        $token = $member->createToken('api');
        $values = $this->prepareStoreValues();
        // 同時に送られた2回目の登録をテストで起こせないので、データベースに拒まれたときと同じ例外を `BookService` に投げさせる。
        $this->mock(BookService::class)
            ->shouldReceive('create')
            ->andThrow(new UniqueConstraintViolationException('mysql', 'insert into books', [], new Exception('Duplicate entry')));

        $response = $this->withToken($token->plainTextToken)
            ->postJson('/api/v1/books', $values);

        $response->assertUnprocessable();
        $this->assertSame(['このISBNはすでに登録されているため、別のISBNを入力してください。'], $response->json('errors.isbn'));
    }

    /**
     * 会員がトークンを付けて、正しい値を公開 API の書籍登録に送り、入力チェックの後、保存する前に、選んだジャンルが消されると、`store()` がジャンルの入力の誤りを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_returns_genres_error_on_foreign_key_violation_with_token(): void
    {
        $member = User::factory()
            ->create();
        $token = $member->createToken('api');
        $values = $this->prepareStoreValues();
        // 同時に送られたジャンルの削除をテストで起こせないので、外部キーの制約に止められたときと同じ番号の例外を `BookService` に投げさせる。
        $exception = $this->prepareQueryException(1452, 'Cannot add or update a child row: a foreign key constraint fails');
        $this->mock(BookService::class)
            ->shouldReceive('create')
            ->andThrow($exception);

        $response = $this->withToken($token->plainTextToken)
            ->postJson('/api/v1/books', $values);

        $response->assertUnprocessable();
        $this->assertSame(['選択したジャンルが見つからないため、選び直してください。'], $response->json('errors.genres'));
    }

    /**
     * ジャンルの削除でも ISBN の重なりでもない理由でデータベースに止められたときに、会員がトークンを付けて、公開 API の書籍登録に送ると、`store()` が入力の誤りにせずにサーバーのエラーを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_rethrows_other_query_exception_with_token(): void
    {
        $member = User::factory()
            ->create();
        $token = $member->createToken('api');
        $values = $this->prepareStoreValues();
        // ジャンルが見つからないと伝えるのはジャンルが消されたときだけなので、それ以外のエラー（1213）では 500 になることを確かめる。
        $exception = $this->prepareQueryException(1213, 'Deadlock found when trying to get lock');
        $this->mock(BookService::class)
            ->shouldReceive('create')
            ->andThrow($exception);

        $response = $this->withToken($token->plainTextToken)
            ->postJson('/api/v1/books', $values);

        $response->assertInternalServerError();
    }

    /**
     * 会員がトークンを付けて、タイトルを空にした値を公開 API の書籍登録に送ると、`store()` が入力の誤りを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_rejects_invalid_values_with_token(): void
    {
        $member = User::factory()
            ->create();
        $token = $member->createToken('api');
        $overrides = [
            'title' => '',
        ];
        $values = $this->prepareStoreValues($overrides);

        $response = $this->withToken($token->plainTextToken)
            ->postJson('/api/v1/books', $values);

        $response->assertUnprocessable();
    }

    /**
     * ジャンルとレビューのある書籍の番号を公開 API の書籍詳細に送ると、`show()` がその書籍をジャンル、投稿者名の付いたレビュー、平均評価、件数と一緒に返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_show_returns_book_with_genres_and_reviews(): void
    {
        $genre = Genre::factory()
            ->create();
        $book = Book::factory()
            ->hasAttached($genre)
            ->create();
        $lowerReviewerValues = [
            'name' => '山田太郎',
        ];
        $higherReviewerValues = [
            'name' => '佐藤花子',
        ];
        [$lowerReviewer, $higherReviewer] = User::factory()
            ->count(2)
            ->sequence($lowerReviewerValues, $higherReviewerValues)
            ->create();
        $lowerReviewValues = [
            'user_id' => $lowerReviewer->id,
            'book_id' => $book->id,
            'rating' => 3,
        ];
        $higherReviewValues = [
            'user_id' => $higherReviewer->id,
            'book_id' => $book->id,
            'rating' => 4,
        ];
        // レビューの投稿者を先にまとめて読んでいることを確かめるため、レビューを2件書く。
        // 1件だけだと、投稿者を読み忘れても `AppServiceProvider` の設定のエラーにならず、気づけない。
        $reviews = Review::factory()
            ->count(2)
            ->sequence($lowerReviewValues, $higherReviewValues)
            ->create();

        $response = $this->getJson("/api/v1/books/{$book->id}");

        $response->assertOk();
        $this->assertSame($book->id, $response->json('data.id'));
        $responseGenreIds = collect($response->json('data.genres'))->pluck('id')
            ->all();
        $this->assertSame([$genre->id], $responseGenreIds);
        $this->assertSame(3.5, $response->json('data.reviews_avg_rating'));
        $this->assertSame(2, $response->json('data.reviews_count'));
        $responseReviews = collect($response->json('data.reviews'));
        $responseReviewIds = $responseReviews->pluck('id')
            ->all();
        $expectedReviewIds = $reviews->pluck('id')
            ->all();
        $this->assertEqualsCanonicalizing($expectedReviewIds, $responseReviewIds);
        $responseUserNames = $responseReviews->pluck('user_name')
            ->all();
        $this->assertEqualsCanonicalizing(['山田太郎', '佐藤花子'], $responseUserNames);
    }

    /**
     * 登録者がトークンを付けて、レビューのある書籍を更新する正しい値を公開 API の書籍更新に送ると、`update()` が書籍を更新し、平均評価を付けて返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_returns_updated_book_with_token(): void
    {
        $book = Book::factory()
            ->create();
        $token = $book->user->createToken('api');
        $lowerReviewValues = [
            'book_id' => $book->id,
            'rating' => 3,
        ];
        $higherReviewValues = [
            'book_id' => $book->id,
            'rating' => 4,
        ];
        Review::factory()
            ->count(2)
            ->sequence($lowerReviewValues, $higherReviewValues)
            ->create();
        $overrides = [
            'title' => '坊っちゃん',
        ];
        $values = $this->prepareUpdateValues($book, $overrides);

        $response = $this->withToken($token->plainTextToken)
            ->putJson("/api/v1/books/{$book->id}", $values);

        $response->assertOk();
        $this->assertSame('坊っちゃん', $response->json('data.title'));
        $this->assertSame(3.5, $response->json('data.reviews_avg_rating'));
    }

    /**
     * 登録者がトークンを付けて、正しい値を公開 API の書籍更新に送り、入力チェックの後、保存する前に同じ ISBN の書籍が登録されると、`update()` が ISBN の入力の誤りを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_returns_isbn_error_on_unique_violation_with_token(): void
    {
        $book = Book::factory()
            ->create();
        $token = $book->user->createToken('api');
        $values = $this->prepareUpdateValues($book);
        // 同時に送られた2回目の更新をテストで起こせないので、データベースに拒まれたときと同じ例外を `BookService` に投げさせる。
        $this->mock(BookService::class)
            ->shouldReceive('update')
            ->andThrow(new UniqueConstraintViolationException('mysql', 'update books', [], new Exception('Duplicate entry')));

        $response = $this->withToken($token->plainTextToken)
            ->putJson("/api/v1/books/{$book->id}", $values);

        $response->assertUnprocessable();
        $this->assertSame(['このISBNはすでに登録されているため、別のISBNを入力してください。'], $response->json('errors.isbn'));
    }

    /**
     * 登録者がトークンを付けて、正しい値を公開 API の書籍更新に送り、入力チェックの後、保存する前に、選んだジャンルが消されると、`update()` がジャンルの入力の誤りを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_returns_genres_error_on_foreign_key_violation_with_token(): void
    {
        $book = Book::factory()
            ->create();
        $token = $book->user->createToken('api');
        $values = $this->prepareUpdateValues($book);
        // 同時に送られたジャンルの削除をテストで起こせないので、外部キーの制約に止められたときと同じ番号の例外を `BookService` に投げさせる。
        $exception = $this->prepareQueryException(1452, 'Cannot add or update a child row: a foreign key constraint fails');
        $this->mock(BookService::class)
            ->shouldReceive('update')
            ->andThrow($exception);

        $response = $this->withToken($token->plainTextToken)
            ->putJson("/api/v1/books/{$book->id}", $values);

        $response->assertUnprocessable();
        $this->assertSame(['選択したジャンルが見つからないため、選び直してください。'], $response->json('errors.genres'));
    }

    /**
     * ジャンルの削除でも ISBN の重なりでもない理由でデータベースに止められたときに、登録者がトークンを付けて、公開 API の書籍更新に送ると、`update()` が入力の誤りにせずにサーバーのエラーを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_rethrows_other_query_exception_with_token(): void
    {
        $book = Book::factory()
            ->create();
        $token = $book->user->createToken('api');
        $values = $this->prepareUpdateValues($book);
        // ジャンルが見つからないと伝えるのはジャンルが消されたときだけなので、それ以外のエラー（1213）では 500 になることを確かめる。
        $exception = $this->prepareQueryException(1213, 'Deadlock found when trying to get lock');
        $this->mock(BookService::class)
            ->shouldReceive('update')
            ->andThrow($exception);

        $response = $this->withToken($token->plainTextToken)
            ->putJson("/api/v1/books/{$book->id}", $values);

        $response->assertInternalServerError();
    }

    /**
     * 登録者でない会員がトークンを付けて、正しい値を公開 API の書籍更新に送ると、`update()` が書籍を変えないまま更新を拒むことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_forbids_other_user(): void
    {
        $book = Book::factory()
            ->create();
        $otherUser = User::factory()
            ->create();
        $token = $otherUser->createToken('api');
        $values = $this->prepareUpdateValues($book);

        $response = $this->withToken($token->plainTextToken)
            ->putJson("/api/v1/books/{$book->id}", $values);

        $response->assertForbidden();
        $expectedBook = [
            'id' => $book->id,
            'title' => $book->title,
        ];
        $this->assertDatabaseHas('books', $expectedBook);
    }

    /**
     * 登録者がトークンを付けて、タイトルを空にした値を公開 API の書籍更新に送ると、`update()` が入力の誤りを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_rejects_invalid_values_with_token(): void
    {
        $book = Book::factory()
            ->create();
        $token = $book->user->createToken('api');
        $overrides = [
            'title' => '',
        ];
        $values = $this->prepareUpdateValues($book, $overrides);

        $response = $this->withToken($token->plainTextToken)
            ->putJson("/api/v1/books/{$book->id}", $values);

        $response->assertUnprocessable();
    }

    /**
     * 登録者がトークンを付けて、書籍の番号を公開 API の書籍削除に送ると、`destroy()` が書籍を消して中身のない応答を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_destroy_returns_no_content_with_token(): void
    {
        $book = Book::factory()
            ->create();
        $token = $book->user->createToken('api');
        // ほかの書籍は消えないことを確かめるため、消さない書籍を1件用意する。
        $otherBook = Book::factory()
            ->create();

        $response = $this->withToken($token->plainTextToken)
            ->deleteJson("/api/v1/books/{$book->id}");

        $response->assertNoContent();
        $deletedBook = [
            'id' => $book->id,
        ];
        $this->assertDatabaseMissing('books', $deletedBook);
        $remainingBook = [
            'id' => $otherBook->id,
        ];
        $this->assertDatabaseHas('books', $remainingBook);
    }

    /**
     * 登録者でない会員がトークンを付けて、書籍の番号を公開 API の書籍削除に送ると、`destroy()` が書籍を残したまま削除を拒むことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_destroy_forbids_other_user(): void
    {
        $book = Book::factory()
            ->create();
        $otherUser = User::factory()
            ->create();
        $token = $otherUser->createToken('api');

        $response = $this->withToken($token->plainTextToken)
            ->deleteJson("/api/v1/books/{$book->id}");

        $response->assertForbidden();
        $remainingBook = [
            'id' => $book->id,
        ];
        $this->assertDatabaseHas('books', $remainingBook);
    }

    /**
     * 公開 API の書籍一覧の応答から書籍の番号を取り出し、入った順に返す。
     *
     * @param  TestResponse  $response  公開 API の書籍一覧の応答
     * @return array<int, int> 応答に入った書籍の番号
     */
    private function responseBookIds(TestResponse $response): array
    {
        return collect($response->json('data'))->pluck('id')
            ->all();
    }

    /**
     * 「小説」と「技術書」のジャンルを作り、この順に返す。
     *
     * @return array<int, Genre> 「小説」と「技術書」のジャンル
     */
    private function prepareNovelAndTechnicalGenres(): array
    {
        $novelGenreValues = [
            'name' => '小説',
        ];
        $technicalGenreValues = [
            'name' => '技術書',
        ];
        $novelGenre = Genre::factory()
            ->create($novelGenreValues);
        $technicalGenre = Genre::factory()
            ->create($technicalGenreValues);

        return [$novelGenre, $technicalGenre];
    }

    /**
     * ジャンルを作り、そのジャンルを入れた正しい書籍登録の値を用意し、渡した値で上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @return array<string, mixed> 公開 API の書籍登録で送る値
     */
    private function prepareStoreValues(array $overrides = []): array
    {
        $genre = Genre::factory()
            ->create();
        $values = [
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
            'isbn' => '9784167158057',
            'published_date' => '2026-12-15',
            'genres' => [$genre->id],
        ];

        return array_merge($values, $overrides);
    }

    /**
     * 渡したエラー番号と文を使って、データベースが保存を止めたときの例外を作って返す。
     *
     * @param  int  $errorCode  MySQL のエラー番号
     * @param  string  $message  MySQL のエラーの文
     * @return QueryException 作った例外
     */
    private function prepareQueryException(int $errorCode, string $message): QueryException
    {
        $previous = new PDOException($message);
        // `QueryException` は MySQL のエラー番号を元の例外の `errorInfo` から写すので、元の例外に番号を入れる。
        $previous->errorInfo = ['HY000', $errorCode, $message];

        return new QueryException('mysql', 'insert into `book_genre`', [], $previous);
    }

    /**
     * 渡した書籍の ISBN を変えずに更新する正しい値を用意し、渡した値で上書きして返す。
     *
     * @param  Book  $book  更新する書籍
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @return array<string, mixed> 公開 API の書籍更新で送る値
     */
    private function prepareUpdateValues(Book $book, array $overrides = []): array
    {
        $bookOverrides = [
            'isbn' => $book->isbn,
        ];

        return $this->prepareStoreValues(array_merge($bookOverrides, $overrides));
    }
}
