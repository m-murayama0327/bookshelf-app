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
     * 登録者には、`update()` が更新を許すことを確かめる。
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
     * 登録者でない会員には、`update()` が更新を許さないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_denies_other_user(): void
    {
        $book = $this->prepareOwnedBook();
        $otherUser = User::factory()->create();
        $policy = new BookPolicy;

        $isAllowed = $policy->update($otherUser, $book);

        $this->assertFalse($isAllowed);
    }

    /**
     * 登録者には、`delete()` が削除を許すことを確かめる。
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
     * 登録者でない会員には、`delete()` が削除を許さないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_delete_denies_other_user(): void
    {
        $book = $this->prepareOwnedBook();
        $otherUser = User::factory()->create();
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
        $owner = User::factory()->create();

        $bookValues = [
            'user_id' => $owner->id,
        ];

        return Book::factory()
            ->create($bookValues);
    }
}
