<?php

namespace Tests\Unit\App\Models;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    /**
     * `new Book()` に `$fillable` のキーを全部入れた配列を渡すと、どのキーにも渡した値が入ることを確かめる。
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
        $this->assertEquals(Carbon::parse('1905-01-01'), $book->published_date);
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
        $values = [
            'user_id' => 2,
        ];

        $book = new Book($values);

        $this->assertNull($book->user_id);
    }

    /**
     * 文字の出版日を入れた書籍の `published_date` を読むと、`$casts` が日付に変えて返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_published_date_is_cast_to_date(): void
    {
        $values = [
            'published_date' => '2026-12-20',
        ];
        $book = new Book($values);

        $publishedDate = $book->published_date;

        $this->assertInstanceOf(Carbon::class, $publishedDate);
    }

    /**
     * 登録者でない会員もいるとき、書籍の `user` を読むと、書籍を登録した会員が返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_user_returns_registering_user(): void
    {
        // `user()` が最初に作った会員ではなく登録者を返すことを確かめるため、登録者より先にほかの会員を1人作る。
        $owner = User::factory()
            ->count(2)
            ->create()
            ->last();
        $bookValues = [
            'user_id' => $owner->id,
        ];
        $book = Book::factory()
            ->create($bookValues);

        $registeringUser = $book->user;

        $this->assertSame($owner->id, $registeringUser?->id);
    }

    /**
     * ジャンルを紐付けた書籍の `genres` を読むと、紐付けたジャンルが返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_genres_returns_attached_genres(): void
    {
        $book = Book::factory()
            ->create();
        // 書籍とジャンルの番号が同じだと、`genres()` が2つを取り違えても気づけないため、違う番号にする。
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
     * ジャンルをほかの書籍にだけ紐付けたとき、ジャンルを紐付けていない書籍の `genres` を読むと、ジャンルが返らないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_genres_excludes_other_books_genres(): void
    {
        [$book, $otherBook] = Book::factory()
            ->count(2)
            ->create();
        $genre = Genre::factory()
            ->create();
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
        $owner = User::factory()
            ->create();
        // 書籍とその登録者の番号が同じだと、`reviews()` が2つを取り違えても気づけないため、違う番号にする。
        $bookValues = [
            'user_id' => $owner->id,
            'id' => $owner->id + 1,
        ];
        $book = Book::factory()
            ->create($bookValues);
        $otherReviewer = User::factory()
            ->create();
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
     * レビューをほかの書籍にだけ書いたとき、レビューのない書籍の `reviews` を読むと、レビューが返らないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_reviews_excludes_other_books_reviews(): void
    {
        [$book, $otherBook] = Book::factory()
            ->count(2)
            ->create();
        $reviewValues = [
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
     * 「何文字でもよい」を表す LIKE の記号を含むキーワードで `search()` を呼ぶと、その記号を文字として含む書籍だけが返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_search_treats_percent_as_character(): void
    {
        // `%` を「何文字でもよい」という記号として読むと `500円で作る弁当` も見つかるため、文字として探すことをこの書籍で確かめる。
        [$matchedBook] = $this->prepareTitledBooks(['50%オフで学ぶ節約術', '500円で作る弁当']);

        $books = Book::search('50%')
            ->get();

        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame([$matchedBook->id], $bookIds);
    }

    /**
     * 「どの1文字でもよい」を表す LIKE の記号を含むキーワードで `search()` を呼ぶと、その記号を文字として含む書籍だけが返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_search_treats_underscore_as_character(): void
    {
        // `_` を「どの1文字でもよい」という記号として読むと `C#言語入門` も見つかるため、文字として探すことをこの書籍で確かめる。
        [$matchedBook] = $this->prepareTitledBooks(['C_言語入門', 'C#言語入門']);

        $books = Book::search('C_言語')
            ->get();

        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame([$matchedBook->id], $bookIds);
    }

    /**
     * LIKE のエスケープに使う記号だけのキーワードで `search()` を呼ぶと、その記号を文字として含む書籍だけが返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_search_treats_backslash_as_character(): void
    {
        // `\` を含む書籍だけが返ることを確かめるため、`\` を含む書籍と含まない書籍を1冊ずつ作る。
        [$matchedBook] = $this->prepareTitledBooks(['C:\\Users の使い方', 'Mac の使い方']);

        $books = Book::search('\\')
            ->get();

        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame([$matchedBook->id], $bookIds);
    }

    /**
     * 2つのジャンルのうち1つ目だけを紐付けた書籍があるときに、1つ目のジャンルの番号で `inGenre()` を呼ぶと、その書籍が返ることを確かめる。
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
     * 2つのジャンルのうち1つ目だけを紐付けた書籍があるときに、紐付けていない2つ目のジャンルの番号で `inGenre()` を呼ぶと、書籍が返らないことを確かめる。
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
     * 並び順に新しい順を選ぶと、`sortBy()` が書籍を登録日時の新しい順に並べることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_sort_by_newest_orders_newer_books_first(): void
    {
        [$unreviewedBook, $highRatedBook, $lowRatedBook] = $this->prepareBooksInDifferentOrders();

        $books = Book::sortBy('newest')
            ->get();

        $expectedBookIds = [$highRatedBook->id, $unreviewedBook->id, $lowRatedBook->id];
        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame($expectedBookIds, $bookIds);
    }

    /**
     * 並び順に古い順を選ぶと、`sortBy()` が書籍を登録日時の古い順に並べることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_sort_by_oldest_orders_older_books_first(): void
    {
        [$unreviewedBook, $highRatedBook, $lowRatedBook] = $this->prepareBooksInDifferentOrders();
        DB::enableQueryLog();

        $books = Book::sortBy('oldest')
            ->get();
        $queries = DB::getQueryLog();

        $expectedBookIds = [$lowRatedBook->id, $unreviewedBook->id, $highRatedBook->id];
        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame($expectedBookIds, $bookIds);
        $listQuery = collect($queries)->first(fn (array $query) => str_contains($query['query'], 'from `books`'));
        $this->assertNotNull($listQuery);
        $this->assertStringEndsWith('order by `created_at` asc, `id` asc', $listQuery['query']);
    }

    /**
     * 並び順にタイトル順を選ぶと、`sortBy()` が書籍をタイトルの順に並べることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_sort_by_title_orders_books_by_title(): void
    {
        [$unreviewedBook, $highRatedBook, $lowRatedBook] = $this->prepareBooksInDifferentOrders();
        DB::enableQueryLog();

        $books = Book::sortBy('title')
            ->get();
        $queries = DB::getQueryLog();

        $expectedBookIds = [$unreviewedBook->id, $lowRatedBook->id, $highRatedBook->id];
        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame($expectedBookIds, $bookIds);
        $listQuery = collect($queries)->first(fn (array $query) => str_contains($query['query'], 'from `books`'));
        $this->assertNotNull($listQuery);
        $this->assertStringEndsWith('order by `title` asc, `id` asc', $listQuery['query']);
    }

    /**
     * 並び順に評価順を選ぶと、`sortBy()` が書籍を平均評価の高い順に並べ、レビューのない書籍を最後に置くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_sort_by_rating_orders_higher_rated_books_first(): void
    {
        [$unreviewedBook, $highRatedBook, $lowRatedBook] = $this->prepareBooksInDifferentOrders();
        DB::enableQueryLog();

        $books = Book::sortBy('rating')
            ->get();
        $queries = DB::getQueryLog();

        $expectedBookIds = [$highRatedBook->id, $lowRatedBook->id, $unreviewedBook->id];
        $bookIds = $books->pluck('id')
            ->all();
        $this->assertSame($expectedBookIds, $bookIds);
        $toFloat = fn ($rating) => (float) $rating;
        $averageRatings = $books->take(2)
            ->pluck('reviews_avg_rating')
            ->map($toFloat)
            ->all();
        $this->assertSame([4.0, 3.0], $averageRatings);
        $listQuery = collect($queries)->first(fn (array $query) => str_contains($query['query'], 'from `books`'));
        $this->assertNotNull($listQuery);
        $this->assertStringEndsWith('order by `reviews_avg_rating` desc, `id` asc', $listQuery['query']);
    }

    /**
     * 登録日時の違う書籍を `latestFirst()` で読むと、新しい書籍が先に並ぶことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_latest_first_orders_by_newer_created_at(): void
    {
        // 登録日時の新しい順に並ぶことを確かめるため、登録日時の順を番号の順と違う順にする。
        $middleBookValues = [
            'created_at' => '2026-12-02 10:00:00',
        ];
        $middleBook = Book::factory()
            ->create($middleBookValues);
        $newestBookValues = [
            'created_at' => '2026-12-03 10:00:00',
        ];
        $newestBook = Book::factory()
            ->create($newestBookValues);
        $oldestBookValues = [
            'created_at' => '2026-12-01 10:00:00',
        ];
        $oldestBook = Book::factory()
            ->create($oldestBookValues);

        $books = Book::latestFirst()
            ->get();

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
        $bookValues = [
            'created_at' => '2026-12-01 10:00:00',
        ];
        [$smallerIdBook, $largerIdBook] = Book::factory()
            ->count(2)
            ->create($bookValues);

        $books = Book::latestFirst()
            ->get();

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
        // 平均評価の高い書籍を先に作ると、平均評価の順に並べ忘れても先に返って気づけないため、後に作る。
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
        // レビューのない書籍は返らないことを確かめるため、レビューのない書籍だけを作る。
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
        // レビューの評価を平均した値が付くことを確かめるため、1冊に評価の違うレビューを2件付ける。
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
     * ジャンルを2つ作って1つ目のジャンルだけを紐付けた書籍を作り、書籍、1つ目のジャンル、2つ目のジャンルの順に返す。
     *
     * @return array{0: Book, 1: Genre, 2: Genre} 作った書籍と2つのジャンル
     */
    private function prepareGenreBook(): array
    {
        $book = Book::factory()
            ->create();
        // 書籍とジャンルの番号が同じだと、`inGenre()` が2つを取り違えても気づけないため、違う番号にする。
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

    /**
     * 登録日時、タイトル、平均評価の順がどれも違う3冊を作り、レビューのない書籍、平均評価の高い書籍、平均評価の低い書籍の順に返す。
     *
     * @return array{0: Book, 1: Book, 2: Book} 作った書籍
     */
    private function prepareBooksInDifferentOrders(): array
    {
        // 2つの並び順で同じ並びになると、並び順を取り違えても気づけないため、登録日時、タイトル、平均評価の順を全部違う順にする。
        $unreviewedBookValues = [
            'title' => 'あすなろ物語',
            'created_at' => '2026-12-02 10:00:00',
        ];
        $unreviewedBook = Book::factory()
            ->create($unreviewedBookValues);
        $highRatedBookValues = [
            'title' => 'それから',
            'created_at' => '2026-12-03 10:00:00',
        ];
        $highRatedBook = Book::factory()
            ->create($highRatedBookValues);
        $lowRatedBookValues = [
            'title' => 'こころ',
            'created_at' => '2026-12-01 10:00:00',
        ];
        $lowRatedBook = Book::factory()
            ->create($lowRatedBookValues);
        $highReviewValues = [
            'book_id' => $highRatedBook->id,
            'rating' => 4,
        ];
        Review::factory()
            ->create($highReviewValues);
        // 評価の合計や最高の評価で並べる間違いに気づけるように、平均評価の低い書籍には評価5と評価1のレビューを付ける。
        $createLowReview = function (int $rating) use ($lowRatedBook) {
            $lowReviewValues = [
                'book_id' => $lowRatedBook->id,
                'rating' => $rating,
            ];
            Review::factory()
                ->create($lowReviewValues);
        };
        collect([5, 1])->each($createLowReview);

        return [$unreviewedBook, $highRatedBook, $lowRatedBook];
    }

    /**
     * 渡した評価ごとに書籍を作り、評価が数のときはその評価のレビューを1件付けて、作った順に返す。
     *
     * @param  array<int, int|null>  $ratings  書籍ごとのレビューの評価（`null` の書籍にはレビューを付けない）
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
}
