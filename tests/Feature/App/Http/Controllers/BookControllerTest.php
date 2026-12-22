<?php

namespace Tests\Feature\App\Http\Controllers;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 書籍が1ページの件数ちょうどあるときに書籍一覧を開くと、`index()` が全部の書籍を新しい順に平均評価と一緒に渡すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_shows_all_books_when_ten_exist(): void
    {
        // 登録日の順を番号の順と関係のない順にするのは、並べ忘れと番号で並べる誤りを、新しい順に並べたかと見分けるため。
        $booksByDay = collect([3, 10, 1, 7, 5, 9, 2, 8, 4, 6])->mapWithKeys(fn (int $day) => [$day => Book::factory()->create([
            'created_at' => sprintf('2026-12-%02d 10:00:00', $day),
        ])]);
        $ratedBook = $booksByDay[3];
        Review::factory()->create(['book_id' => $ratedBook->id, 'rating' => 3]);
        Review::factory()->create(['book_id' => $ratedBook->id, 'rating' => 4]);
        // ほかの書籍にもレビューを書くのは、ほかの書籍のレビューまで混ぜて平均を出す誤りを見分けるため。
        Review::factory()->create(['book_id' => $booksByDay[10]->id, 'rating' => 5]);

        $response = $this->get('/books');

        $response->assertOk();
        $response->assertViewIs('books.index');
        $shownBooks = $response->viewData('books');
        $this->assertSame(collect(range(10, 1))->map(fn (int $day) => $booksByDay[$day]->id)->all(), $shownBooks->pluck('id')->all());
        // MySQL は平均を小数の文字列（`3.5000`）で返すので、型をそろえずに値で比べる。
        $this->assertEquals(3.5, $shownBooks->firstWhere('id', $ratedBook->id)->reviews_avg_rating);
    }

    /**
     * 書籍が1ページの件数より1冊多いときに書籍一覧を開くと、`index()` がいちばん古い書籍を1ページ目から外すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_shows_ten_books_when_eleven_exist(): void
    {
        // いちばん古い書籍を途中で作るのは、並べ忘れか番号で並べる誤りのときに、いちばん古い書籍が1ページ目に入るようにするため。
        $booksByDay = collect([3, 10, 11, 7, 5, 9, 1, 2, 8, 4, 6])->mapWithKeys(fn (int $day) => [$day => Book::factory()->create([
            'created_at' => sprintf('2026-12-%02d 10:00:00', $day),
        ])]);
        $oldestBook = $booksByDay[1];

        $response = $this->get('/books');

        $response->assertOk();
        $response->assertViewIs('books.index');
        $shownBooks = $response->viewData('books');
        $this->assertCount(10, $shownBooks);
        $this->assertNotContains($oldestBook->id, $shownBooks->pluck('id')->all());
    }

    /**
     * 会員が書籍登録の画面を開くと、`create()` が全部のジャンルを画面に渡すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_form_with_genres(): void
    {
        $member = User::factory()->create();
        $genres = Genre::factory()->count(2)->create();

        $response = $this->actingAs($member)->get('/books/create');

        $response->assertOk();
        $response->assertViewIs('books.create');
        $this->assertSame($genres->pluck('id')->all(), $response->viewData('genres')->pluck('id')->all());
    }

    /**
     * 書籍詳細の画面を開くと、`show()` が書籍をジャンル、レビュー、いいねと一緒に渡すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_show_passes_book_with_genres_reviews_and_likes(): void
    {
        $owner = User::factory()->create();
        $book = Book::factory()->create(['user_id' => $owner->id]);
        $genre = Genre::factory()->create();
        $book->genres()->attach($genre);
        // レビューを2件にするのは、2件以上をまとめて読んだときだけ止まる遅延読み込みで、レビューの会員といいねの読み忘れを見つけるため。
        [$likedReview, $otherReview] = Review::factory()->count(2)->create(['book_id' => $book->id]);
        $likedReview->likedByUsers()->attach(User::factory()->create());

        $response = $this->get("/books/{$book->id}");

        $response->assertOk();
        $response->assertViewIs('books.show');
        $shownBook = $response->viewData('book');
        $this->assertSame($book->id, $shownBook->id);
        $this->assertSame([$genre->id], $shownBook->genres->pluck('id')->all());
        $this->assertSame([$likedReview->id, $otherReview->id], $shownBook->reviews->pluck('id')->all());
        $this->assertSame(1, $shownBook->reviews->firstWhere('id', $likedReview->id)->likedByUsers->count());
    }
}
