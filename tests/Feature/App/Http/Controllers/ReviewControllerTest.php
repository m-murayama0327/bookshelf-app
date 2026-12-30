<?php

namespace Tests\Feature\App\Http\Controllers;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PDOException;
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
        $reviewer = User::factory()
            ->create();
        $book = Book::factory()
            ->create();
        $values = $this->prepareValues();

        $response = $this->actingAs($reviewer)
            ->post("/books/{$book->id}/reviews", $values);

        $expectedReview = [
            'user_id' => $reviewer->id,
            'book_id' => $book->id,
            'rating' => 4,
            'comment' => '面白かった',
        ];
        $response->assertStatus(302);
        $response->assertRedirect("/books/{$book->id}");
        $this->assertDatabaseHas('reviews', $expectedReview);
        $response->assertSessionHas('success', 'レビューを投稿しました。');
    }

    /**
     * 会員がレビューを書いた書籍があるときに、その会員がその書籍にもう一度レビューを投稿すると、`store()` が2件目を作らないまま評価の欄の誤りにして書籍詳細の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_rejects_second_review_for_same_book(): void
    {
        $reviewValues = [
            'rating' => 3,
        ];
        $review = Review::factory()
            ->create($reviewValues);
        $overrides = [
            'rating' => 5,
        ];
        $values = $this->prepareValues($overrides);

        $response = $this->actingAs($review->user)
            ->from("/books/{$review->book_id}")
            ->post("/books/{$review->book_id}/reviews", $values);

        $expectedErrors = [
            'rating' => 'すでにこの書籍のレビューを投稿しているため、投稿したレビューを編集してください。',
        ];
        $savedRatings = Review::where('user_id', $review->user_id)
            ->where('book_id', $review->book_id)
            ->pluck('rating')
            ->all();
        $response->assertStatus(302);
        $response->assertRedirect("/books/{$review->book_id}");
        $this->assertSame([3], $savedRatings);
        $response->assertSessionHasErrors($expectedErrors);
    }

    /**
     * 書籍が1件あるときに、会員が評価を空にしてその書籍にレビューを投稿すると、`store()` がレビューを作らないまま書籍詳細の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_rejects_invalid_values(): void
    {
        $member = User::factory()
            ->create();
        $book = Book::factory()
            ->create();
        $overrides = [
            'rating' => '',
        ];
        $values = $this->prepareValues($overrides);

        $response = $this->actingAs($member)
            ->from("/books/{$book->id}")
            ->post("/books/{$book->id}/reviews", $values);

        $response->assertStatus(302);
        $response->assertRedirect("/books/{$book->id}");
        $this->assertDatabaseCount('reviews', 0);
    }

    /**
     * 会員が書籍にレビューを投稿し、保存する前に書籍が消されると、`store()` がレビューを作らないまま、書籍一覧から探し直すよう知らせるエラーの画面を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_returns_not_found_on_foreign_key_violation(): void
    {
        $member = User::factory()
            ->create();
        $book = Book::factory()
            ->create();
        $values = $this->prepareValues();
        // 同時に送られた書籍の削除をテストで起こせないので、書籍を読み込んだ後、レビューを保存する直前に書籍を消す。
        $deleteBook = fn (Review $review) => Book::whereKey($review->book_id)
            ->delete();
        Review::creating($deleteBook);

        $response = $this->actingAs($member)
            ->post("/books/{$book->id}/reviews", $values);

        $response->assertNotFound();
        $response->assertSee('ページが見つからないため、書籍一覧から探し直してください。');
        $this->assertDatabaseCount('reviews', 0);
    }

    /**
     * 書籍の削除でも2件目のレビューでもない理由でデータベースに止められたときに、会員が書籍にレビューを投稿すると、`store()` がサーバーのエラーを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_rethrows_other_query_exception(): void
    {
        $member = User::factory()
            ->create();
        $book = Book::factory()
            ->create();
        $values = $this->prepareValues();
        // 404 の画面を返すのは書籍が消されたときだけなので、それ以外のエラー（1213）では 500 になることを確かめる。
        $message = 'Deadlock found when trying to get lock';
        $previous = new PDOException($message);
        $previous->errorInfo = ['40001', 1213, $message];
        $exception = new QueryException('mysql', 'insert into `reviews`', [], $previous);
        Review::creating(fn () => throw $exception);

        $response = $this->actingAs($member)
            ->post("/books/{$book->id}/reviews", $values);

        $response->assertInternalServerError();
    }

    /**
     * 投稿者がレビュー編集の画面を開くと、`edit()` がそのレビューを渡してレビュー編集の画面を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_edit_shows_form_to_reviewer(): void
    {
        $review = Review::factory()
            ->create();

        $response = $this->actingAs($review->user)
            ->get("/reviews/{$review->id}/edit");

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
        $review = Review::factory()
            ->create();
        $otherUser = User::factory()
            ->create();

        $response = $this->actingAs($otherUser)
            ->get("/reviews/{$review->id}/edit");

        $response->assertForbidden();
    }

    /**
     * 投稿者がレビューの評価とコメントを変えて更新すると、`update()` がレビューを送った値に変え、成功の文言と一緒に書籍詳細の画面に移すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_redirects_reviewer_to_book(): void
    {
        $reviewValues = [
            'rating' => 3,
            'comment' => '普通だった',
        ];
        $review = Review::factory()
            ->create($reviewValues);
        $values = $this->prepareValues();

        $response = $this->actingAs($review->user)
            ->put("/reviews/{$review->id}", $values);

        $expectedReview = [
            'id' => $review->id,
            'rating' => 4,
            'comment' => '面白かった',
        ];
        $response->assertStatus(302);
        $response->assertRedirect("/books/{$review->book_id}");
        $this->assertDatabaseHas('reviews', $expectedReview);
        $response->assertSessionHas('success', 'レビューを更新しました。');
    }

    /**
     * 投稿者でない会員がレビューを更新しようとすると、`update()` がレビューを変えないまま更新を拒むことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_forbids_other_user(): void
    {
        $reviewValues = [
            'rating' => 3,
        ];
        $review = Review::factory()
            ->create($reviewValues);
        $otherUser = User::factory()
            ->create();
        $values = $this->prepareValues();

        $response = $this->actingAs($otherUser)
            ->put("/reviews/{$review->id}", $values);

        $expectedReview = [
            'id' => $review->id,
            'rating' => 3,
        ];
        $response->assertForbidden();
        $this->assertDatabaseHas('reviews', $expectedReview);
    }

    /**
     * 投稿者が評価を空にして更新すると、`update()` がレビューを変えないままレビュー編集の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_rejects_invalid_values(): void
    {
        $reviewValues = [
            'rating' => 3,
        ];
        $review = Review::factory()
            ->create($reviewValues);
        $overrides = [
            'rating' => '',
        ];
        $values = $this->prepareValues($overrides);

        $response = $this->actingAs($review->user)
            ->from("/reviews/{$review->id}/edit")
            ->put("/reviews/{$review->id}", $values);

        $expectedReview = [
            'id' => $review->id,
            'rating' => 3,
        ];
        $response->assertStatus(302);
        $response->assertRedirect("/reviews/{$review->id}/edit");
        $this->assertDatabaseHas('reviews', $expectedReview);
    }

    /**
     * 投稿者がレビューを削除すると、`destroy()` がレビューを消し、成功の文言と一緒に書籍詳細の画面に移すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_destroy_redirects_reviewer_to_book(): void
    {
        $review = Review::factory()
            ->create();
        // ほかのレビューは消えないことを確かめるため、消さないレビューを1件用意する。
        $otherReview = Review::factory()
            ->create();

        $response = $this->actingAs($review->user)
            ->delete("/reviews/{$review->id}");

        $deletedReview = [
            'id' => $review->id,
        ];
        $remainingReview = [
            'id' => $otherReview->id,
        ];
        $response->assertStatus(302);
        $response->assertRedirect("/books/{$review->book_id}");
        $this->assertDatabaseMissing('reviews', $deletedReview);
        $this->assertDatabaseHas('reviews', $remainingReview);
        $response->assertSessionHas('success', 'レビューを削除しました。');
    }

    /**
     * 投稿者でない会員がレビューを削除しようとすると、`destroy()` がレビューを残したまま削除を拒むことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_destroy_forbids_other_user(): void
    {
        $review = Review::factory()
            ->create();
        $otherUser = User::factory()
            ->create();

        $response = $this->actingAs($otherUser)
            ->delete("/reviews/{$review->id}");

        $remainingReview = [
            'id' => $review->id,
        ];
        $response->assertForbidden();
        $this->assertDatabaseHas('reviews', $remainingReview);
    }

    /**
     * レビューの入力規則を全部守った値を作り、渡した値で上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @return array<string, mixed> レビューの投稿か更新で送る値
     */
    private function prepareValues(array $overrides = []): array
    {
        $values = [
            'rating' => 4,
            'comment' => '面白かった',
        ];

        return array_merge($values, $overrides);
    }
}
