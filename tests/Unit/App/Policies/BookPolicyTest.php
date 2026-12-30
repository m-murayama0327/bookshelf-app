<?php

namespace Tests\Unit\App\Policies;

use App\Models\Book;
use App\Models\User;
use App\Policies\BookPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookPolicyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 書籍の登録者とその書籍を渡して `update()` を呼ぶと、`true` を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_allows_owner(): void
    {
        $book = $this->prepareOwnedBook();
        $policy = new BookPolicy;

        $isAllowed = $policy->update($book->user, $book);

        $this->assertTrue($isAllowed);
    }

    /**
     * 書籍の登録者でない会員とその書籍を渡して `update()` を呼ぶと、`false` を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_denies_other_user(): void
    {
        $book = $this->prepareOwnedBook();
        $otherUser = User::factory()
            ->create();
        $policy = new BookPolicy;

        $isAllowed = $policy->update($otherUser, $book);

        $this->assertFalse($isAllowed);
    }

    /**
     * 書籍の登録者とその書籍を渡して `delete()` を呼ぶと、`true` を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_delete_allows_owner(): void
    {
        $book = $this->prepareOwnedBook();
        $policy = new BookPolicy;

        $isAllowed = $policy->delete($book->user, $book);

        $this->assertTrue($isAllowed);
    }

    /**
     * 書籍の登録者でない会員とその書籍を渡して `delete()` を呼ぶと、`false` を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_delete_denies_other_user(): void
    {
        $book = $this->prepareOwnedBook();
        $otherUser = User::factory()
            ->create();
        $policy = new BookPolicy;

        $isAllowed = $policy->delete($otherUser, $book);

        $this->assertFalse($isAllowed);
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
}
