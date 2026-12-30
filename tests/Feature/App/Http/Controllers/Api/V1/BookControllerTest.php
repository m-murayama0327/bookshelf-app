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
        // 1ページの件数を10件より少なくする誤りがあると1冊が次のページに回ってテストが落ちるため、10冊を作る。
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
        // 全部の書籍のレビューをまとめて数える誤りがあると1冊目の平均評価と件数が変わってテストが落ちるため、ほかの書籍にもレビューを書く。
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
        // 新しい順に並べ忘れる誤りがあると、番号の順に読んでいちばん古い書籍が1ページ目に入りテストが落ちるため、その書籍を11冊の途中に作る。
        $createdAt = fn (Sequence $sequence) => [
            'created_at' => $sequence->index === 5 ? '2026-12-01 10:00:00' : '2026-12-02 10:00:00',
        ];
        // 1ページの件数を10件より多くする誤りがあると11冊とも1ページに入ってテストが落ちるため、11冊を作る。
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
        // タイトルにキーワードを含まない書籍まで返す誤りがあるとテストが落ちるため、ほかの9冊はファクトリーの値のまま作る。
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
        // 著者にキーワードを含まない書籍まで返す誤りがあるとテストが落ちるため、ほかの9冊はファクトリーの値のまま作る。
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
        // キーワードをそのまま `when()` に渡す誤りがあると `0` で検索せずに全部の書籍が返ってテストが落ちるため、`0` を含まない書籍も作る。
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
        // ジャンルの条件が効かない誤りがあるとこの書籍が混ざってテストが落ちるため、タイトルに「猫」を含む技術書も作る。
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
        // レビューの投稿者を一緒に読み忘れる誤りがあると、2件以上を読んだレビューでは `AppServiceProvider` が止めた遅延読み込みのエラーになってテストが落ちるため、レビューを2件書く。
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
     * 会員がいるときに、その会員の番号を `user_id` にした正しい値を公開 API の書籍登録に送ると、`store()` がその会員を登録者にして書籍を作り、201 で返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_creates_book_for_sent_user(): void
    {
        $owner = User::factory()
            ->create();
        $values = $this->prepareStoreValues($owner);

        $response = $this->postJson('/api/v1/books', $values);

        $response->assertCreated();
        $this->assertSame($values['title'], $response->json('data.title'));
        $this->assertSame(0, $response->json('data.reviews_count'));
        $book = Book::sole();
        $this->assertSame($owner->id, $book->user_id);
    }

    /**
     * 確かめの後に同じ ISBN の書籍が先に登録されたときに、公開 API の書籍登録に送ると、`store()` が ISBN の誤りの文言で 422 を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_returns_isbn_error_on_unique_violation(): void
    {
        $owner = User::factory()
            ->create();
        $values = $this->prepareStoreValues($owner);
        // 同時に送られた2回目の登録をテストで起こせないので、データベースに拒まれたときと同じ例外を `BookService` に投げさせる。
        $this->mock(BookService::class)
            ->shouldReceive('create')
            ->andThrow(new UniqueConstraintViolationException('mysql', 'insert into books', [], new Exception('Duplicate entry')));

        $response = $this->postJson('/api/v1/books', $values);

        $response->assertUnprocessable();
        $this->assertSame(['このISBNはすでに登録されているため、別のISBNを入力してください。'], $response->json('errors.isbn'));
    }

    /**
     * 確かめの後に選んだジャンルが先に消されたときに、公開 API の書籍登録に送ると、`store()` がジャンルの誤りの文言を入力の誤りとして返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_returns_genres_error_on_foreign_key_violation(): void
    {
        $owner = User::factory()
            ->create();
        $values = $this->prepareStoreValues($owner);
        // 同時に送られたジャンルの削除をテストで起こせないので、外部キーの制約に止められたときと同じ番号の例外を `BookService` に投げさせる。
        $exception = $this->prepareQueryException(1452, 'Cannot add or update a child row: a foreign key constraint fails');
        $this->mock(BookService::class)
            ->shouldReceive('create')
            ->andThrow($exception);

        $response = $this->postJson('/api/v1/books', $values);

        $response->assertUnprocessable();
        $this->assertSame(['選択したジャンルが見つからないため、選び直してください。'], $response->json('errors.genres'));
    }

    /**
     * ジャンルの削除でも ISBN の重なりでもない理由でデータベースに止められたときに、公開 API の書籍登録に送ると、`store()` が入力の誤りにせずにサーバーのエラーを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_rethrows_other_query_exception(): void
    {
        $owner = User::factory()
            ->create();
        $values = $this->prepareStoreValues($owner);
        // どの例外でもジャンルが見つからないと伝える誤りがあるとテストが落ちるため、外部キーの制約の違反でない例外を投げさせる。
        $exception = $this->prepareQueryException(1213, 'Deadlock found when trying to get lock');
        $this->mock(BookService::class)
            ->shouldReceive('create')
            ->andThrow($exception);

        $response = $this->postJson('/api/v1/books', $values);

        $response->assertInternalServerError();
    }

    /**
     * タイトルを空にした値を公開 API の書籍登録に送ると、`store()` が書籍を作らずに 422 を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_rejects_invalid_values(): void
    {
        $owner = User::factory()
            ->create();
        $overrides = [
            'title' => '',
        ];
        $values = $this->prepareStoreValues($owner, $overrides);

        $response = $this->postJson('/api/v1/books', $values);

        $response->assertUnprocessable();
        $this->assertDatabaseCount('books', 0);
    }

    /**
     * ★3 と★4 のレビューがある書籍の番号に正しい値を公開 API の書籍更新で送ると、`update()` が書籍を更新し、平均評価と件数と一緒に返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_returns_updated_book(): void
    {
        $book = Book::factory()
            ->create();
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

        $response = $this->putJson("/api/v1/books/{$book->id}", $values);

        $response->assertOk();
        $this->assertSame('坊っちゃん', $response->json('data.title'));
        $this->assertSame(3.5, $response->json('data.reviews_avg_rating'));
        $this->assertSame(2, $response->json('data.reviews_count'));
    }

    /**
     * 確かめの後に同じ ISBN の書籍が先に登録されたときに、公開 API の書籍更新に送ると、`update()` が ISBN の誤りの文言で 422 を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_returns_isbn_error_on_unique_violation(): void
    {
        $book = Book::factory()
            ->create();
        $values = $this->prepareUpdateValues($book);
        // 同時に送られた2回目の更新をテストで起こせないので、データベースに拒まれたときと同じ例外を `BookService` に投げさせる。
        $this->mock(BookService::class)
            ->shouldReceive('update')
            ->andThrow(new UniqueConstraintViolationException('mysql', 'update books', [], new Exception('Duplicate entry')));

        $response = $this->putJson("/api/v1/books/{$book->id}", $values);

        $response->assertUnprocessable();
        $this->assertSame(['このISBNはすでに登録されているため、別のISBNを入力してください。'], $response->json('errors.isbn'));
    }

    /**
     * 確かめの後に選んだジャンルが先に消されたときに、公開 API の書籍更新に送ると、`update()` がジャンルの誤りの文言を入力の誤りとして返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_returns_genres_error_on_foreign_key_violation(): void
    {
        $book = Book::factory()
            ->create();
        $values = $this->prepareUpdateValues($book);
        // 同時に送られたジャンルの削除をテストで起こせないので、外部キーの制約に止められたときと同じ番号の例外を `BookService` に投げさせる。
        $exception = $this->prepareQueryException(1452, 'Cannot add or update a child row: a foreign key constraint fails');
        $this->mock(BookService::class)
            ->shouldReceive('update')
            ->andThrow($exception);

        $response = $this->putJson("/api/v1/books/{$book->id}", $values);

        $response->assertUnprocessable();
        $this->assertSame(['選択したジャンルが見つからないため、選び直してください。'], $response->json('errors.genres'));
    }

    /**
     * ジャンルの削除でも ISBN の重なりでもない理由でデータベースに止められたときに、公開 API の書籍更新に送ると、`update()` が入力の誤りにせずにサーバーのエラーを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_rethrows_other_query_exception(): void
    {
        $book = Book::factory()
            ->create();
        $values = $this->prepareUpdateValues($book);
        // どの例外でもジャンルが見つからないと伝える誤りがあるとテストが落ちるため、外部キーの制約の違反でない例外を投げさせる。
        $exception = $this->prepareQueryException(1213, 'Deadlock found when trying to get lock');
        $this->mock(BookService::class)
            ->shouldReceive('update')
            ->andThrow($exception);

        $response = $this->putJson("/api/v1/books/{$book->id}", $values);

        $response->assertInternalServerError();
    }

    /**
     * タイトルを空にした値を公開 API の書籍更新に送ると、`update()` が書籍を変えずに 422 を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_rejects_invalid_values(): void
    {
        $book = Book::factory()
            ->create();
        $overrides = [
            'title' => '',
        ];
        $values = $this->prepareUpdateValues($book, $overrides);

        $response = $this->putJson("/api/v1/books/{$book->id}", $values);

        $response->assertUnprocessable();
        $this->assertSame($book->title, $book->fresh()->title);
    }

    /**
     * 書籍の番号を公開 API の書籍削除に送ると、`destroy()` が書籍を消して 204 を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_destroy_returns_no_content(): void
    {
        $book = Book::factory()
            ->create();
        // アプリがほかの書籍まで消したらこのテストが失敗するようにするため、消さない書籍を1件用意する。
        $otherBook = Book::factory()
            ->create();

        $response = $this->deleteJson("/api/v1/books/{$book->id}");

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
     * 公開 API の書籍一覧が返した `data` に入った書籍の番号を入った順に返す。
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
     * 送る値が選ぶジャンルを作り、渡した会員を登録者にした公開 API の書籍登録の規則を全部守った値に、渡した値を上書きして返す。
     *
     * @param  User  $owner  `user_id` に番号を入れる会員
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @return array<string, mixed> 公開 API の書籍登録で送る値
     */
    private function prepareStoreValues(User $owner, array $overrides = []): array
    {
        $genre = Genre::factory()
            ->create();
        $values = [
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
            'isbn' => '9784167158057',
            'published_date' => '2026-12-15',
            'genres' => [$genre->id],
            'user_id' => $owner->id,
        ];

        return array_merge($values, $overrides);
    }

    /**
     * 渡した書籍の ISBN と登録者のまま、公開 API の書籍更新の規則を全部守った値に、渡した値を上書きして返す。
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

        return $this->prepareStoreValues($book->user, array_merge($bookOverrides, $overrides));
    }

    /**
     * データベースが書き込みを止めたときの例外を、MySQL のエラー番号を付けて作って返す。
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
}
