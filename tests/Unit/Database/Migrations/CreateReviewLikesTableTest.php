<?php

namespace Tests\Unit\Database\Migrations;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Throwable;

class CreateReviewLikesTableTest extends TestCase
{
    use RefreshDatabase;

    /**
     * テーブルの決まりを全部守った行が入り、`review_likes` の行のない会員とレビューは消せることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_base_values_are_accepted(): void
    {
        [$users, $reviews] = $this->createUsersAndReviews();
        $row = ['user_id' => $users[0]->id, 'review_id' => $reviews[0]->id];
        $error = null;

        try {
            DB::table('review_likes')->insert($row);
            User::where('id', $users[1]->id)->delete();
            Review::where('id', $reviews[1]->id)->delete();
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $deletedUser = [
            'id' => $users[1]->id,
        ];
        $deletedReview = [
            'id' => $reviews[1]->id,
        ];
        $likeCount = DB::table('review_likes')
            ->count();
        $this->assertNull($error);
        $this->assertDatabaseMissing('users', $deletedUser);
        $this->assertDatabaseMissing('reviews', $deletedReview);
        $this->assertSame(1, $likeCount);
        $this->assertDatabaseHas('review_likes', $row);
    }

    /**
     * レビューを消すと、そのレビューを指す `review_likes` の行も一緒に消えることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_review_likes_are_deleted_with_review(): void
    {
        [$users, $reviews] = $this->createUsersAndReviews();
        $row = [
            'user_id' => $users[0]->id,
            'review_id' => $reviews[0]->id,
        ];
        DB::table('review_likes')
            ->insert($row);
        $error = null;

        try {
            Review::where('id', $reviews[0]->id)->delete();
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $deletedLike = [
            'review_id' => $reviews[0]->id,
        ];
        $deletedReview = [
            'id' => $reviews[0]->id,
        ];
        $this->assertNull($error);
        $this->assertDatabaseMissing('review_likes', $deletedLike);
        $this->assertDatabaseMissing('reviews', $deletedReview);
    }

    /**
     * `users` にない会員の番号の行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_missing_user_is_rejected(): void
    {
        [, $reviews] = $this->createUsersAndReviews();
        $row = ['user_id' => User::max('id') + 1, 'review_id' => $reviews[0]->id];
        $exception = null;

        try {
            DB::table('review_likes')->insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $likeCount = DB::table('review_likes')
            ->count();
        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('foreign key constraint fails', $exception->getMessage());
        $this->assertSame(0, $likeCount);
    }

    /**
     * `reviews` にないレビューの番号の行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_missing_review_is_rejected(): void
    {
        [$users] = $this->createUsersAndReviews();
        $row = ['user_id' => $users[0]->id, 'review_id' => Review::max('id') + 1];
        $exception = null;

        try {
            DB::table('review_likes')->insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $likeCount = DB::table('review_likes')
            ->count();
        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('foreign key constraint fails', $exception->getMessage());
        $this->assertSame(0, $likeCount);
    }

    /**
     * ほかの行と同じ `user_id` と `review_id` の組の行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_duplicate_user_review_pair_is_rejected(): void
    {
        [$users, $reviews] = $this->createUsersAndReviews();
        $row = ['user_id' => $users[0]->id, 'review_id' => $reviews[0]->id];
        DB::table('review_likes')->insert($row);
        $exception = null;

        try {
            DB::table('review_likes')->insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $likeCount = DB::table('review_likes')
            ->count();
        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('Duplicate entry', $exception->getMessage());
        $this->assertSame(1, $likeCount);
    }

    /**
     * いいねのある会員は、消そうとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_user_with_review_likes_cannot_be_deleted(): void
    {
        [$liker, $owner] = User::factory()->count(2)->create();
        // 書籍とレビューを2件目の会員のものにするのは、書籍とレビューの `user_id` の外部キーではなく、`review_likes` の `user_id` の外部キーで止まることを見分けるため。
        $bookValues = [
            'user_id' => $owner->id,
        ];
        $book = Book::factory()
            ->create($bookValues);
        $reviewValues = [
            'user_id' => $owner->id,
            'book_id' => $book->id,
        ];
        $review = Review::factory()
            ->create($reviewValues);
        $row = ['user_id' => $liker->id, 'review_id' => $review->id];
        DB::table('review_likes')->insert($row);
        $exception = null;

        try {
            User::where('id', $liker->id)->delete();
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $remainingUser = [
            'id' => $liker->id,
        ];
        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('foreign key constraint fails', $exception->getMessage());
        $this->assertDatabaseHas('users', $remainingUser);
        $this->assertDatabaseHas('review_likes', $row);
    }

    /**
     * `user_id` を空にした行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_null_user_id_is_rejected(): void
    {
        [, $reviews] = $this->createUsersAndReviews();
        $row = ['user_id' => null, 'review_id' => $reviews[0]->id];
        $exception = null;

        try {
            DB::table('review_likes')->insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $likeCount = DB::table('review_likes')
            ->count();
        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString("Column 'user_id' cannot be null", $exception->getMessage());
        $this->assertSame(0, $likeCount);
    }

    /**
     * `review_id` を空にした行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_null_review_id_is_rejected(): void
    {
        [$users] = $this->createUsersAndReviews();
        $row = ['user_id' => $users[0]->id, 'review_id' => null];
        $exception = null;

        try {
            DB::table('review_likes')->insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $likeCount = DB::table('review_likes')
            ->count();
        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString("Column 'review_id' cannot be null", $exception->getMessage());
        $this->assertSame(0, $likeCount);
    }

    /**
     * `down()` を呼ぶと、`review_likes` のテーブルがなくなることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_down_drops_table(): void
    {
        $migration = require database_path('migrations/2026_12_22_011448_create_review_likes_table.php');
        // 消したテーブルはテストの後に自動では戻らないため、テストの後にテーブルを作り直す。
        $recreateTable = function () use ($migration) {
            $migration->up();
        };
        $this->beforeApplicationDestroyed($recreateTable);

        $migration->down();

        $this->assertFalse(Schema::hasTable('review_likes'));
    }

    /**
     * 会員を2件入れ、1件目の会員の書籍を2件と、その2件の書籍への1件目の会員のレビューを1件ずつ入れて返す。
     *
     * @return array{0: Collection<int, User>, 1: Collection<int, Review>} 入れた2件の会員と2件のレビュー
     */
    private function createUsersAndReviews(): array
    {
        $users = User::factory()->count(2)->create();
        $bookValues = [
            'user_id' => $users[0]->id,
        ];
        $books = Book::factory()
            ->count(2)
            ->create($bookValues);
        $createReview = function (Book $book) use ($users) {
            $reviewValues = [
                'user_id' => $users[0]->id,
                'book_id' => $book->id,
            ];

            return Review::factory()
                ->create($reviewValues);
        };
        $createdReviews = $books->map($createReview)
            ->all();
        $reviews = new Collection($createdReviews);

        return [$users, $reviews];
    }
}
