<?php

namespace Tests\Feature\App\Http\Controllers;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use App\Services\BookService;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PDOException;
use Tests\TestCase;

class BookControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 書籍が1ページの件数ちょうどあるときに書籍一覧を開くと、`index()` が全部の書籍を新しい順に平均評価と一緒に渡すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_shows_all_books_when_ten_exist(): void
    {
        // 登録日の順を番号の順と関係のない順にするのは、並べ忘れと番号で並べる誤りを、新しい順に並べたかと見分けるため。
        $booksByDay = collect([3, 10, 1, 7, 5, 9, 2, 8, 4, 6])->mapWithKeys(fn (int $day) => [$day => Book::factory()->create([
            'created_at' => sprintf('2026-12-%02d 10:00:00', $day),
        ])]);
        $ratedBook = $booksByDay[3];
        Review::factory()->create(['book_id' => $ratedBook->id, 'rating' => 3]);
        Review::factory()->create(['book_id' => $ratedBook->id, 'rating' => 4]);
        // ほかの書籍にもレビューを書くのは、ほかの書籍のレビューまで混ぜて平均を出す誤りを見分けるため。
        Review::factory()->create(['book_id' => $booksByDay[10]->id, 'rating' => 5]);

        $response = $this->get('/books');

        $response->assertOk();
        $response->assertViewIs('books.index');
        $shownBooks = $response->viewData('books');
        $this->assertSame(collect(range(10, 1))->map(fn (int $day) => $booksByDay[$day]->id)->all(), $shownBooks->pluck('id')->all());
        // MySQL は平均を小数の文字列（`3.5000`）で返すので、型をそろえずに値で比べる。
        $this->assertEquals(3.5, $shownBooks->firstWhere('id', $ratedBook->id)->reviews_avg_rating);
    }

    /**
     * 書籍が1ページの件数より1冊多いときに書籍一覧を開くと、`index()` がいちばん古い書籍を1ページ目から外すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_shows_ten_books_when_eleven_exist(): void
    {
        // いちばん古い書籍を途中で作るのは、並べ忘れか番号で並べる誤りのときに、いちばん古い書籍が1ページ目に入るようにするため。
        $booksByDay = collect([3, 10, 11, 7, 5, 9, 1, 2, 8, 4, 6])->mapWithKeys(fn (int $day) => [$day => Book::factory()->create([
            'created_at' => sprintf('2026-12-%02d 10:00:00', $day),
        ])]);
        $oldestBook = $booksByDay[1];

        $response = $this->get('/books');

        $response->assertOk();
        $response->assertViewIs('books.index');
        $shownBooks = $response->viewData('books');
        $this->assertCount(10, $shownBooks);
        $this->assertNotContains($oldestBook->id, $shownBooks->pluck('id')->all());
    }

    /**
     * 会員が書籍登録の画面を開くと、`create()` が全部のジャンルを画面に渡すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_form_with_genres(): void
    {
        $member = User::factory()->create();
        $genres = Genre::factory()->count(2)->create();
        DB::enableQueryLog();

        $response = $this->actingAs($member)->get('/books/create');
        $queries = DB::getQueryLog();

        $response->assertOk();
        $response->assertViewIs('books.create');
        $this->assertSame($genres->pluck('id')->all(), $response->viewData('genres')->pluck('id')->all());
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
        $owner = User::factory()->create();
        $values = $this->prepareValues();

        $response = $this->actingAs($owner)->post('/books', $values);

        $this->assertDatabaseCount('books', 1);
        $book = Book::first();
        $response->assertStatus(302);
        $response->assertRedirect("/books/{$book->id}");
        $this->assertSame($owner->id, $book->user_id);
        $response->assertSessionHas('success', '書籍を登録しました。');
    }

    /**
     * 会員がタイトルを空にして登録すると、`store()` が書籍を作らないまま書籍登録の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_rejects_invalid_values(): void
    {
        $member = User::factory()->create();
        $values = $this->prepareValues(['title' => '']);

        $response = $this->actingAs($member)->from('/books/create')->post('/books', $values);

        $response->assertStatus(302);
        $response->assertRedirect('/books/create');
        $this->assertDatabaseCount('books', 0);
    }

    /**
     * 同時に登録された同じ ISBN の書籍にデータベースで拒まれると、`store()` が ISBN の欄の誤りにして書籍登録の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_returns_isbn_error_on_unique_violation(): void
    {
        $member = User::factory()->create();
        $values = $this->prepareValues();
        // 同時に送られた2回目の登録をテストで起こせないので、データベースに拒まれたときと同じ例外を `BookService` に投げさせる。
        $this->mock(BookService::class)
            ->shouldReceive('create')
            ->andThrow(new UniqueConstraintViolationException('mysql', 'insert into books', [], new Exception('Duplicate entry')));

        $response = $this->actingAs($member)->from('/books/create')->post('/books', $values);

        $response->assertRedirect('/books/create');
        $response->assertSessionHasErrors(['isbn' => 'このISBNはすでに登録されているため、別のISBNを入力してください。']);
    }

    /**
     * 確かめの後に選んだジャンルが先に消されたときに、会員が書籍を登録すると、`store()` がジャンルの欄の誤りにして書籍登録の画面に戻すことを確かめる。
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
        // どの例外でもジャンルが見つからないと伝える誤りがあるとテストが落ちるため、外部キーの制約の違反でない例外を投げさせる。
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
     * 書籍詳細の画面を開くと、`show()` が書籍をジャンル、レビュー、いいねと一緒に渡すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_show_passes_book_with_genres_reviews_and_likes(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->create(['user_id' => $owner->id]);
        $genre = Genre::factory()->create();
        $book->genres()->attach($genre);
        // レビューを2件にするのは、2件以上をまとめて読んだときだけ止まる遅延読み込みで、レビューの会員といいねの読み忘れを見つけるため。
        [$likedReview, $otherReview] = Review::factory()->count(2)->create(['book_id' => $book->id]);
        $likedReview->likedByUsers()->attach(User::factory()->create());

        $response = $this->get("/books/{$book->id}");

        $response->assertOk();
        $response->assertViewIs('books.show');
        $shownBook = $response->viewData('book');
        $this->assertSame($book->id, $shownBook->id);
        $this->assertSame([$genre->id], $shownBook->genres->pluck('id')->all());
        $this->assertSame([$likedReview->id, $otherReview->id], $shownBook->reviews->pluck('id')->all());
        $this->assertSame(1, $shownBook->reviews->firstWhere('id', $likedReview->id)->likedByUsers->count());
    }

    /**
     * 登録者が書籍編集の画面を開くと、`edit()` が書籍と全部のジャンルを画面に渡すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_edit_shows_form_to_owner(): void
    {
        $book = $this->prepareOwnedBook();
        $genres = Genre::factory()->count(2)->create();
        DB::enableQueryLog();

        $response = $this->actingAs($book->user)->get("/books/{$book->id}/edit");
        $queries = DB::getQueryLog();

        $response->assertOk();
        $response->assertViewIs('books.edit');
        $this->assertSame($book->id, $response->viewData('book')->id);
        $this->assertSame($genres->pluck('id')->all(), $response->viewData('genres')->pluck('id')->all());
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
        $otherUser = User::factory()->create();

        $response = $this->actingAs($otherUser)->get("/books/{$book->id}/edit");

        $response->assertForbidden();
    }

    /**
     * 登録者が書籍を更新すると、`update()` が成功の文言と一緒に書籍詳細の画面に移すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_redirects_owner_to_book(): void
    {
        [$book, $values] = $this->prepareBookAndValues(['title' => '坊っちゃん']);

        $response = $this->actingAs($book->user)->put("/books/{$book->id}", $values);

        $response->assertStatus(302);
        $response->assertRedirect("/books/{$book->id}");
        $response->assertSessionHas('success', '書籍を更新しました。');
    }

    /**
     * 登録者でない会員が書籍を更新しようとすると、`update()` が書籍を変えないまま更新を拒むことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_forbids_other_user(): void
    {
        [$book, $values] = $this->prepareBookAndValues(['title' => '坊っちゃん']);
        $otherUser = User::factory()->create();

        $response = $this->actingAs($otherUser)->put("/books/{$book->id}", $values);

        $response->assertForbidden();
        $this->assertDatabaseHas('books', ['id' => $book->id, 'title' => $book->title]);
    }

    /**
     * 登録者がタイトルを空にして更新すると、`update()` が書籍を変えないまま書籍編集の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_rejects_invalid_values(): void
    {
        [$book, $values] = $this->prepareBookAndValues(['title' => '']);

        $response = $this->actingAs($book->user)->from("/books/{$book->id}/edit")->put("/books/{$book->id}", $values);

        $response->assertStatus(302);
        $response->assertRedirect("/books/{$book->id}/edit");
        $this->assertDatabaseHas('books', ['id' => $book->id, 'title' => $book->title]);
    }

    /**
     * 同時に登録された同じ ISBN の書籍にデータベースで拒まれると、`update()` が ISBN の欄の誤りにして書籍編集の画面に戻すことを確かめる。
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

        $response = $this->actingAs($book->user)->from("/books/{$book->id}/edit")->put("/books/{$book->id}", $values);

        $response->assertRedirect("/books/{$book->id}/edit");
        $response->assertSessionHasErrors(['isbn' => 'このISBNはすでに登録されているため、別のISBNを入力してください。']);
    }

    /**
     * 確かめの後に選んだジャンルが先に消されたときに、登録者が書籍を更新すると、`update()` がジャンルの欄の誤りにして書籍編集の画面に戻すことを確かめる。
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
        // どの例外でもジャンルが見つからないと伝える誤りがあるとテストが落ちるため、外部キーの制約の違反でない例外を投げさせる。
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
     * 登録者が書籍詳細の画面から書籍を削除すると、`destroy()` が書籍を消して、成功の文言と一緒に書籍一覧に移すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_destroy_redirects_owner_to_index(): void
    {
        $book = $this->prepareBookWithGenre();
        // アプリがほかの書籍まで消したらこのテストが失敗するようにするため、消さない書籍を1件用意する。
        $otherBook = Book::factory()
            ->create();

        $response = $this->actingAs($book->user)->from("/books/{$book->id}")->delete("/books/{$book->id}");

        $response->assertStatus(302);
        $response->assertRedirect('/books');
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
        $remainingBook = [
            'id' => $otherBook->id,
        ];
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
        $otherUser = User::factory()->create();

        $response = $this->actingAs($otherUser)->delete("/books/{$book->id}");

        $response->assertForbidden();
        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }

    /**
     * 送る値が選ぶジャンルを作り、書籍の入力の規則を全部守った値に、渡した値を上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @param  bool  $hasSelectedGenre  送る値が選ぶジャンルを作るか
     * @return array<string, mixed> 書籍の登録で送る値
     */
    private function prepareValues(array $overrides = [], bool $hasSelectedGenre = true): array
    {
        // テストごとにどの項目も止まらない状態から1つだけ変えて試せるように、送る値が選ぶジャンルも値と一緒にここで作る。
        if ($hasSelectedGenre) {
            Genre::factory()->create(['id' => 1]);
        }

        return array_merge([
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
            'isbn' => '9784167158057',
            'published_date' => '2026-12-15',
            'genres' => [1],
        ], $overrides);
    }

    /**
     * 会員を1人作り、その会員が登録した書籍を作って返す。
     *
     * @return Book 作った書籍
     */
    private function prepareOwnedBook(): Book
    {
        $owner = User::factory()->create();

        return Book::factory()->create(['user_id' => $owner->id]);
    }

    /**
     * 更新する書籍と、その書籍の更新で送る値を作って返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @return array{0: Book, 1: array<string, mixed>} 更新する書籍と、書籍の更新で送る値
     */
    private function prepareBookAndValues(array $overrides = []): array
    {
        $book = $this->prepareOwnedBook();

        return [$book, $this->prepareValues($overrides + ['isbn' => $book->isbn])];
    }

    /**
     * 会員が登録し、ジャンルを1つ紐付けた書籍を作って返す。
     *
     * @return Book 作った書籍
     */
    private function prepareBookWithGenre(): Book
    {
        $book = $this->prepareOwnedBook();
        // 紐付いた行があっても書籍を消せるかを試すため、ジャンルを1つ紐付ける。
        $book->genres()->attach(Genre::factory()->create());

        return $book;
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
