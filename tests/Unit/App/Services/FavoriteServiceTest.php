<?php

namespace Tests\Unit\App\Services;

use App\Models\Book;
use App\Models\User;
use App\Services\FavoriteService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Throwable;

class FavoriteServiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * お気に入りがないときに、会員が書籍をお気に入りに足すと、`toggle()` がお気に入りを足して追加したと返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_toggle_adds_favorite(): void
    {
        [$favoritingUser, $book] = $this->prepareFavoritingUserAndBook();
        $service = new FavoriteService;

        $isAdded = $service->toggle($favoritingUser, $book);

        $favorite = [
            'user_id' => $favoritingUser->id,
            'book_id' => $book->id,
        ];
        $this->assertTrue($isAdded);
        $this->assertDatabaseHas('favorites', $favorite);
    }

    /**
     * 会員がお気に入りにした書籍で、その会員がもう一度お気に入りのボタンを押すと、`toggle()` がお気に入りを外して解除したと返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_toggle_removes_favorite(): void
    {
        [$favoritingUser, $book] = $this->prepareFavoritingUserAndBook();
        $favoritingUser->favoriteBooks()
            ->attach($book->id);
        $service = new FavoriteService;

        $isAdded = $service->toggle($favoritingUser, $book);

        $favorite = [
            'user_id' => $favoritingUser->id,
            'book_id' => $book->id,
        ];
        $this->assertFalse($isAdded);
        $this->assertDatabaseMissing('favorites', $favorite);
    }

    /**
     * 会員が別の書籍だけをお気に入りにしているときに、その会員が書籍をお気に入りに足すと、`toggle()` が別の書籍のお気に入りを残したまま足すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_toggle_adds_when_other_book_is_favorite(): void
    {
        [$favoritingUser, $book] = $this->prepareFavoritingUserAndBook();
        $otherBook = Book::factory()
            ->create();
        $favoritingUser->favoriteBooks()
            ->attach($otherBook->id);
        $service = new FavoriteService;

        $isAdded = $service->toggle($favoritingUser, $book);

        $favorite = [
            'user_id' => $favoritingUser->id,
            'book_id' => $book->id,
        ];
        $otherBookFavorite = [
            'user_id' => $favoritingUser->id,
            'book_id' => $otherBook->id,
        ];
        $this->assertTrue($isAdded);
        $this->assertDatabaseHas('favorites', $favorite);
        $this->assertDatabaseHas('favorites', $otherBookFavorite);
    }

    /**
     * ほかの会員だけが同じ書籍をお気に入りにしているときに、会員がその書籍をお気に入りに足すと、`toggle()` がほかの会員のお気に入りを残したまま足すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_toggle_adds_when_other_user_favorites_same_book(): void
    {
        [$favoritingUser, $book] = $this->prepareFavoritingUserAndBook();
        $otherUser = User::factory()
            ->create();
        $otherUser->favoriteBooks()
            ->attach($book->id);
        $service = new FavoriteService;

        $isAdded = $service->toggle($favoritingUser, $book);

        $favorite = [
            'user_id' => $favoritingUser->id,
            'book_id' => $book->id,
        ];
        $otherUserFavorite = [
            'user_id' => $otherUser->id,
            'book_id' => $book->id,
        ];
        $this->assertTrue($isAdded);
        $this->assertDatabaseHas('favorites', $favorite);
        $this->assertDatabaseHas('favorites', $otherUserFavorite);
    }

    /**
     * お気に入りがないと確かめた直後に同じお気に入りが入ったときに、会員が書籍をお気に入りに足すと、`toggle()` が一意の制約の違反を受け止めて追加したと返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_toggle_treats_duplicate_insert_as_added(): void
    {
        [$favoritingUser, $book] = $this->prepareFavoritingUserAndBook();
        $service = new FavoriteService;
        $favorite = [
            'user_id' => $favoritingUser->id,
            'book_id' => $book->id,
        ];
        // 同時に押された2回目のお気に入りをテストで起こせないので、お気に入りの行を書き込む直前に同じ行を1回だけ入れる。
        $insertSameFavoriteOnce = function (string $query) use ($favorite, &$isInserted) {
            if (! $isInserted && str_starts_with($query, 'insert into `favorites`')) {
                $isInserted = true;
                DB::table('favorites')
                    ->insert($favorite);
            }
        };
        DB::beforeExecuting($insertSameFavoriteOnce);

        $error = null;

        try {
            $isAdded = $service->toggle($favoritingUser, $book);
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $favoriteCount = DB::table('favorites')
            ->where('user_id', $favoritingUser->id)
            ->where('book_id', $book->id)
            ->count();
        $this->assertNull($error);
        $this->assertTrue($isAdded);
        $this->assertSame(1, $favoriteCount);
    }

    /**
     * お気に入りがないと確かめた直後に書籍が消されたときに、会員がその書籍をお気に入りに足すと、`toggle()` が外部キーの制約の違反を受け止めずに投げることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_toggle_throws_when_book_is_deleted(): void
    {
        [$favoritingUser, $book] = $this->prepareFavoritingUserAndBook();
        $service = new FavoriteService;
        $exception = null;
        // 同時に送られた書籍の削除をテストで起こせないので、お気に入りの行を書き込む直前に書籍を消す。
        $deleteBookBeforeInsert = function (string $query) use ($book) {
            if (str_starts_with($query, 'insert into `favorites`')) {
                Book::whereKey($book->id)
                    ->delete();
            }
        };
        DB::beforeExecuting($deleteBookBeforeInsert);

        try {
            $service->toggle($favoritingUser, $book);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('foreign key constraint fails', $exception->getMessage());
        $this->assertDatabaseCount('favorites', 0);
    }

    /**
     * お気に入りに足す会員とお気に入りにされる書籍を1件ずつ作って返す。
     *
     * @return array{0: User, 1: Book} お気に入りに足す会員と、お気に入りにされる書籍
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
