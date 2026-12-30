<?php

namespace Tests\Feature\App\Http\Controllers;

use App\Models\Review;
use App\Models\User;
use App\Services\ReviewLikeService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PDOException;
use Tests\TestCase;

class ReviewLikeControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 会員がいいねしていないレビューのある書籍詳細の画面で、いいねを押すと、`toggle()` が追加の文言と一緒に書籍詳細の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_toggle_adds_like_with_message(): void
    {
        [$liker, $review] = $this->prepareLikerAndReview();

        $response = $this->actingAs($liker)
            ->from("/books/{$review->book_id}")
            ->post("/reviews/{$review->id}/like");

        $response->assertStatus(302);
        $response->assertRedirect("/books/{$review->book_id}");
        $response->assertSessionHas('success', 'いいねを追加しました。');
    }

    /**
     * 会員がいいねしたレビューのある書籍詳細の画面で、いいねを押すと、`toggle()` が解除の文言と一緒に書籍詳細の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_toggle_removes_like_with_message(): void
    {
        [$liker, $review] = $this->prepareLikerAndReview();
        $review->likedByUsers()
            ->attach($liker->id);

        $response = $this->actingAs($liker)
            ->from("/books/{$review->book_id}")
            ->post("/reviews/{$review->id}/like");

        $response->assertStatus(302);
        $response->assertRedirect("/books/{$review->book_id}");
        $response->assertSessionHas('success', 'いいねを解除しました。');
    }

    /**
     * 会員がいいねを押し、保存する前にレビューが消されると、`toggle()` が書籍一覧から探し直すよう知らせるエラーの画面を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_toggle_returns_not_found_on_foreign_key_violation(): void
    {
        [$liker, $review] = $this->prepareLikerAndReview();
        // 同時に送られたレビューの削除をテストで起こせないので、外部キーの制約に止められたときと同じ番号の例外を `ReviewLikeService` に投げさせる。
        $previous = new PDOException('Cannot add or update a child row: a foreign key constraint fails');
        $previous->errorInfo = ['23000', 1452, 'Cannot add or update a child row: a foreign key constraint fails'];
        $this->mock(ReviewLikeService::class)
            ->shouldReceive('toggle')
            ->andThrow(new QueryException('mysql', 'insert into `review_likes`', [], $previous));

        $response = $this->actingAs($liker)
            ->from("/books/{$review->book_id}")
            ->post("/reviews/{$review->id}/like");

        $response->assertNotFound();
        $response->assertSee('ページが見つからないため、書籍一覧から探し直してください。');
    }

    /**
     * レビューの削除ではない理由でデータベースに止められたときに、会員がいいねを押すと、`toggle()` がサーバーのエラーを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_toggle_rethrows_other_query_exception(): void
    {
        [$liker, $review] = $this->prepareLikerAndReview();
        // 404 の画面を返すのはレビューが消されたときだけなので、それ以外のエラー（1213）では 500 になることを確かめる。
        $message = 'Deadlock found when trying to get lock';
        $previous = new PDOException($message);
        $previous->errorInfo = ['40001', 1213, $message];
        $exception = new QueryException('mysql', 'insert into `review_likes`', [], $previous);
        $this->mock(ReviewLikeService::class)
            ->shouldReceive('toggle')
            ->andThrow($exception);

        $response = $this->actingAs($liker)
            ->from("/books/{$review->book_id}")
            ->post("/reviews/{$review->id}/like");

        $response->assertInternalServerError();
    }

    /**
     * いいねを押す会員といいねされるレビューを1件ずつ作って返す。
     *
     * @return array{0: User, 1: Review} いいねを押す会員といいねされるレビュー
     */
    private function prepareLikerAndReview(): array
    {
        $liker = User::factory()
            ->create();
        $review = Review::factory()
            ->create();

        return [$liker, $review];
    }
}
