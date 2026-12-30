<?php

namespace Tests\Unit\Database\Migrations;

use App\Models\Review;
use App\Models\User;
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
        [$row, $otherUser, $otherReview] = $this->prepareRow();
        $error = null;

        try {
            DB::table('review_likes')
                ->insert($row);
            User::where('id', $otherUser->id)
                ->delete();
            Review::where('id', $otherReview->id)
                ->delete();
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $deletedUser = [
            'id' => $otherUser->id,
        ];
        $deletedReview = [
            'id' => $otherReview->id,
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
        [$row] = $this->prepareRow();
        DB::table('review_likes')
            ->insert($row);
        $error = null;

        try {
            Review::where('id', $row['review_id'])
                ->delete();
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $deletedLike = [
            'review_id' => $row['review_id'],
        ];
        $deletedReview = [
            'id' => $row['review_id'],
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
        [$row] = $this->prepareRow();
        $row['user_id'] = User::max('id') + 1;
        $exception = null;

        try {
            DB::table('review_likes')
                ->insert($row);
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
        [$row] = $this->prepareRow();
        $row['review_id'] = Review::max('id') + 1;
        $exception = null;

        try {
            DB::table('review_likes')
                ->insert($row);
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
        [$row] = $this->prepareRow();
        DB::table('review_likes')
            ->insert($row);
        $exception = null;

        try {
            DB::table('review_likes')
                ->insert($row);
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
        [$row] = $this->prepareRow();
        DB::table('review_likes')
            ->insert($row);
        $exception = null;

        try {
            User::where('id', $row['user_id'])
                ->delete();
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $remainingUser = [
            'id' => $row['user_id'],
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
        $overrides = [
            'user_id' => null,
        ];
        [$row] = $this->prepareRow($overrides);
        $exception = null;

        try {
            DB::table('review_likes')
                ->insert($row);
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
        $overrides = [
            'review_id' => null,
        ];
        [$row] = $this->prepareRow($overrides);
        $exception = null;

        try {
            DB::table('review_likes')
                ->insert($row);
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
        // 消したテーブルは `RefreshDatabase` では元に戻らないため、テストの後にテーブルを作り直す。
        $recreateTable = fn () => $migration->up();
        $this->beforeApplicationDestroyed($recreateTable);

        $migration->down();

        $this->assertFalse(Schema::hasTable('review_likes'));
    }

    /**
     * 会員とレビューを2件ずつ作り、1件目の番号で `review_likes` の1行の値を用意し、渡した値で上書きして、2件目の会員とレビューと一緒に返す。
     *
     * @param  array<string, mixed>  $overrides  決まりを全部守った1行から変えるカラムと値の組
     * @return array{0: array<string, mixed>, 1: User, 2: Review} `review_likes` に入れる1行の値、いいねしていない会員、いいねされていないレビュー
     */
    private function prepareRow(array $overrides = []): array
    {
        [$liker, $otherUser] = User::factory()
            ->count(2)
            ->create();
        // いいねのある会員は消せないことを確かめるため、レビューはほかの会員のものにする。
        // いいねした会員のレビューにすると、レビューの外部キーでも会員を消せなくなり、いいねの外部キーが働いているかを確かめられない。
        [$review, $otherReview] = Review::factory()
            ->count(2)
            ->create();
        $validValues = [
            'user_id' => $liker->id,
            'review_id' => $review->id,
        ];
        $row = array_merge($validValues, $overrides);

        return [$row, $otherUser, $otherReview];
    }
}
