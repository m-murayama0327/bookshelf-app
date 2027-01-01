<?php

namespace Tests\Feature\App\Http\Controllers;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use App\Services\BookService;
use Closure;
use Exception;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PDOException;
use Tests\TestCase;

class BookControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 書籍が1ページの件数ちょうどあるときに書籍一覧を開くと、`index()` が平均評価の付いた全部の書籍を新しい順に、全部のジャンルを番号の小さい順に渡すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_shows_all_books_when_ten_exist(): void
    {
        $createBookOnDay = function (int $day) {
            $bookValues = [
                'created_at' => sprintf('2026-12-%02d 10:00:00', $day),
            ];
            $book = Book::factory()
                ->create($bookValues);

            return [
                $day => $book,
            ];
        };
        // 登録日の新しい順に並ぶことを確かめるため、登録日の順を番号の順と違う順にする。
        $booksByDay = collect([3, 10, 1, 7, 5, 9, 2, 8, 4, 6])->mapWithKeys($createBookOnDay);
        $ratedBook = $booksByDay[3];
        $lowerReviewValues = [
            'book_id' => $ratedBook->id,
            'rating' => 3,
        ];
        Review::factory()
            ->create($lowerReviewValues);
        $higherReviewValues = [
            'book_id' => $ratedBook->id,
            'rating' => 4,
        ];
        Review::factory()
            ->create($higherReviewValues);
        // 平均評価にほかの書籍のレビューが混ざらないことを確かめるため、ほかの書籍にもレビューを書く。
        $otherBookReviewValues = [
            'book_id' => $booksByDay[10]->id,
            'rating' => 5,
        ];
        Review::factory()
            ->create($otherBookReviewValues);
        $genres = Genre::factory()
            ->count(2)
            ->create();
        DB::enableQueryLog();

        $response = $this->get('/books');
        $queries = DB::getQueryLog();

        $response->assertOk();
        $response->assertViewIs('books.index');
        $shownBooks = $response->viewData('books');
        $expectedBookIds = collect(range(10, 1))->map(fn (int $day) => $booksByDay[$day]->id)
            ->all();
        $shownBookIds = $shownBooks->pluck('id')
            ->all();
        $this->assertSame($expectedBookIds, $shownBookIds);
        // PHP の PDO は MySQL の平均を小数の文字列（`3.5000`）で返すので、型をそろえずに値で比べる。
        $this->assertEquals(3.5, $shownBooks->firstWhere('id', $ratedBook->id)->reviews_avg_rating);
        $genreIds = $genres->pluck('id')
            ->all();
        $shownGenreIds = $response->viewData('genres')
            ->pluck('id')
            ->all();
        $this->assertSame($genreIds, $shownGenreIds);
        // ジャンルを読む SQL には、書籍に付いたジャンルを読むものもあるため、`select *` で始まる、全部のジャンルを読むものを選ぶ。
        $listQuery = collect($queries)->first(fn (array $query) => str_starts_with($query['query'], 'select * from `genres`'));
        $this->assertNotNull($listQuery);
        $this->assertStringEndsWith('order by `id` asc', $listQuery['query']);
    }

    /**
     * 書籍が1ページの件数より1冊多いときに書籍一覧を開くと、`index()` がいちばん古い書籍を1ページ目から外すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_shows_ten_books_when_eleven_exist(): void
    {
        $createBookOnDay = function (int $day) {
            $bookValues = [
                'created_at' => sprintf('2026-12-%02d 10:00:00', $day),
            ];
            $book = Book::factory()
                ->create($bookValues);

            return [
                $day => $book,
            ];
        };
        // 1ページに10冊までしか出ないことを確かめるため、1冊多い11冊を作る。
        // いちばん古い12月1日の書籍を最初か最後にすると、番号の順に並べても1ページ目から外れて気づけないため、途中に置く。
        $booksByDay = collect([3, 10, 11, 7, 5, 9, 1, 2, 8, 4, 6])->mapWithKeys($createBookOnDay);

        $response = $this->get('/books');

        $oldestBook = $booksByDay[1];
        $response->assertOk();
        $response->assertViewIs('books.index');
        $shownBooks = $response->viewData('books');
        $shownBookIds = $shownBooks->pluck('id');
        $this->assertCount(10, $shownBooks);
        $this->assertNotContains($oldestBook->id, $shownBookIds);
    }

    /**
     * キーワードを送ると、`index()` がキーワードを含む書籍だけを渡すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_filters_by_keyword(): void
    {
        $matchingBookValues = [
            'title' => '吾輩は猫である',
        ];
        $matchingBook = Book::factory()
            ->create($matchingBookValues);
        $otherBookValues = [
            'title' => '坊っちゃん',
            'author' => '夏目漱石',
        ];
        Book::factory()
            ->create($otherBookValues);
        $query = [
            'keyword' => '猫',
        ];

        $response = $this->get('/books?'.http_build_query($query));

        $response->assertOk();
        $response->assertViewIs('books.index');
        $shownBooks = $response->viewData('books');
        $shownBookIds = $shownBooks->pluck('id')
            ->all();
        $this->assertSame([$matchingBook->id], $shownBookIds);
    }

    /**
     * PHP が偽と見なす文字のキーワードを送っても、`index()` がそのキーワードを含む書籍だけを渡すことを確かめる。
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
        // キーワードが `0` のときも `0` を含む書籍だけが渡ることを確かめるため、`0` を含まない書籍も作る。
        $otherBookValues = [
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
        ];
        Book::factory()
            ->create($otherBookValues);
        $query = [
            'keyword' => '0',
        ];

        $response = $this->get('/books?'.http_build_query($query));

        $response->assertOk();
        $response->assertViewIs('books.index');
        $shownBooks = $response->viewData('books');
        $shownBookIds = $shownBooks->pluck('id')
            ->all();
        $this->assertSame([$matchingBook->id], $shownBookIds);
    }

    /**
     * 2つのジャンルの書籍があるときに、ジャンルの番号を送ると、`index()` がそのジャンルの書籍だけを渡すことを確かめる。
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
            ->hasAttached($technicalGenre)
            ->create();
        $query = [
            'genre' => $novelGenre->id,
        ];

        $response = $this->get('/books?'.http_build_query($query));

        $response->assertOk();
        $response->assertViewIs('books.index');
        $shownBooks = $response->viewData('books');
        $shownBookIds = $shownBooks->pluck('id')
            ->all();
        $this->assertSame([$novelBook->id], $shownBookIds);
    }

    /**
     * 登録日時の順とタイトルの順が違う書籍があるときに、並び順を選んで書籍一覧の画面を開くと、`index()` が選んだ順に書籍を並べることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_sorts_by_sent_order(): void
    {
        // 新しい順とタイトルの順が同じだと、選んだ並び順を使い忘れても気づけないため、タイトルの順で後になる書籍を新しくする。
        $olderBookValues = [
            'title' => 'こころ',
            'created_at' => '2026-12-01 10:00:00',
        ];
        $olderBook = Book::factory()
            ->create($olderBookValues);
        $newerBookValues = [
            'title' => 'それから',
            'created_at' => '2026-12-02 10:00:00',
        ];
        $newerBook = Book::factory()
            ->create($newerBookValues);
        $query = [
            'sort' => 'title',
        ];

        $response = $this->get('/books?'.http_build_query($query));

        $response->assertOk();
        $response->assertViewIs('books.index');
        $shownBooks = $response->viewData('books');
        $shownBookIds = $shownBooks->pluck('id')
            ->all();
        $this->assertSame([$olderBook->id, $newerBook->id], $shownBookIds);
    }

    /**
     * 文字でないキーワードを送ると、`index()` が入力の誤りとして書籍一覧の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_rejects_invalid_keyword(): void
    {
        Book::factory()
            ->count(10)
            ->create();
        $query = [
            'keyword' => ['猫'],
        ];

        $response = $this->get('/books?'.http_build_query($query));

        $response->assertStatus(302);
        $response->assertRedirect('/books');
    }

    /**
     * キーワードを含む書籍が1ページに収まらない数あるときに、そのキーワードを送ると、`index()` が2ページ目のリンクにそのキーワードを付けることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_keeps_keyword_in_page_links(): void
    {
        $matchingBookValues = [
            'title' => '吾輩は猫である',
        ];
        // 2ページ目のリンクが出るように、1ページの件数より1冊多く作る。
        Book::factory()
            ->count(11)
            ->create($matchingBookValues);
        $query = [
            'keyword' => '猫',
        ];

        $response = $this->get('/books?'.http_build_query($query));

        $response->assertOk();
        $response->assertViewIs('books.index');
        $shownBooks = $response->viewData('books');
        $expectedLinkQuery = [
            'keyword' => '猫',
            'page' => 2,
        ];
        parse_str(parse_url($shownBooks->nextPageUrl(), PHP_URL_QUERY), $linkQuery);
        // URL から取り出した番号は文字列（`2`）になるので、型をそろえずに値で比べる。
        $this->assertEquals($expectedLinkQuery, $linkQuery);
    }

    /**
     * ジャンルの書籍が1ページに収まらない数あるときに、そのジャンルを送ると、`index()` が2ページ目のリンクにそのジャンルの番号を付けることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_keeps_genre_in_page_links(): void
    {
        $genre = Genre::factory()
            ->create();
        // 2ページ目のリンクが出るように、1ページの件数より1冊多く作る。
        Book::factory()
            ->count(11)
            ->hasAttached($genre)
            ->create();
        $query = [
            'genre' => $genre->id,
        ];

        $response = $this->get('/books?'.http_build_query($query));

        $response->assertOk();
        $response->assertViewIs('books.index');
        $shownBooks = $response->viewData('books');
        $expectedLinkQuery = [
            'genre' => $genre->id,
            'page' => 2,
        ];
        parse_str(parse_url($shownBooks->nextPageUrl(), PHP_URL_QUERY), $linkQuery);
        // URL から取り出した番号は文字列（`2`）になるので、型をそろえずに値で比べる。
        $this->assertEquals($expectedLinkQuery, $linkQuery);
    }

    /**
     * 書籍が1ページに収まらない数あるときに、並び順を送ると、`index()` が2ページ目のリンクにその並び順を付けることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_keeps_sort_in_page_links(): void
    {
        // 2ページ目のリンクが出るように、1ページの件数より1冊多く作る。
        Book::factory()
            ->count(11)
            ->create();
        $query = [
            'sort' => 'title',
        ];

        $response = $this->get('/books?'.http_build_query($query));

        $response->assertOk();
        $response->assertViewIs('books.index');
        $shownBooks = $response->viewData('books');
        $expectedLinkQuery = [
            'sort' => 'title',
            'page' => 2,
        ];
        parse_str(parse_url($shownBooks->nextPageUrl(), PHP_URL_QUERY), $linkQuery);
        // URL から取り出した番号は文字列（`2`）になるので、型をそろえずに値で比べる。
        $this->assertEquals($expectedLinkQuery, $linkQuery);
    }

    /**
     * タイトルにキーワードを含む書籍が2つのジャンルにあるときに、キーワードとジャンルの番号を送ると、`index()` が両方に合う書籍だけを渡すことを確かめる。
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
        // キーワードを含んでいても、選んだジャンルでない書籍は渡らないことを確かめるため、タイトルに「猫」を含む技術書も作る。
        Book::factory()
            ->hasAttached($technicalGenre)
            ->create($catBookValues);
        $query = [
            'keyword' => '猫',
            'genre' => $novelGenre->id,
        ];

        $response = $this->get('/books?'.http_build_query($query));

        $response->assertOk();
        $response->assertViewIs('books.index');
        $shownBooks = $response->viewData('books');
        $shownBookIds = $shownBooks->pluck('id')
            ->all();
        $this->assertSame([$matchingBook->id], $shownBookIds);
    }

    /**
     * 会員が書籍登録の画面を開くと、`create()` が全部のジャンルを画面に渡すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_form_with_genres(): void
    {
        $member = User::factory()
            ->create();
        $genres = Genre::factory()
            ->count(2)
            ->create();
        DB::enableQueryLog();

        $response = $this->actingAs($member)
            ->get('/books/create');
        $queries = DB::getQueryLog();

        $genreIds = $genres->pluck('id')
            ->all();
        $shownGenreIds = $response->viewData('genres')
            ->pluck('id')
            ->all();
        $response->assertOk();
        $response->assertViewIs('books.create');
        $this->assertSame($genreIds, $shownGenreIds);
        $listQuery = collect($queries)->first(fn (array $query) => str_contains($query['query'], 'from `genres`'));
        $this->assertNotNull($listQuery);
        $this->assertStringEndsWith('order by `id` asc', $listQuery['query']);
    }

    /**
     * 会員が書籍を登録すると、`store()` がその会員を登録者にして、成功の文言と一緒に書籍詳細の画面に移すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_sets_logged_in_user_as_owner(): void
    {
        $owner = User::factory()
            ->create();
        $values = $this->prepareValues();

        $response = $this->actingAs($owner)
            ->post('/books', $values);

        $this->assertDatabaseCount('books', 1);
        $book = Book::first();
        $response->assertStatus(302);
        $response->assertRedirect("/books/{$book->id}");
        $this->assertSame($owner->id, $book->user_id);
        $response->assertSessionHas('success', '書籍を登録しました。');
    }

    /**
     * 会員が書籍を登録し、入力チェックの後、保存する前に同じ ISBN の書籍が登録されると、`store()` が ISBN の欄の誤りにして書籍登録の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_returns_isbn_error_on_unique_violation(): void
    {
        $member = User::factory()
            ->create();
        $values = $this->prepareValues();
        // 同時に送られた2回目の登録をテストで起こせないので、データベースに拒まれたときと同じ例外を `BookService` に投げさせる。
        $this->mock(BookService::class)
            ->shouldReceive('create')
            ->andThrow(new UniqueConstraintViolationException('mysql', 'insert into books', [], new Exception('Duplicate entry')));

        $response = $this->actingAs($member)
            ->from('/books/create')
            ->post('/books', $values);

        $expectedErrors = [
            'isbn' => 'このISBNはすでに登録されているため、別のISBNを入力してください。',
        ];
        $response->assertRedirect('/books/create');
        $response->assertSessionHasErrors($expectedErrors);
    }

    /**
     * 会員が書籍を登録し、入力チェックの後、保存する前に、選んだジャンルが消されると、`store()` がジャンルの欄の誤りにして書籍登録の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_returns_genres_error_on_foreign_key_violation(): void
    {
        $member = User::factory()
            ->create();
        $values = $this->prepareValues();
        // 同時に送られたジャンルの削除をテストで起こせないので、外部キーの制約に止められたときと同じ番号の例外を `BookService` に投げさせる。
        $exception = $this->prepareQueryException(1452, 'Cannot add or update a child row: a foreign key constraint fails');
        $this->mock(BookService::class)
            ->shouldReceive('create')
            ->andThrow($exception);

        $response = $this->actingAs($member)
            ->from('/books/create')
            ->post('/books', $values);

        $expectedErrors = [
            'genres' => '選択したジャンルが見つからないため、選び直してください。',
        ];
        $response->assertRedirect('/books/create');
        $response->assertSessionHasErrors($expectedErrors);
    }

    /**
     * ジャンルの削除でも ISBN の重なりでもない理由でデータベースに止められたときに、会員が書籍を登録すると、`store()` が入力の誤りにせずにサーバーのエラーを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_rethrows_other_query_exception(): void
    {
        $member = User::factory()
            ->create();
        $values = $this->prepareValues();
        // ジャンルが見つからないと伝えるのはジャンルが消されたときだけなので、それ以外のエラー（1213）では 500 になることを確かめる。
        $exception = $this->prepareQueryException(1213, 'Deadlock found when trying to get lock');
        $this->mock(BookService::class)
            ->shouldReceive('create')
            ->andThrow($exception);

        $response = $this->actingAs($member)
            ->from('/books/create')
            ->post('/books', $values);

        $response->assertInternalServerError();
    }

    /**
     * 会員がタイトルを空にして登録すると、`store()` が書籍を作らないまま書籍登録の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_rejects_invalid_values(): void
    {
        $member = User::factory()
            ->create();
        $overrides = [
            'title' => '',
        ];
        $values = $this->prepareValues($overrides);

        $response = $this->actingAs($member)
            ->from('/books/create')
            ->post('/books', $values);

        $response->assertStatus(302);
        $response->assertRedirect('/books/create');
        $this->assertDatabaseCount('books', 0);
    }

    /**
     * 書籍詳細の画面を開くと、`show()` が書籍をジャンル、レビュー、いいねと一緒に渡すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_show_passes_book_with_genres_reviews_and_likes(): void
    {
        $book = Book::factory()
            ->create();
        $genre = Genre::factory()
            ->create();
        $book->genres()
            ->attach($genre);
        // レビューの投稿者といいねを先にまとめて読んでいることを確かめるため、レビューを2件書く。
        // 1件だけだと、投稿者やいいねを読み忘れても `AppServiceProvider` の設定のエラーにならず、気づけない。
        $reviewValues = [
            'book_id' => $book->id,
        ];
        [$likedReview, $otherReview] = Review::factory()
            ->count(2)
            ->create($reviewValues);
        $liker = User::factory()
            ->create();
        $likedReview->likedByUsers()
            ->attach($liker);

        $response = $this->get("/books/{$book->id}");

        $response->assertOk();
        $response->assertViewIs('books.show');
        $shownBook = $response->viewData('book');
        $shownGenreIds = $shownBook->genres->pluck('id')
            ->all();
        $shownReviewIds = $shownBook->reviews->pluck('id')
            ->all();
        $likeCount = $shownBook->reviews->firstWhere('id', $likedReview->id)
            ->likedByUsers
            ->count();
        $this->assertSame($book->id, $shownBook->id);
        $this->assertSame([$genre->id], $shownGenreIds);
        $this->assertSame([$likedReview->id, $otherReview->id], $shownReviewIds);
        $this->assertSame(1, $likeCount);
    }

    /**
     * Google Books に書籍がある ISBN で探すと、`isbn()` が書籍の情報を JSON で返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_isbn_returns_book_fields_when_found(): void
    {
        $member = User::factory()
            ->create();
        $volumes = [
            'items' => [
                [
                    'volumeInfo' => [
                        'title' => 'こころ',
                    ],
                ],
            ],
        ];
        $this->prepareGoogleBooks(Http::response($volumes));

        $response = $this->actingAs($member)
            ->get('/books/isbn/9784062937061');

        $response->assertOk();
        $response->assertJsonPath('title', 'こころ');
    }

    /**
     * Google Books に書籍がない ISBN で探すと、`isbn()` が見つからない文言を JSON で返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_isbn_returns_error_when_not_found(): void
    {
        $member = User::factory()
            ->create();
        $volumes = [
            'totalItems' => 0,
        ];
        $this->prepareGoogleBooks(Http::response($volumes));

        $response = $this->actingAs($member)
            ->get('/books/isbn/9784062937061');

        $response->assertNotFound();
        $response->assertJsonPath('error', 'このISBNの書籍が見つからないため、番号を確かめてください。');
    }

    /**
     * Google Books が時間内に答えないときに ISBN で探すと、`isbn()` が取得できなかった文言を JSON で返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_isbn_returns_error_when_connection_fails(): void
    {
        $member = User::factory()
            ->create();
        $this->prepareGoogleBooks(fn () => throw new ConnectionException);

        $response = $this->actingAs($member)
            ->get('/books/isbn/9784062937061');

        $response->assertStatus(502);
        $response->assertJsonPath('error', '書籍情報を取得できなかったため、時間をおいてもう一度お試しください。');
    }

    /**
     * Google Books がエラーを返したときに ISBN で探すと、`isbn()` が取得できなかった文言を JSON で返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_isbn_returns_error_when_request_is_refused(): void
    {
        $member = User::factory()
            ->create();
        $this->prepareGoogleBooks(Http::response(status: 500));

        $response = $this->actingAs($member)
            ->get('/books/isbn/9784062937061');

        $response->assertStatus(502);
        $response->assertJsonPath('error', '書籍情報を取得できなかったため、時間をおいてもう一度お試しください。');
    }

    /**
     * 数字でない文字を含む ISBN で探すと、`isbn()` が Google Books に問い合わせないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_isbn_rejects_invalid_isbn(): void
    {
        $member = User::factory()
            ->create();
        $this->prepareGoogleBooks(Http::response());
        $headers = [
            'Accept' => 'application/json',
        ];

        $this->actingAs($member)
            ->get('/books/isbn/978406293706A', $headers);

        Http::assertNothingSent();
    }

    /**
     * 登録者が書籍編集の画面を開くと、`edit()` が書籍と全部のジャンルを画面に渡すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_edit_shows_form_to_owner(): void
    {
        $book = $this->prepareOwnedBook();
        $genres = Genre::factory()
            ->count(2)
            ->create();
        DB::enableQueryLog();

        $response = $this->actingAs($book->user)
            ->get("/books/{$book->id}/edit");
        $queries = DB::getQueryLog();

        $genreIds = $genres->pluck('id')
            ->all();
        $shownGenreIds = $response->viewData('genres')
            ->pluck('id')
            ->all();
        $response->assertOk();
        $response->assertViewIs('books.edit');
        $this->assertSame($book->id, $response->viewData('book')->id);
        $this->assertSame($genreIds, $shownGenreIds);
        $listQuery = collect($queries)->first(fn (array $query) => str_contains($query['query'], 'from `genres`'));
        $this->assertNotNull($listQuery);
        $this->assertStringEndsWith('order by `id` asc', $listQuery['query']);
    }

    /**
     * 登録者でない会員が書籍編集の画面を開こうとすると、`edit()` が開くのを拒むことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_edit_forbids_other_user(): void
    {
        $book = $this->prepareOwnedBook();
        $otherUser = User::factory()
            ->create();

        $response = $this->actingAs($otherUser)
            ->get("/books/{$book->id}/edit");

        $response->assertForbidden();
    }

    /**
     * 登録者が書籍を更新すると、`update()` が成功の文言と一緒に書籍詳細の画面に移すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_redirects_owner_to_book(): void
    {
        $overrides = [
            'title' => '坊っちゃん',
        ];
        [$book, $values] = $this->prepareBookAndValues($overrides);

        $response = $this->actingAs($book->user)
            ->put("/books/{$book->id}", $values);

        $response->assertStatus(302);
        $response->assertRedirect("/books/{$book->id}");
        $response->assertSessionHas('success', '書籍を更新しました。');
    }

    /**
     * 登録者が書籍を更新し、入力チェックの後、保存する前に同じ ISBN の書籍が登録されると、`update()` が ISBN の欄の誤りにして書籍編集の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_returns_isbn_error_on_unique_violation(): void
    {
        [$book, $values] = $this->prepareBookAndValues();
        // 同時に送られた2回目の更新をテストで起こせないので、データベースに拒まれたときと同じ例外を `BookService` に投げさせる。
        $this->mock(BookService::class)
            ->shouldReceive('update')
            ->andThrow(new UniqueConstraintViolationException('mysql', 'update books', [], new Exception('Duplicate entry')));

        $response = $this->actingAs($book->user)
            ->from("/books/{$book->id}/edit")
            ->put("/books/{$book->id}", $values);

        $expectedErrors = [
            'isbn' => 'このISBNはすでに登録されているため、別のISBNを入力してください。',
        ];
        $response->assertRedirect("/books/{$book->id}/edit");
        $response->assertSessionHasErrors($expectedErrors);
    }

    /**
     * 登録者が書籍を更新し、入力チェックの後、保存する前に、選んだジャンルが消されると、`update()` がジャンルの欄の誤りにして書籍編集の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_returns_genres_error_on_foreign_key_violation(): void
    {
        [$book, $values] = $this->prepareBookAndValues();
        // 同時に送られたジャンルの削除をテストで起こせないので、外部キーの制約に止められたときと同じ番号の例外を `BookService` に投げさせる。
        $exception = $this->prepareQueryException(1452, 'Cannot add or update a child row: a foreign key constraint fails');
        $this->mock(BookService::class)
            ->shouldReceive('update')
            ->andThrow($exception);

        $response = $this->actingAs($book->user)
            ->from("/books/{$book->id}/edit")
            ->put("/books/{$book->id}", $values);

        $expectedErrors = [
            'genres' => '選択したジャンルが見つからないため、選び直してください。',
        ];
        $response->assertRedirect("/books/{$book->id}/edit");
        $response->assertSessionHasErrors($expectedErrors);
    }

    /**
     * ジャンルの削除でも ISBN の重なりでもない理由でデータベースに止められたときに、登録者が書籍を更新すると、`update()` が入力の誤りにせずにサーバーのエラーを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_rethrows_other_query_exception(): void
    {
        [$book, $values] = $this->prepareBookAndValues();
        // ジャンルが見つからないと伝えるのはジャンルが消されたときだけなので、それ以外のエラー（1213）では 500 になることを確かめる。
        $exception = $this->prepareQueryException(1213, 'Deadlock found when trying to get lock');
        $this->mock(BookService::class)
            ->shouldReceive('update')
            ->andThrow($exception);

        $response = $this->actingAs($book->user)
            ->from("/books/{$book->id}/edit")
            ->put("/books/{$book->id}", $values);

        $response->assertInternalServerError();
    }

    /**
     * 登録者でない会員が書籍を更新しようとすると、`update()` が書籍を変えないまま更新を拒むことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_forbids_other_user(): void
    {
        $overrides = [
            'title' => '坊っちゃん',
        ];
        [$book, $values] = $this->prepareBookAndValues($overrides);
        $otherUser = User::factory()
            ->create();

        $response = $this->actingAs($otherUser)
            ->put("/books/{$book->id}", $values);

        $expectedBook = [
            'id' => $book->id,
            'title' => $book->title,
        ];
        $response->assertForbidden();
        $this->assertDatabaseHas('books', $expectedBook);
    }

    /**
     * 登録者がタイトルを空にして更新すると、`update()` が書籍を変えないまま書籍編集の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_rejects_invalid_values(): void
    {
        $overrides = [
            'title' => '',
        ];
        [$book, $values] = $this->prepareBookAndValues($overrides);

        $response = $this->actingAs($book->user)
            ->from("/books/{$book->id}/edit")
            ->put("/books/{$book->id}", $values);

        $expectedBook = [
            'id' => $book->id,
            'title' => $book->title,
        ];
        $response->assertStatus(302);
        $response->assertRedirect("/books/{$book->id}/edit");
        $this->assertDatabaseHas('books', $expectedBook);
    }

    /**
     * 登録者が書籍詳細の画面から書籍を削除すると、`destroy()` が書籍を消して、成功の文言と一緒に書籍一覧に移すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_destroy_redirects_owner_to_index(): void
    {
        $book = $this->prepareBookWithGenre();
        // ほかの書籍は消えないことを確かめるため、消さない書籍を1件用意する。
        $otherBook = Book::factory()
            ->create();

        $response = $this->actingAs($book->user)
            ->from("/books/{$book->id}")
            ->delete("/books/{$book->id}");

        $deletedBook = [
            'id' => $book->id,
        ];
        $remainingBook = [
            'id' => $otherBook->id,
        ];
        $response->assertStatus(302);
        $response->assertRedirect('/books');
        $this->assertDatabaseMissing('books', $deletedBook);
        $this->assertDatabaseHas('books', $remainingBook);
        $response->assertSessionHas('success', '書籍を削除しました。');
    }

    /**
     * 登録者でない会員が書籍を削除しようとすると、`destroy()` が書籍を残したまま削除を拒むことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_destroy_forbids_other_user(): void
    {
        $book = $this->prepareBookWithGenre();
        $otherUser = User::factory()
            ->create();

        $response = $this->actingAs($otherUser)
            ->delete("/books/{$book->id}");

        $remainingBook = [
            'id' => $book->id,
        ];
        $response->assertForbidden();
        $this->assertDatabaseHas('books', $remainingBook);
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
     * ジャンルを作り、そのジャンルを選んだ正しい書籍の値を用意し、渡した値で上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @return array<string, mixed> 書籍の登録で送る値
     */
    private function prepareValues(array $overrides = []): array
    {
        // 規則を全部守った値の `genres` には実際にあるジャンルの番号が要るので、ジャンルもここで作る。
        $genreValues = [
            'id' => 1,
        ];
        Genre::factory()
            ->create($genreValues);

        $values = [
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
            'isbn' => '9784167158057',
            'published_date' => '2026-12-15',
            'genres' => [1],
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
     * Google Books に問い合わせたときに返る応答を決める。
     *
     * @param  Closure|PromiseInterface  $response  返す応答か、応答を作る関数
     * @return void 返す値はない
     */
    private function prepareGoogleBooks(Closure|PromiseInterface $response): void
    {
        $fakeResponses = [
            'www.googleapis.com/books/v1/volumes*' => $response,
        ];
        Http::fake($fakeResponses);
    }

    /**
     * 会員を1人作り、その会員が登録した書籍を作って返す。
     *
     * @return Book 作った書籍
     */
    private function prepareOwnedBook(): Book
    {
        return Book::factory()
            ->create();
    }

    /**
     * 更新する書籍とその書籍の更新で送る値を作って返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @return array{0: Book, 1: array<string, mixed>} 更新する書籍とその更新で送る値
     */
    private function prepareBookAndValues(array $overrides = []): array
    {
        $book = $this->prepareOwnedBook();
        $isbnValues = [
            'isbn' => $book->isbn,
        ];
        $values = $this->prepareValues($overrides + $isbnValues);

        return [$book, $values];
    }

    /**
     * ジャンルが1つ紐付いた書籍を作って返す。
     *
     * @return Book 作った書籍
     */
    private function prepareBookWithGenre(): Book
    {
        $book = $this->prepareOwnedBook();
        // ジャンルが紐付いた書籍も消せることを確かめるため、ジャンルを1つ紐付ける。
        $genre = Genre::factory()
            ->create();
        $book->genres()
            ->attach($genre);

        return $book;
    }
}
