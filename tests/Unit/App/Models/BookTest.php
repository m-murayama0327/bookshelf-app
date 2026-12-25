<?php

namespace Tests\Unit\App\Models;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    /**
     * `new Book()` に `$fillable` の全部のキーの配列を渡すと、どのキーにも渡した値が入ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_fillable_keys_are_mass_assigned(): void
    {
        $values = [
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
            'isbn' => '9784101010014',
            'published_date' => '1905-01-01',
            'description' => '名前のない猫が、人間たちの暮らしを語る小説。',
            'image_url' => 'https://placehold.co/200x300/e2e8f0/475569?text=1',
        ];

        $book = new Book($values);

        $this->assertSame('吾輩は猫である', $book->title);
        $this->assertSame('夏目漱石', $book->author);
        $this->assertSame('9784101010014', $book->isbn);
        $this->assertSame('1905-01-01', $book->published_date);
        $this->assertSame('名前のない猫が、人間たちの暮らしを語る小説。', $book->description);
        $this->assertSame('https://placehold.co/200x300/e2e8f0/475569?text=1', $book->image_url);
    }

    /**
     * `new Book()` に `user_id` のキーの配列を渡しても、`user_id` に値が入らないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_user_id_is_not_mass_assigned(): void
    {
        $values = ['user_id' => 2];

        $book = new Book($values);

        $this->assertNull($book->user_id);
    }

    /**
     * 登録者でない会員もいるとき、書籍の `user` を読むと、書籍を登録した会員が返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_user_returns_registering_user(): void
    {
        // 登録者でない1人目の会員も作るのは、`user()` が登録した会員と違う会員を返す誤りを見分けるため。
        $owner = User::factory()->count(2)->create()->last();
        $book = Book::factory()->create(['user_id' => $owner->id]);

        $registeringUser = $book->user;

        $this->assertSame($owner->id, $registeringUser?->id);
    }

    /**
     * ジャンルを結んだ書籍の `genres` を読むと、結んだジャンルが返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_genres_returns_attached_genres(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->create(['user_id' => $owner->id]);
        // ジャンルの番号を書籍の番号と違う値にするのは、`genres()` が `book_genre` の `book_id` と `genre_id` を取り違える誤りを見分けるため。
        $genre = Genre::factory()->create(['id' => $book->id + 1]);
        DB::table('book_genre')->insert(['book_id' => $book->id, 'genre_id' => $genre->id]);

        $genres = $book->genres;

        $this->assertContainsOnlyInstancesOf(Genre::class, $genres);
        $this->assertSame([$genre->id], $genres->pluck('id')->all());
    }

    /**
     * ジャンルを他の書籍にだけ結んだとき、ジャンルを結んでいない書籍の `genres` を読むと、ジャンルが返らないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_genres_excludes_other_books_genres(): void
    {
        $owner = User::factory()->create();
        [$book, $otherBook] = Book::factory()->count(2)->create(['user_id' => $owner->id]);
        $genre = Genre::factory()->create();
        DB::table('book_genre')->insert(['book_id' => $otherBook->id, 'genre_id' => $genre->id]);

        $genres = $book->genres;

        $this->assertSame([], $genres->pluck('id')->all());
    }

    /**
     * レビューを書いた書籍の `reviews` を読むと、書いたレビューが返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_reviews_returns_book_reviews(): void
    {
        $owner = User::factory()->create();
        // 書籍の番号を会員の番号と違う値にするのは、`reviews()` が書籍の番号と会員の番号を取り違えて探す誤りを見分けるため。
        $book = Book::factory()->create(['user_id' => $owner->id, 'id' => $owner->id + 1]);
        $review = Review::factory()->create(['user_id' => $owner->id, 'book_id' => $book->id]);

        $reviews = $book->reviews;

        $this->assertContainsOnlyInstancesOf(Review::class, $reviews);
        $this->assertSame([$review->id], $reviews->pluck('id')->all());
    }

    /**
     * レビューを他の書籍にだけ書いたとき、レビューのない書籍の `reviews` を読むと、レビューが返らないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_reviews_excludes_other_books_reviews(): void
    {
        $owner = User::factory()->create();
        [$book, $otherBook] = Book::factory()->count(2)->create(['user_id' => $owner->id]);
        Review::factory()->create(['user_id' => $owner->id, 'book_id' => $otherBook->id]);

        $reviews = $book->reviews;

        $this->assertSame([], $reviews->pluck('id')->all());
    }

    /**
     * 登録日時の違う書籍を `latestFirst()` で読むと、新しい書籍が先に並ぶことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_latest_first_orders_by_newer_created_at(): void
    {
        $owner = User::factory()->create();
        // 登録日時の順を番号の順と関係のない順にするのは、並べ忘れと番号で並べる誤りを、登録日時で並べたかと見分けるため。
        $middleBook = Book::factory()->create(['user_id' => $owner->id, 'created_at' => '2026-12-02 10:00:00']);
        $newestBook = Book::factory()->create(['user_id' => $owner->id, 'created_at' => '2026-12-03 10:00:00']);
        $oldestBook = Book::factory()->create(['user_id' => $owner->id, 'created_at' => '2026-12-01 10:00:00']);

        $books = Book::latestFirst()->get();

        $this->assertSame([$newestBook->id, $middleBook->id, $oldestBook->id], $books->pluck('id')->all());
    }

    /**
     * 登録日時の同じ2冊を `latestFirst()` で読むと、番号の大きい書籍が先に並ぶことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_latest_first_orders_by_larger_id_on_same_created_at(): void
    {
        $owner = User::factory()->create();
        [$smallerIdBook, $largerIdBook] = Book::factory()->count(2)->create([
            'user_id' => $owner->id,
            'created_at' => '2026-12-01 10:00:00',
        ]);

        $books = Book::latestFirst()->get();

        $this->assertSame([$largerIdBook->id, $smallerIdBook->id], $books->pluck('id')->all());
    }

    /**
     * 評価の違うレビューが1件ずつある2冊を `ranked()` で読むと、2冊に平均評価と件数が付き、平均評価の高い書籍が先に並ぶことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_ranked_orders_books_with_reviews_by_higher_average_rating(): void
    {
        // 平均評価の高い書籍を後に作って番号を大きくするのは、並べ忘れたときや番号の小さい順に並べたときに、平均評価の低い書籍が先に来てテストが落ちるようにするため。
        [$lowerRatedBook, $higherRatedBook] = $this->prepareRatedBooks([2, 4]);

        $books = Book::ranked()
            ->get();

        $expectedBookIds = [$higherRatedBook->id, $lowerRatedBook->id];
        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame($expectedBookIds, $bookIds);
        $toFloat = fn ($rating) => (float) $rating;
        $averageRatings = $books->pluck('reviews_avg_rating')
            ->map($toFloat)
            ->all();
        $this->assertSame([4.0, 2.0], $averageRatings);
        $reviewCounts = $books->pluck('reviews_count')
            ->all();
        $this->assertSame([1, 1], $reviewCounts);
    }

    /**
     * レビューのない書籍を `ranked()` で読むと、その書籍が返らないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_ranked_excludes_books_without_reviews(): void
    {
        // レビューのない書籍だけを作るのは、`ranked()` がレビューのない書籍を返す誤りがあるとテストが落ちるようにするため。
        $this->prepareRatedBooks([null]);

        $books = Book::ranked()
            ->get();

        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame([], $bookIds);
    }

    /**
     * 平均評価の同じ2冊を `ranked()` で読むと、番号の小さい書籍が先に並ぶことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_ranked_orders_by_smaller_id_on_same_rating(): void
    {
        [$smallerIdBook, $largerIdBook] = $this->prepareRatedBooks([3, 3]);

        $books = Book::ranked()
            ->get();

        $expectedBookIds = [$smallerIdBook->id, $largerIdBook->id];
        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame($expectedBookIds, $bookIds);
    }

    /**
     * 渡した評価ごとに書籍を作り、評価が数のときはその評価のレビューを1件付けて、作った順に返す。
     *
     * @param  array<int, int|null>  $ratings  書籍ごとのレビューの評価で、null はレビューを付けない書籍
     * @return array<int, Book> 作った書籍
     */
    private function prepareRatedBooks(array $ratings): array
    {
        $createRatedBook = function (?int $rating) {
            $book = Book::factory()
                ->create();
            if ($rating !== null) {
                $review = [
                    'book_id' => $book->id,
                    'rating' => $rating,
                ];
                Review::factory()
                    ->create($review);
            }

            return $book;
        };

        return array_map($createRatedBook, $ratings);
    }
}
