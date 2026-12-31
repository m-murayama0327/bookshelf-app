<?php

namespace Tests\Unit\Database\Seeders;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Database\Seeders\BookSeeder;
use Database\Seeders\GenreSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Throwable;

class BookSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 会員とジャンルの初期データを入れた後に `run()` を呼ぶと、要件で決まった書籍が最初の会員の登録した書籍として入り、要件で決まったジャンルが紐付くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_books_and_genres_are_seeded(): void
    {
        $this->seed([UserSeeder::class, GenreSeeder::class]);

        $this->seed(BookSeeder::class);

        $firstUser = User::orderBy('id')
            ->first();
        $iAmACat = [
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
            'isbn' => '9784101010014',
            'published_date' => '1905-01-01',
        ];
        $howToWinFriends = [
            'title' => '人を動かす',
            'author' => 'D・カーネギー',
            'isbn' => '9784422100524',
            'published_date' => '1936-10-01',
        ];
        $readableCode = [
            'title' => 'リーダブルコード',
            'author' => 'Dustin Boswell',
            'isbn' => '9784873115658',
            'published_date' => '2012-06-23',
        ];
        $sevenHabits = [
            'title' => '7つの習慣',
            'author' => 'スティーブン・R・コヴィー',
            'isbn' => '9784863940246',
            'published_date' => '2013-08-30',
        ];
        $botchan = [
            'title' => '坊っちゃん',
            'author' => '夏目漱石',
            'isbn' => '9784101010021',
            'published_date' => '1906-04-01',
        ];
        $sapiens = [
            'title' => 'サピエンス全史',
            'author' => 'ユヴァル・ノア・ハラリ',
            'isbn' => '9784309226712',
            'published_date' => '2016-09-08',
        ];
        $cleanCode = [
            'title' => 'Clean Code',
            'author' => 'Robert C. Martin',
            'isbn' => '9784048930598',
            'published_date' => '2017-12-18',
        ];
        $courageToBeDisliked = [
            'title' => '嫌われる勇気',
            'author' => '岸見一郎・古賀史健',
            'isbn' => '9784478025819',
            'published_date' => '2013-12-13',
        ];
        $spark = [
            'title' => '火花',
            'author' => '又吉直樹',
            'isbn' => '9784163902302',
            'published_date' => '2015-03-11',
        ];
        $factfulness = [
            'title' => 'FACTFULNESS',
            'author' => 'ハンス・ロスリング',
            'isbn' => '9784822289607',
            'published_date' => '2019-01-11',
        ];
        $theBox = [
            'title' => 'コンテナ物語',
            'author' => 'マルク・レビンソン',
            'isbn' => '9784822251468',
            'published_date' => '2007-01-18',
        ];
        $expectedBooks = [$iAmACat, $howToWinFriends, $readableCode, $sevenHabits, $botchan, $sapiens, $cleanCode, $courageToBeDisliked, $spark, $factfulness, $theBox];
        // `Book` で読むと出版日が日付の型に変わり、要件の文字の出版日と比べられないため、`books` の行をそのまま読む。
        $books = DB::table('books')
            ->orderBy('id')
            ->get(['title', 'author', 'isbn', 'published_date'])
            ->map(fn (object $row) => (array) $row)
            ->all();
        $ownerIds = Book::distinct()
            ->pluck('user_id')
            ->all();
        $emptyDescriptionCount = Book::whereNull('description')
            ->orWhere('description', '')
            ->count();
        $expectedImageUrls = collect(range(1, 11))->map(fn (int $number) => 'https://placehold.co/200x300/e2e8f0/475569?text='.$number)
            ->all();
        $imageUrls = Book::orderBy('id')
            ->pluck('image_url')
            ->all();
        $expectedBookGenres = [['吾輩は猫である', '小説'], ['人を動かす', 'ビジネス'], ['人を動かす', '自己啓発'], ['リーダブルコード', '技術書'], ['7つの習慣', 'ビジネス'], ['7つの習慣', '自己啓発'], ['坊っちゃん', '小説'], ['サピエンス全史', '歴史'], ['サピエンス全史', '科学'], ['Clean Code', '技術書'], ['嫌われる勇気', '自己啓発'], ['火花', '小説'], ['FACTFULNESS', 'ビジネス'], ['FACTFULNESS', '科学'], ['コンテナ物語', 'ビジネス'], ['コンテナ物語', '歴史']];
        $listBookGenres = fn (Book $book) => $book->genres->sortBy('id')
            ->map(fn (Genre $genre) => [$book->title, $genre->name]);
        $bookGenres = Book::with('genres')
            ->orderBy('id')
            ->get()
            ->flatMap($listBookGenres)
            ->all();
        $this->assertSame($expectedBooks, $books);
        $this->assertSame([$firstUser->id], $ownerIds);
        $this->assertSame(0, $emptyDescriptionCount);
        $this->assertSame($expectedImageUrls, $imageUrls);
        $this->assertSame($expectedBookGenres, $bookGenres);
    }

    /**
     * `run()` を2回呼んでも、書籍の件数も書籍とジャンルの紐付けの件数も増えないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_books_are_not_duplicated_on_second_run(): void
    {
        $this->seed([UserSeeder::class, GenreSeeder::class]);
        $this->seed(BookSeeder::class);
        $bookGenreCountAfterFirstRun = DB::table('book_genre')
            ->count();
        $error = null;

        try {
            $this->seed(BookSeeder::class);
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $bookGenreCount = DB::table('book_genre')
            ->count();
        $this->assertNull($error);
        $this->assertSame(11, Book::count());
        $this->assertSame($bookGenreCountAfterFirstRun, $bookGenreCount);
    }
}
