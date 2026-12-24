<?php

namespace Tests\Feature\App\Http\Controllers;

use App\Models\Book;
use App\Models\User;
use App\Services\FavoriteService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PDOException;
use Tests\TestCase;

class FavoriteControllerTest extends TestCase
{
    use RefreshDatabase;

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
