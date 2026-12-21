<?php

namespace Tests\Unit\App\Models;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 書籍を登録した会員の `books` を読むと、その書籍が返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_books_returns_registered_books(): void
    {
        $user = User::factory()->create();
        // 書籍の番号を会員の番号と違う値にするのは、`books()` が会員の番号と書籍の番号を取り違えて探す誤りを見分けるため。
        $book = Book::factory()->create(['user_id' => $user->id, 'id' => $user->id + 1]);

        $books = $user->books;

        $this->assertSame([$book->id], $books->pluck('id')->all());
    }

    /**
     * ほかの会員だけが書籍を登録しているとき、書籍を登録していない会員の `books` を読むと、書籍が返らないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_books_excludes_other_users_books(): void
    {
        [$user, $owner] = User::factory()->count(2)->create();
        Book::factory()->create(['user_id' => $owner->id]);

        $books = $user->books;

        $this->assertSame([], $books->pluck('id')->all());
    }
}
