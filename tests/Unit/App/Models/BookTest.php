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
        $bookValues = [
            'user_id' => $owner->id,
        ];
        $book = Book::factory()
            ->create($bookValues);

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
        $bookValues = [
            'user_id' => $owner->id,
        ];
        $book = Book::factory()
            ->create($bookValues);
        // ジャンルの番号を書籍の番号と違う値にするのは、`genres()` が `book_genre` の `book_id` と `genre_id` を取り違える誤りを見分けるため。
        $createGenre = function (int $gap) use ($book) {
            $genreValues = [
                'id' => $book->id + $gap,
            ];

            return Genre::factory()
                ->create($genreValues);
        };
        [$smallerIdGenre, $largerIdGenre] = collect([1, 2])->map($createGenre);
        $smallerIdBookGenre = [
            'book_id' => $book->id,
            'genre_id' => $smallerIdGenre->id,
        ];
        DB::table('book_genre')
            ->insert($smallerIdBookGenre);
        $largerIdBookGenre = [
            'book_id' => $book->id,
            'genre_id' => $largerIdGenre->id,
        ];
        DB::table('book_genre')
            ->insert($largerIdBookGenre);
        DB::enableQueryLog();

        $genres = $book->genres;
        $queries = DB::getQueryLog();

        $genreIds = $genres->pluck('id')
            ->all();
        $this->assertContainsOnlyInstancesOf(Genre::class, $genres);
        $this->assertSame([$smallerIdGenre->id, $largerIdGenre->id], $genreIds);
        $listQuery = collect($queries)->first(fn (array $query) => str_contains($query['query'], 'from `genres`'));
        $this->assertNotNull($listQuery);
        $this->assertStringEndsWith('order by `id` asc', $listQuery['query']);
    }

    /**
     * ジャンルを他の書籍にだけ結んだとき、ジャンルを結んでいない書籍の `genres` を読むと、ジャンルが返らないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_genres_excludes_other_books_genres(): void
    {
        $owner = User::factory()->create();
        $bookValues = [
            'user_id' => $owner->id,
        ];
        [$book, $otherBook] = Book::factory()
            ->count(2)
            ->create($bookValues);
        $genre = Genre::factory()->create();
        $bookGenre = [
            'book_id' => $otherBook->id,
            'genre_id' => $genre->id,
        ];
        DB::table('book_genre')
            ->insert($bookGenre);

        $genres = $book->genres;

        $genreIds = $genres->pluck('id')
            ->all();
        $this->assertSame([], $genreIds);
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
        $bookValues = [
            'user_id' => $owner->id,
            'id' => $owner->id + 1,
        ];
        $book = Book::factory()
            ->create($bookValues);
        $otherReviewer = User::factory()->create();
        $smallerIdReviewValues = [
            'user_id' => $owner->id,
            'book_id' => $book->id,
        ];
        $smallerIdReview = Review::factory()
            ->create($smallerIdReviewValues);
        $largerIdReviewValues = [
            'user_id' => $otherReviewer->id,
            'book_id' => $book->id,
        ];
        $largerIdReview = Review::factory()
            ->create($largerIdReviewValues);
        DB::enableQueryLog();

        $reviews = $book->reviews;
        $queries = DB::getQueryLog();

        $reviewIds = $reviews->pluck('id')
            ->all();
        $this->assertContainsOnlyInstancesOf(Review::class, $reviews);
        $this->assertSame([$smallerIdReview->id, $largerIdReview->id], $reviewIds);
        $listQuery = collect($queries)->first(fn (array $query) => str_contains($query['query'], 'from `reviews`'));
        $this->assertNotNull($listQuery);
        $this->assertStringEndsWith('order by `id` asc', $listQuery['query']);
    }

    /**
     * レビューを他の書籍にだけ書いたとき、レビューのない書籍の `reviews` を読むと、レビューが返らないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_reviews_excludes_other_books_reviews(): void
    {
        $owner = User::factory()->create();
        $bookValues = [
            'user_id' => $owner->id,
        ];
        [$book, $otherBook] = Book::factory()
            ->count(2)
            ->create($bookValues);
        $reviewValues = [
            'user_id' => $owner->id,
            'book_id' => $otherBook->id,
        ];
        Review::factory()
            ->create($reviewValues);

        $reviews = $book->reviews;

        $reviewIds = $reviews->pluck('id')
            ->all();
        $this->assertSame([], $reviewIds);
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
        $middleBookValues = [
            'user_id' => $owner->id,
            'created_at' => '2026-12-02 10:00:00',
        ];
        $middleBook = Book::factory()
            ->create($middleBookValues);
        $newestBookValues = [
            'user_id' => $owner->id,
            'created_at' => '2026-12-03 10:00:00',
        ];
        $newestBook = Book::factory()
            ->create($newestBookValues);
        $oldestBookValues = [
            'user_id' => $owner->id,
            'created_at' => '2026-12-01 10:00:00',
        ];
        $oldestBook = Book::factory()
            ->create($oldestBookValues);

        $books = Book::latestFirst()->get();

        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame([$newestBook->id, $middleBook->id, $oldestBook->id], $bookIds);
    }

    /**
     * 登録日時の同じ2冊を `latestFirst()` で読むと、番号の大きい書籍が先に並ぶことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_latest_first_orders_by_larger_id_on_same_created_at(): void
    {
        $owner = User::factory()->create();
        $bookValues = [
            'user_id' => $owner->id,
            'created_at' => '2026-12-01 10:00:00',
        ];
        [$smallerIdBook, $largerIdBook] = Book::factory()
            ->count(2)
            ->create($bookValues);

        $books = Book::latestFirst()->get();

        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame([$largerIdBook->id, $smallerIdBook->id], $bookIds);
    }

    /**
     * 評価の違うレビューが1件ずつある2冊を `ranked()` で読むと、2冊に平均評価と件数が付き、平均評価の高い書籍が先に並ぶことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_ranked_orders_books_with_reviews_by_higher_average_rating(): void
    {
        // 平均評価で並べ忘れる誤りがあると、番号の小さい順に返って平均評価の低い書籍が先に来てテストが落ちるため、平均評価の高い書籍を後に作る。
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
        DB::enableQueryLog();

        $books = Book::ranked()
            ->get();
        $queries = DB::getQueryLog();

        $expectedBookIds = [$smallerIdBook->id, $largerIdBook->id];
        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame($expectedBookIds, $bookIds);
        $listQuery = collect($queries)->first(fn (array $query) => str_contains($query['query'], 'from `books`'));
        $this->assertNotNull($listQuery);
        $this->assertStringEndsWith('order by `reviews_avg_rating` desc, `id` asc', $listQuery['query']);
    }

    /**
     * 評価の違うレビューが2件ある書籍とレビューのない書籍を `withRatingSummary()` で読むと、それぞれに平均評価と件数が付くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_with_rating_summary_adds_average_rating_and_review_count(): void
    {
        [$reviewedBook, $unreviewedBook] = $this->prepareRatedBooks([2, null]);
        // 平均でなく1件目か最大の評価を付ける誤りがあるとテストが落ちるため、1冊に評価の違うレビューを2件付ける。
        $secondReviewValues = [
            'book_id' => $reviewedBook->id,
            'rating' => 4,
        ];
        Review::factory()
            ->create($secondReviewValues);

        $books = Book::withRatingSummary()
            ->orderBy('id')
            ->get();

        $expectedBookIds = [$reviewedBook->id, $unreviewedBook->id];
        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame($expectedBookIds, $bookIds);
        $this->assertSame(3.0, (float) $books[0]->reviews_avg_rating);
        $this->assertNull($books[1]->reviews_avg_rating);
        $reviewCounts = $books->pluck('reviews_count')
            ->all();
        $this->assertSame([2, 0], $reviewCounts);
    }

    /**
     * タイトルにキーワードを含む書籍があるときに、そのキーワードで `search()` を呼ぶと、その書籍が返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_search_matches_title(): void
    {
        $book = $this->prepareSearchedBook();

        $books = Book::search('猫')
            ->get();

        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame([$book->id], $bookIds);
    }

    /**
     * 著者にキーワードを含む書籍があるときに、そのキーワードで `search()` を呼ぶと、その書籍が返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_search_matches_author(): void
    {
        $book = $this->prepareSearchedBook();

        $books = Book::search('漱石')
            ->get();

        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame([$book->id], $bookIds);
    }

    /**
     * タイトルにも著者にもキーワードを含まない書籍だけがあるときに、そのキーワードで `search()` を呼ぶと、書籍が返らないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_search_excludes_unmatched_books(): void
    {
        $this->prepareSearchedBook();

        $books = Book::search('坊っちゃん')
            ->get();

        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame([], $bookIds);
    }

    /**
     * `%` を含むキーワードで `search()` を呼ぶと、`%` を文字として含む書籍だけが返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_search_treats_percent_as_character(): void
    {
        // `%` を何でもよい文字として読む誤りがあると `500円で作る弁当` も返ってテストが落ちるため、その書籍も作る。
        [$matchedBook] = $this->prepareTitledBooks(['50%オフで学ぶ節約術', '500円で作る弁当']);

        $books = Book::search('50%')
            ->get();

        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame([$matchedBook->id], $bookIds);
    }

    /**
     * `_` を含むキーワードで `search()` を呼ぶと、`_` を文字として含む書籍だけが返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_search_treats_underscore_as_character(): void
    {
        // `_` を何でもよい1文字として読む誤りがあると `C#言語入門` も返ってテストが落ちるため、その書籍も作る。
        [$matchedBook] = $this->prepareTitledBooks(['C_言語入門', 'C#言語入門']);

        $books = Book::search('C_言語')
            ->get();

        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame([$matchedBook->id], $bookIds);
    }

    /**
     * `\` だけのキーワードで `search()` を呼ぶと、`\` を文字として含む書籍だけが返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_search_treats_backslash_as_character(): void
    {
        // `\` の前に `\` を付け忘れる誤りがあると `\` を含む書籍が返らず、`\` を消す誤りがあるとほかの書籍も返ってテストが落ちるため、`\` を含む書籍と含まない書籍を作る。
        [$matchedBook] = $this->prepareTitledBooks(['C:\\Users の使い方', 'Mac の使い方']);

        $books = Book::search('\\')
            ->get();

        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame([$matchedBook->id], $bookIds);
    }

    /**
     * 2つのジャンルのうち1つ目だけを結んだ書籍があるときに、1つ目のジャンルの番号で `inGenre()` を呼ぶと、その書籍が返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_in_genre_returns_books_of_genre(): void
    {
        [$book, $genre] = $this->prepareGenreBook();

        $books = Book::inGenre($genre->id)
            ->get();

        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame([$book->id], $bookIds);
    }

    /**
     * 2つのジャンルのうち1つ目だけを結んだ書籍があるときに、結んでいない2つ目のジャンルの番号で `inGenre()` を呼ぶと、書籍が返らないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_in_genre_excludes_books_of_other_genres(): void
    {
        [, , $otherGenre] = $this->prepareGenreBook();

        $books = Book::inGenre($otherGenre->id)
            ->get();

        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame([], $bookIds);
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
                $reviewValues = [
                    'book_id' => $book->id,
                    'rating' => $rating,
                ];
                Review::factory()
                    ->create($reviewValues);
            }

            return $book;
        };

        return collect($ratings)->map($createRatedBook)
            ->all();
    }

    /**
     * タイトルが `吾輩は猫である` で著者が `夏目漱石` の書籍を作って返す。
     *
     * @return Book 作った書籍
     */
    private function prepareSearchedBook(): Book
    {
        $values = [
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
        ];

        return Book::factory()
            ->create($values);
    }

    /**
     * 渡したタイトルごとに書籍を作り、作った順に返す。
     *
     * @param  array<int, string>  $titles  作る書籍のタイトル
     * @return array<int, Book> 作った書籍
     */
    private function prepareTitledBooks(array $titles): array
    {
        $createTitledBook = function (string $title) {
            $values = [
                'title' => $title,
            ];

            return Book::factory()
                ->create($values);
        };

        return collect($titles)->map($createTitledBook)
            ->all();
    }

    /**
     * ジャンルを2つ作って1つ目のジャンルだけを結んだ書籍を作り、書籍、1つ目のジャンル、2つ目のジャンルの順に返す。
     *
     * @return array{0: Book, 1: Genre, 2: Genre} 作った書籍と2つのジャンル
     */
    private function prepareGenreBook(): array
    {
        $book = Book::factory()
            ->create();
        // `book_genre` の `book_id` と `genre_id` を取り違える誤りがあるとテストが落ちるため、ジャンルの番号を書籍の番号と違う値にする。
        $genreValues = [
            'id' => $book->id + 1,
        ];
        $genre = Genre::factory()
            ->create($genreValues);
        $otherGenre = Genre::factory()
            ->create();
        $bookGenre = [
            'book_id' => $book->id,
            'genre_id' => $genre->id,
        ];
        DB::table('book_genre')
            ->insert($bookGenre);

        return [$book, $genre, $otherGenre];
    }
}
