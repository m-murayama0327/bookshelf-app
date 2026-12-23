<?php

namespace Tests\Feature\App\Http\Controllers;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 書籍が1件あるときに、会員がその書籍にレビューを投稿すると、`store()` がレビューを作り、成功の文言と一緒に書籍詳細の画面に移すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_redirects_to_book(): void
    {
        $member = User::factory()->create();
        $book = Book::factory()->create();
        $values = $this->prepareValues();

        $response = $this->actingAs($member)->post("/books/{$book->id}/reviews", $values);

        $response->assertStatus(302);
        $response->assertRedirect("/books/{$book->id}");
        $this->assertDatabaseHas('reviews', ['user_id' => $member->id, 'book_id' => $book->id, 'rating' => 4, 'comment' => '面白かった']);
        $response->assertSessionHas('success', 'レビューを投稿しました。');
    }

    /**
     * 会員が★3 のレビューを書いた書籍があるときに、その会員がその書籍に★5 のレビューを投稿すると、`store()` が2件目を作らないまま評価の欄の誤りにして書籍詳細の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_rejects_second_review_for_same_book(): void
    {
        $review = Review::factory()->create(['rating' => 3]);
        $values = $this->prepareValues(['rating' => 5]);

        $response = $this->actingAs($review->user)->from("/books/{$review->book_id}")->post("/books/{$review->book_id}/reviews", $values);

        $response->assertStatus(302);
        $response->assertRedirect("/books/{$review->book_id}");
        $this->assertSame([3], Review::where('user_id', $review->user_id)->where('book_id', $review->book_id)->pluck('rating')->all());
        $response->assertSessionHasErrors(['rating' => 'すでにこの書籍のレビューを投稿しているため、投稿したレビューを編集してください。']);
    }

    /**
     * 書籍が1件あるときに、会員が評価を空にしてその書籍にレビューを投稿すると、`store()` がレビューを作らないまま書籍詳細の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_rejects_invalid_values(): void
    {
        $member = User::factory()->create();
        $book = Book::factory()->create();
        $values = $this->prepareValues(['rating' => '']);

        $response = $this->actingAs($member)->from("/books/{$book->id}")->post("/books/{$book->id}/reviews", $values);

        $response->assertStatus(302);
        $response->assertRedirect("/books/{$book->id}");
        $this->assertDatabaseCount('reviews', 0);
    }

    /**
     * 書籍を見つけた後にその書籍が消されたときに、会員がその書籍にレビューを投稿すると、`store()` がレビューを作らないまま、書籍一覧から探し直すよう知らせる 404 の画面を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_returns_not_found_on_foreign_key_violation(): void
    {
        $member = User::factory()->create();
        $book = Book::factory()->create();
        $values = $this->prepareValues();
        // 同時に送られた書籍の削除をテストで起こせないので、書籍を見つけた後でレビューを書き込む直前に書籍を消す。
        Review::creating(fn (Review $review) => Book::whereKey($review->book_id)->delete());

        $response = $this->actingAs($member)->post("/books/{$book->id}/reviews", $values);

        $response->assertNotFound();
        $this->assertDatabaseCount('reviews', 0);
        $response->assertSee('ページが見つからないため、書籍一覧から探し直してください。');
    }

    /**
     * 投稿者がレビュー編集の画面を開くと、`edit()` がそのレビューを渡してレビュー編集の画面を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_edit_shows_form_to_owner(): void
    {
        $review = Review::factory()->create();

        $response = $this->actingAs($review->user)->get("/reviews/{$review->id}/edit");

        $response->assertOk();
        $response->assertViewIs('reviews.edit');
        $this->assertSame($review->id, $response->viewData('review')->id);
    }

    /**
     * 投稿者でない会員がレビュー編集の画面を開こうとすると、`edit()` が開くのを拒むことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_edit_forbids_other_user(): void
    {
        $review = Review::factory()->create();
        $otherUser = User::factory()->create();

        $response = $this->actingAs($otherUser)->get("/reviews/{$review->id}/edit");

        $response->assertForbidden();
    }

    /**
     * レビューの入力の規則を全部守った値を作り、渡した値で上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @return array<string, mixed> レビューの投稿で送る値
     */
    private function prepareValues(array $overrides = []): array
    {
        return array_merge([
            'rating' => 4,
            'comment' => '面白かった',
        ], $overrides);
    }
}
