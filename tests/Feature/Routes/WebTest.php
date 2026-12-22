<?php

namespace Tests\Feature\Routes;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebTest extends TestCase
{
    use RefreshDatabase;

    /**
     * ログインしていない人がトップを開くと、`index()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_reaches_home(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertViewIs('books.index');
    }

    /**
     * ログインしていない人が書籍一覧を開くと、`index()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_reaches_books_index(): void
    {
        $response = $this->get('/books');

        $response->assertOk();
        $response->assertViewIs('books.index');
    }

    /**
     * 会員が書籍登録の画面を開くと、`create()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_member_reaches_books_create(): void
    {
        $member = User::factory()->create();

        $response = $this->actingAs($member)->get('/books/create');

        $response->assertOk();
        $response->assertViewIs('books.create');
    }

    /**
     * ログインしていない人が書籍登録の画面を開こうとすると、`create()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_books_create(): void
    {
        $response = $this->get('/books/create');

        $response->assertRedirect('/login');
    }

    /**
     * ログインしていない人が書籍詳細の画面を開くと、`show()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_reaches_books_show(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->create(['user_id' => $owner->id]);

        $response = $this->get("/books/{$book->id}");

        $response->assertOk();
        $response->assertViewIs('books.show');
    }
}
