<?php

namespace Tests\Feature\Routes;

use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebTest extends TestCase
{
    use RefreshDatabase;

    /**
     * ログインしていない人がトップを開くと、`index()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_reaches_home(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertViewIs('books.index');
    }

    /**
     * ログインしていない人が書籍一覧を開くと、`index()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_reaches_books_index(): void
    {
        $response = $this->get('/books');

        $response->assertOk();
        $response->assertViewIs('books.index');
    }

    /**
     * 会員が書籍を登録すると、`store()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_member_reaches_books_store(): void
    {
        $owner = User::factory()
            ->create();
        $values = $this->prepareValues();

        $response = $this->actingAs($owner)
            ->post('/books', $values);

        $this->assertDatabaseCount('books', 1);
        $book = Book::first();
        $response->assertRedirect("/books/{$book->id}");
    }

    /**
     * ログインしていない人が書籍を登録しようとすると、`store()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_books_store(): void
    {
        $values = $this->prepareValues();

        $response = $this->post('/books', $values);

        $response->assertRedirect('/login');
        $this->assertDatabaseCount('books', 0);
    }

    /**
     * 会員が書籍登録の画面を開くと、`create()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_member_reaches_books_create(): void
    {
        $member = User::factory()
            ->create();

        $response = $this->actingAs($member)
            ->get('/books/create');

        $response->assertOk();
        $response->assertViewIs('books.create');
    }

    /**
     * ログインしていない人が書籍登録の画面を開こうとすると、`create()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_books_create(): void
    {
        $response = $this->get('/books/create');

        $response->assertRedirect('/login');
    }

    /**
     * 会員が ISBN で書籍の情報を探すと、`isbn()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_member_reaches_books_isbn(): void
    {
        $member = User::factory()
            ->create();
        $volumes = [
            'items' => [
                [
                    'volumeInfo' => [
                        'title' => 'リーダブルコード',
                    ],
                ],
            ],
        ];
        $fakeResponses = [
            'www.googleapis.com/books/v1/volumes*' => Http::response($volumes),
        ];
        Http::fake($fakeResponses);

        $response = $this->actingAs($member)
            ->get('/books/isbn/9784873115658');

        $response->assertOk();
        $response->assertJsonPath('title', 'リーダブルコード');
    }

    /**
     * ログインしていない人が ISBN で書籍の情報を探そうとすると、`isbn()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_books_isbn(): void
    {
        Http::fake();

        $response = $this->get('/books/isbn/9784873115658');

        $response->assertRedirect('/login');
        Http::assertNothingSent();
    }

    /**
     * ログインしていない人が書籍詳細の画面を開くと、`show()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_reaches_books_show(): void
    {
        $book = $this->prepareOwnedBook();

        $response = $this->get("/books/{$book->id}");

        $response->assertOk();
        $response->assertViewIs('books.show');
    }

    /**
     * 登録者が書籍を更新すると、`update()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_member_reaches_books_update(): void
    {
        $overrides = [
            'title' => '坊っちゃん',
        ];
        [$book, $values] = $this->prepareBookAndValues($overrides);

        $response = $this->actingAs($book->user)
            ->put("/books/{$book->id}", $values);

        $response->assertRedirect("/books/{$book->id}");
    }

    /**
     * ログインしていない人が書籍を更新しようとすると、`update()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_books_update(): void
    {
        $overrides = [
            'title' => '坊っちゃん',
        ];
        [$book, $values] = $this->prepareBookAndValues($overrides);

        $response = $this->put("/books/{$book->id}", $values);

        $expectedBook = [
            'id' => $book->id,
            'title' => $book->title,
        ];
        $response->assertRedirect('/login');
        $this->assertDatabaseHas('books', $expectedBook);
    }

    /**
     * 登録者が書籍を削除すると、`destroy()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_member_reaches_books_destroy(): void
    {
        $book = $this->prepareOwnedBook();

        $response = $this->actingAs($book->user)
            ->delete("/books/{$book->id}");

        $response->assertRedirect('/books');
    }

    /**
     * ログインしていない人が書籍を削除しようとすると、`destroy()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_books_destroy(): void
    {
        $book = $this->prepareOwnedBook();

        $response = $this->delete("/books/{$book->id}");

        $remainingBook = [
            'id' => $book->id,
        ];
        $response->assertRedirect('/login');
        $this->assertDatabaseHas('books', $remainingBook);
    }

    /**
     * 登録者が書籍編集の画面を開くと、`edit()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_member_reaches_books_edit(): void
    {
        $book = $this->prepareOwnedBook();

        $response = $this->actingAs($book->user)
            ->get("/books/{$book->id}/edit");

        $response->assertOk();
        $response->assertViewIs('books.edit');
    }

    /**
     * ログインしていない人が書籍編集の画面を開こうとすると、`edit()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_books_edit(): void
    {
        $book = $this->prepareOwnedBook();

        $response = $this->get("/books/{$book->id}/edit");

        $response->assertRedirect('/login');
    }

    /**
     * 会員が書籍のお気に入りのボタンを押すと、`toggle()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_member_reaches_favorites_toggle(): void
    {
        $favoritingUser = User::factory()
            ->create();
        $book = Book::factory()
            ->create();

        $response = $this->actingAs($favoritingUser)
            ->from("/books/{$book->id}")
            ->post("/books/{$book->id}/favorites");

        $response->assertRedirect("/books/{$book->id}");
    }

    /**
     * ログインしていない人が書籍のお気に入りのボタンを押そうとすると、`toggle()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_favorites_toggle(): void
    {
        $book = Book::factory()
            ->create();

        $response = $this->post("/books/{$book->id}/favorites");

        $response->assertRedirect('/login');
        $this->assertDatabaseCount('favorites', 0);
    }

    /**
     * 会員がまだレビューを書いていない書籍にレビューを投稿すると、`store()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_member_reaches_reviews_store(): void
    {
        $reviewer = User::factory()
            ->create();
        $book = Book::factory()
            ->create();
        $values = [
            'rating' => 4,
            'comment' => '面白かった',
        ];

        $response = $this->actingAs($reviewer)
            ->post("/books/{$book->id}/reviews", $values);

        $response->assertRedirect("/books/{$book->id}");
    }

    /**
     * ログインしていない人が書籍にレビューを投稿しようとすると、`store()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_reviews_store(): void
    {
        $book = Book::factory()
            ->create();
        $values = [
            'rating' => 4,
            'comment' => '面白かった',
        ];

        $response = $this->post("/books/{$book->id}/reviews", $values);

        $response->assertRedirect('/login');
        $this->assertDatabaseCount('reviews', 0);
    }

    /**
     * 会員がお気に入り一覧を開くと、`index()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_member_reaches_favorites_index(): void
    {
        $member = User::factory()
            ->create();

        $response = $this->actingAs($member)
            ->get('/favorites');

        $response->assertOk();
        $response->assertViewIs('favorites.index');
    }

    /**
     * ログインしていない人がお気に入り一覧を開こうとすると、`index()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_favorites_index(): void
    {
        $response = $this->get('/favorites');

        $response->assertRedirect('/login');
    }

    /**
     * 会員がジャンル一覧を開くと、`index()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_member_reaches_genres_index(): void
    {
        $member = User::factory()
            ->create();

        $response = $this->actingAs($member)
            ->get('/genres');

        $response->assertOk();
        $response->assertViewIs('genres.index');
    }

    /**
     * ログインしていない人がジャンル一覧を開こうとすると、`index()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_genres_index(): void
    {
        $response = $this->get('/genres');

        $response->assertRedirect('/login');
    }

    /**
     * 会員がジャンルを登録すると、`store()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_member_reaches_genres_store(): void
    {
        $member = User::factory()
            ->create();
        $values = [
            'name' => '小説',
        ];

        $response = $this->actingAs($member)
            ->post('/genres', $values);

        $response->assertRedirect('/genres');
    }

    /**
     * ログインしていない人がジャンルを登録しようとすると、`store()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_genres_store(): void
    {
        $values = [
            'name' => '小説',
        ];

        $response = $this->post('/genres', $values);

        $response->assertRedirect('/login');
        $this->assertDatabaseCount('genres', 0);
    }

    /**
     * 会員がジャンル登録の画面を開くと、`create()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_member_reaches_genres_create(): void
    {
        $member = User::factory()
            ->create();

        $response = $this->actingAs($member)
            ->get('/genres/create');

        $response->assertOk();
        $response->assertViewIs('genres.create');
    }

    /**
     * ログインしていない人がジャンル登録の画面を開こうとすると、`create()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_genres_create(): void
    {
        $response = $this->get('/genres/create');

        $response->assertRedirect('/login');
    }

    /**
     * 会員がジャンル詳細を開くと、`show()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_member_reaches_genres_show(): void
    {
        $member = User::factory()
            ->create();
        $genre = Genre::factory()
            ->create();

        $response = $this->actingAs($member)
            ->get("/genres/{$genre->id}");

        $response->assertOk();
        $response->assertViewIs('genres.show');
    }

    /**
     * ログインしていない人がジャンル詳細を開こうとすると、`show()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_genres_show(): void
    {
        $genre = Genre::factory()
            ->create();

        $response = $this->get("/genres/{$genre->id}");

        $response->assertRedirect('/login');
    }

    /**
     * 会員がジャンルの名前を変えると、`update()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_member_reaches_genres_update(): void
    {
        $member = User::factory()
            ->create();
        $genreValues = [
            'name' => '小説',
        ];
        $genre = Genre::factory()
            ->create($genreValues);
        $values = [
            'name' => '文学',
        ];

        $response = $this->actingAs($member)
            ->put("/genres/{$genre->id}", $values);

        $response->assertRedirect('/genres');
    }

    /**
     * ログインしていない人がジャンルの名前を変えようとすると、`update()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_genres_update(): void
    {
        $genreValues = [
            'name' => '小説',
        ];
        $genre = Genre::factory()
            ->create($genreValues);
        $values = [
            'name' => '文学',
        ];

        $response = $this->put("/genres/{$genre->id}", $values);

        $expectedGenre = [
            'id' => $genre->id,
            'name' => '小説',
        ];
        $response->assertRedirect('/login');
        $this->assertDatabaseHas('genres', $expectedGenre);
    }

    /**
     * 会員が書籍の紐付いていないジャンルを削除すると、`destroy()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_member_reaches_genres_destroy(): void
    {
        $member = User::factory()
            ->create();
        $genre = Genre::factory()
            ->create();

        $response = $this->actingAs($member)
            ->delete("/genres/{$genre->id}");

        $response->assertRedirect('/genres');
    }

    /**
     * ログインしていない人が書籍の紐付いていないジャンルを削除しようとすると、`destroy()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_genres_destroy(): void
    {
        $genre = Genre::factory()
            ->create();

        $response = $this->delete("/genres/{$genre->id}");

        $remainingGenre = [
            'id' => $genre->id,
        ];
        $response->assertRedirect('/login');
        $this->assertDatabaseHas('genres', $remainingGenre);
    }

    /**
     * 会員がジャンル編集の画面を開くと、`edit()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_member_reaches_genres_edit(): void
    {
        $member = User::factory()
            ->create();
        $genre = Genre::factory()
            ->create();

        $response = $this->actingAs($member)
            ->get("/genres/{$genre->id}/edit");

        $response->assertOk();
        $response->assertViewIs('genres.edit');
    }

    /**
     * ログインしていない人がジャンル編集の画面を開こうとすると、`edit()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_genres_edit(): void
    {
        $genre = Genre::factory()
            ->create();

        $response = $this->get("/genres/{$genre->id}/edit");

        $response->assertRedirect('/login');
    }

    /**
     * ログインしていない人が通知一覧を開こうとすると、`index()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_notifications_index(): void
    {
        $response = $this->get('/notifications');

        $response->assertRedirect('/login');
    }

    /**
     * ログインしていない人がランキングを開くと、`index()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_reaches_ranking_index(): void
    {
        $response = $this->get('/ranking');

        $response->assertOk();
        $response->assertViewIs('ranking.index');
    }

    /**
     * ログインしていない人が読書計画一覧を開こうとすると、`index()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_reading_plans_index(): void
    {
        $response = $this->get('/reading-plans');

        $response->assertRedirect('/login');
    }

    /**
     * ログインしていない人がマイ読書レポートを開こうとすると、`index()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_reports_index(): void
    {
        $response = $this->get('/reports');

        $response->assertRedirect('/login');
    }

    /**
     * 会員が自分の書いたレビューを更新すると、`update()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_member_reaches_reviews_update(): void
    {
        $reviewValues = [
            'rating' => 3,
        ];
        $review = Review::factory()
            ->create($reviewValues);
        $values = [
            'rating' => 5,
            'comment' => '面白かった',
        ];

        $response = $this->actingAs($review->user)
            ->put("/reviews/{$review->id}", $values);

        $response->assertRedirect("/books/{$review->book_id}");
    }

    /**
     * ログインしていない人がレビューを更新しようとすると、`update()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_reviews_update(): void
    {
        $reviewValues = [
            'rating' => 3,
        ];
        $review = Review::factory()
            ->create($reviewValues);
        $values = [
            'rating' => 5,
            'comment' => '面白かった',
        ];

        $response = $this->put("/reviews/{$review->id}", $values);

        $expectedReview = [
            'id' => $review->id,
            'rating' => 3,
        ];
        $response->assertRedirect('/login');
        $this->assertDatabaseHas('reviews', $expectedReview);
    }

    /**
     * 会員が自分の書いたレビューを削除すると、`destroy()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_member_reaches_reviews_destroy(): void
    {
        $review = Review::factory()
            ->create();

        $response = $this->actingAs($review->user)
            ->delete("/reviews/{$review->id}");

        $response->assertRedirect("/books/{$review->book_id}");
    }

    /**
     * ログインしていない人がレビューを削除しようとすると、`destroy()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_reviews_destroy(): void
    {
        $review = Review::factory()
            ->create();

        $response = $this->delete("/reviews/{$review->id}");

        $remainingReview = [
            'id' => $review->id,
        ];
        $response->assertRedirect('/login');
        $this->assertDatabaseHas('reviews', $remainingReview);
    }

    /**
     * 会員が自分の書いたレビューを編集する画面を開くと、`edit()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_member_reaches_reviews_edit(): void
    {
        $review = Review::factory()
            ->create();

        $response = $this->actingAs($review->user)
            ->get("/reviews/{$review->id}/edit");

        $response->assertOk();
        $response->assertViewIs('reviews.edit');
    }

    /**
     * ログインしていない人がレビュー編集の画面を開こうとすると、`edit()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_reviews_edit(): void
    {
        $review = Review::factory()
            ->create();

        $response = $this->get("/reviews/{$review->id}/edit");

        $response->assertRedirect('/login');
    }

    /**
     * 会員がほかの会員のレビューにいいねを押すと、`toggle()` に届くことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_member_reaches_reviews_like(): void
    {
        $liker = User::factory()
            ->create();
        $review = Review::factory()
            ->create();

        $response = $this->actingAs($liker)
            ->from("/books/{$review->book_id}")
            ->post("/reviews/{$review->id}/like");

        $response->assertRedirect("/books/{$review->book_id}");
    }

    /**
     * ログインしていない人がレビューにいいねを押そうとすると、`toggle()` に届かないまま、ログインの画面に移ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_guest_cannot_reach_reviews_like(): void
    {
        $review = Review::factory()
            ->create();

        $response = $this->post("/reviews/{$review->id}/like");

        $response->assertRedirect('/login');
        $this->assertDatabaseCount('review_likes', 0);
    }

    /**
     * パスワードの再確認の画面を開こうとすると、ページが見つからない応答が返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_password_confirmation_page_returns_not_found(): void
    {
        $response = $this->get('/user/confirm-password');

        $response->assertNotFound();
    }

    /**
     * 再確認のためにパスワードを送ると、ページが見つからない応答が返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_password_confirmation_submission_returns_not_found(): void
    {
        $response = $this->post('/user/confirm-password');

        $response->assertNotFound();
    }

    /**
     * パスワードを再確認したかを調べる URL を開くと、ページが見つからない応答が返ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_password_confirmation_status_returns_not_found(): void
    {
        $response = $this->get('/user/confirmed-password-status');

        $response->assertNotFound();
    }

    /**
     * ジャンルを作り、そのジャンルを選んだ正しい書籍の値を用意し、渡した値で上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @return array<string, mixed> 書籍の登録で送る値
     */
    private function prepareValues(array $overrides = []): array
    {
        // 規則を全部守った値の `genres` には実際にあるジャンルの番号が要るので、ジャンルもここで作る。
        $genreValues = [
            'id' => 1,
        ];
        Genre::factory()
            ->create($genreValues);

        $values = [
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
            'isbn' => '9784167158057',
            'published_date' => '2026-12-15',
            'genres' => [1],
        ];

        return array_merge($values, $overrides);
    }

    /**
     * 会員を1人作り、その会員が登録した書籍を作って返す。
     *
     * @return Book 作った書籍
     */
    private function prepareOwnedBook(): Book
    {
        return Book::factory()
            ->create();
    }

    /**
     * 更新する書籍とその書籍の更新で送る値を作って返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @return array{0: Book, 1: array<string, mixed>} 更新する書籍とその更新で送る値
     */
    private function prepareBookAndValues(array $overrides = []): array
    {
        $book = $this->prepareOwnedBook();
        $isbnValues = [
            'isbn' => $book->isbn,
        ];
        $values = $this->prepareValues($overrides + $isbnValues);

        return [$book, $values];
    }
}
