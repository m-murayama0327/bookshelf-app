<?php

namespace Tests\Feature\App\Http\Controllers;

use App\Models\Book;
use App\Models\User;
use App\Services\FavoriteService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use PDOException;
use Tests\TestCase;

class FavoriteControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 自分のお気に入りが1ページの件数ちょうどあるときに、会員がお気に入り一覧を開くと、`index()` が全部のお気に入りの書籍をお気に入りに足した新しい順に渡すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_shows_all_favorites_when_ten_exist(): void
    {
        $favoritingUser = User::factory()
            ->create();
        $booksByDay = $this->prepareFavoriteBooksByDay($favoritingUser);

        $response = $this->actingAs($favoritingUser)
            ->get('/favorites');

        $response->assertOk();
        $response->assertViewIs('favorites.index');
        $expectedBookIds = $booksByDay->sortKeysDesc()
            ->pluck('id')
            ->all();
        $shownBookIds = $response->viewData('books')
            ->pluck('id')
            ->all();
        $this->assertSame($expectedBookIds, $shownBookIds);
    }

    /**
     * 自分のお気に入りが1ページの件数より1件多いときに、会員がお気に入り一覧を開くと、`index()` がいちばん古く足した書籍を1ページ目から外すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_shows_ten_favorites_when_eleven_exist(): void
    {
        $favoritingUser = User::factory()
            ->create();
        $booksByDay = $this->prepareFavoriteBooksByDay($favoritingUser, 11);
        $oldestBook = $booksByDay[1];

        $response = $this->actingAs($favoritingUser)
            ->get('/favorites');

        $response->assertOk();
        $response->assertViewIs('favorites.index');
        $shownBooks = $response->viewData('books');
        $this->assertCount(10, $shownBooks);
        $shownBookIds = $shownBooks->pluck('id')
            ->all();
        $this->assertNotContains($oldestBook->id, $shownBookIds);
    }

    /**
     * ほかの会員だけが書籍をお気に入りにしているときに、会員がお気に入り一覧を開くと、`index()` がほかの会員のお気に入りの書籍を渡さないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_excludes_other_users_favorites(): void
    {
        [$member, $favoritingUser] = User::factory()
            ->count(2)
            ->create();
        $this->prepareFavoriteBooksByDay($favoritingUser);

        $response = $this->actingAs($member)
            ->get('/favorites');

        $response->assertOk();
        $response->assertViewIs('favorites.index');
        $this->assertCount(0, $response->viewData('books'));
    }

    /**
     * 自分のお気に入りの2件を同じ日時に足したときに、会員がお気に入り一覧を開くと、`index()` が2件を書籍の番号の大きい順に渡すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_orders_same_time_by_larger_book_id(): void
    {
        $favoritingUser = User::factory()
            ->create();
        [$smallerIdBook, $largerIdBook] = Book::factory()
            ->count(2)
            ->create();
        // 2件を同じ日時に足すのは、足した日時だけでは順が決まらないときに、`index()` が書籍の番号の大きい順に並べるかを確かめるため。
        $favoriteDate = [
            'created_at' => '2026-12-01 10:00:00',
        ];
        $favoritingUser->favoriteBooks()
            ->attach([$smallerIdBook->id, $largerIdBook->id], $favoriteDate);

        $response = $this->actingAs($favoritingUser)
            ->get('/favorites');

        $response->assertOk();
        $response->assertViewIs('favorites.index');
        $shownBookIds = $response->viewData('books')
            ->pluck('id')
            ->all();
        $this->assertSame([$largerIdBook->id, $smallerIdBook->id], $shownBookIds);
    }

    /**
     * 会員がお気に入りにしていない書籍の詳細の画面で、お気に入りのボタンを押すと、`toggle()` が追加の文言と一緒に書籍詳細の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_toggle_adds_favorite_with_message(): void
    {
        [$favoritingUser, $book] = $this->prepareFavoritingUserAndBook();

        $response = $this->actingAs($favoritingUser)
            ->from("/books/{$book->id}")
            ->post("/books/{$book->id}/favorites");

        $response->assertStatus(302);
        $response->assertRedirect("/books/{$book->id}");
        $response->assertSessionHas('success', 'お気に入りに追加しました。');
    }

    /**
     * 会員がお気に入りにしている書籍の詳細の画面で、お気に入りのボタンを押すと、`toggle()` が削除の文言と一緒に書籍詳細の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_toggle_removes_favorite_with_message(): void
    {
        [$favoritingUser, $book] = $this->prepareFavoritingUserAndBook();
        $favoritingUser->favoriteBooks()
            ->attach($book->id);

        $response = $this->actingAs($favoritingUser)
            ->from("/books/{$book->id}")
            ->post("/books/{$book->id}/favorites");

        $response->assertStatus(302);
        $response->assertRedirect("/books/{$book->id}");
        $response->assertSessionHas('success', 'お気に入りから削除しました。');
    }

    /**
     * 書籍が同時に消されて外部キーの制約に止められたときに、会員がお気に入りのボタンを押すと、`toggle()` が書籍一覧から探し直すよう知らせる 404 の画面を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_toggle_returns_not_found_on_foreign_key_violation(): void
    {
        [$favoritingUser, $book] = $this->prepareFavoritingUserAndBook();
        // 同時に送られた書籍の削除をテストで起こせないので、外部キーの制約に止められたときと同じ番号の例外を `FavoriteService` に投げさせる。
        $previous = new PDOException('Cannot add or update a child row: a foreign key constraint fails');
        $previous->errorInfo = ['23000', 1452, 'Cannot add or update a child row: a foreign key constraint fails'];
        $this->mock(FavoriteService::class)
            ->shouldReceive('toggle')
            ->andThrow(new QueryException('mysql', 'insert into `favorites`', [], $previous));

        $response = $this->actingAs($favoritingUser)
            ->from("/books/{$book->id}")
            ->post("/books/{$book->id}/favorites");

        $response->assertNotFound();
        $response->assertSee('ページが見つからないため、書籍一覧から探し直してください。');
    }

    /**
     * 書籍の削除ではない理由でデータベースに止められたときに、会員がお気に入りのボタンを押すと、`toggle()` がサーバーのエラーを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_toggle_rethrows_other_query_exception(): void
    {
        [$favoritingUser, $book] = $this->prepareFavoritingUserAndBook();
        // どの例外でも 404 の画面を返す誤りがあるとテストが落ちるため、外部キーの制約の違反でない例外を投げさせる。
        $message = 'Deadlock found when trying to get lock';
        $previous = new PDOException($message);
        $previous->errorInfo = ['40001', 1213, $message];
        $exception = new QueryException('mysql', 'insert into `favorites`', [], $previous);
        $this->mock(FavoriteService::class)
            ->shouldReceive('toggle')
            ->andThrow($exception);

        $response = $this->actingAs($favoritingUser)
            ->from("/books/{$book->id}")
            ->post("/books/{$book->id}/favorites");

        $response->assertInternalServerError();
    }

    /**
     * 書籍を作って足した日を変えながら会員のお気に入りに足し、足した日を鍵にした書籍を返す。
     *
     * @param  User  $favoritingUser  書籍をお気に入りに足す会員
     * @param  int  $bookCount  お気に入りに足す書籍の件数
     * @return Collection<int, Book> お気に入りに足した書籍（足した日を鍵にする）
     */
    private function prepareFavoriteBooksByDay(User $favoritingUser, int $bookCount = 10): Collection
    {
        // 足した日の順を書籍の番号の順と関係のない順にするのは、`index()` が番号の順に並べたときや並べ忘れたときに、足した新しい順と違う並びになるようにするため。
        // いちばん古い12月1日を途中に置くのは、`index()` が番号の大きい順か小さい順に並べたときに、どちらでも12月1日の書籍が1ページ目に入るようにするため。
        $books = Book::factory()
            ->count($bookCount)
            ->create();
        $booksByDay = collect([3, 10, 11, 7, 5, 9, 1, 2, 8, 4, 6])->take($bookCount)
            ->combine($books);
        $addFavoriteOnDay = function (Book $book, int $day) use ($favoritingUser) {
            $favoriteDate = [
                'created_at' => sprintf('2026-12-%02d 10:00:00', $day),
            ];
            $favoritingUser->favoriteBooks()
                ->attach($book->id, $favoriteDate);
        };
        $booksByDay->each($addFavoriteOnDay);

        return $booksByDay;
    }

    /**
     * お気に入りのボタンを押す会員とお気に入りにされる書籍を1件ずつ作って返す。
     *
     * @return array{0: User, 1: Book} お気に入りのボタンを押す会員と、お気に入りにされる書籍
     */
    private function prepareFavoritingUserAndBook(): array
    {
        $favoritingUser = User::factory()
            ->create();
        $book = Book::factory()
            ->create();

        return [$favoritingUser, $book];
    }
}
