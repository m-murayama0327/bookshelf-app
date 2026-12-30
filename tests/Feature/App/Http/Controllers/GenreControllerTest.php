<?php

namespace Tests\Feature\App\Http\Controllers;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PDOException;
use Tests\TestCase;

class GenreControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 書籍が紐付いたジャンルと書籍が紐付いていないジャンルがあるときに、会員がジャンル一覧を開くと、`index()` が全部のジャンルを紐付く書籍の数と一緒に番号の小さい順に渡すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_index_shows_genres_with_books_count(): void
    {
        $member = User::factory()
            ->create();
        // 書籍の数をジャンルごとに数えることを確かめるため、書籍が紐付かないジャンルも作る。
        [$genreWithBook, $genreWithoutBook] = Genre::factory()
            ->count(2)
            ->create();
        Book::factory()
            ->hasAttached($genreWithBook)
            ->create();
        DB::enableQueryLog();

        $response = $this->actingAs($member)
            ->get('/genres');
        $queries = DB::getQueryLog();

        $response->assertOk();
        $response->assertViewIs('genres.index');
        $shownGenres = $response->viewData('genres');
        $shownGenreIds = $shownGenres->pluck('id')
            ->all();
        $this->assertCount(2, $shownGenres);
        $this->assertSame(1, $shownGenres->firstWhere('id', $genreWithBook->id)->books_count);
        $this->assertSame(0, $shownGenres->firstWhere('id', $genreWithoutBook->id)->books_count);
        $this->assertSame([$genreWithBook->id, $genreWithoutBook->id], $shownGenreIds);
        $listQuery = collect($queries)->first(fn (array $query) => str_contains($query['query'], 'from `genres`'));
        $this->assertNotNull($listQuery);
        $this->assertStringEndsWith('order by `id` asc', $listQuery['query']);
    }

    /**
     * 会員がジャンル登録の画面を開くと、`create()` が登録の画面を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_create_shows_form(): void
    {
        $member = User::factory()
            ->create();

        $response = $this->actingAs($member)
            ->get('/genres/create');

        $response->assertOk();
        $response->assertViewIs('genres.create');
    }

    /**
     * 会員がジャンルを登録すると、`store()` がジャンルを作り、成功の文言と一緒にジャンル一覧の画面に移すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_creates_genre(): void
    {
        $member = User::factory()
            ->create();
        $values = $this->prepareValues();

        $response = $this->actingAs($member)
            ->post('/genres', $values);

        $expectedGenre = [
            'name' => '小説',
        ];
        $response->assertStatus(302);
        $response->assertRedirect('/genres');
        $this->assertDatabaseHas('genres', $expectedGenre);
        $response->assertSessionHas('success', 'ジャンルを登録しました。');
    }

    /**
     * 会員がジャンルを登録し、入力チェックの後、保存する前に同じ名前のジャンルが登録されると、`store()` が名前の欄の誤りにしてジャンル登録の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_returns_name_error_on_unique_violation(): void
    {
        $member = User::factory()
            ->create();
        $values = $this->prepareValues();
        // 同時に送られた2回目の登録をテストで起こせないので、入力チェックの後、ジャンルを保存する直前に同じ名前のジャンルを入れる。
        $addSameNameGenre = function (Genre $genre) {
            $sameNameGenreValues = [
                'name' => $genre->name,
            ];
            $createGenre = fn () => Genre::factory()
                ->create($sameNameGenreValues);
            Genre::withoutEvents($createGenre);
        };
        Genre::creating($addSameNameGenre);

        $response = $this->actingAs($member)
            ->from('/genres/create')
            ->post('/genres', $values);

        $expectedErrors = [
            'name' => 'このジャンル名はすでに登録されているため、別のジャンル名を入力してください。',
        ];
        $response->assertRedirect('/genres/create');
        $response->assertSessionHasErrors($expectedErrors);
    }

    /**
     * 会員が名前を空にして登録すると、`store()` がジャンルを作らないままジャンル登録の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_store_rejects_invalid_values(): void
    {
        $member = User::factory()
            ->create();
        $overrides = [
            'name' => '',
        ];
        $values = $this->prepareValues($overrides);

        $response = $this->actingAs($member)
            ->from('/genres/create')
            ->post('/genres', $values);

        $response->assertStatus(302);
        $response->assertRedirect('/genres/create');
        $this->assertDatabaseCount('genres', 0);
    }

    /**
     * 開くジャンルに1ページの件数ちょうどの書籍が紐付いているときに、会員がジャンル詳細を開くと、`show()` が全部の書籍を新しい順にしてジャンルと一緒に渡すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_show_passes_all_books_when_ten_exist(): void
    {
        $member = User::factory()
            ->create();
        [$openedGenre, $booksByDay] = $this->prepareGenreAndBooks();

        $response = $this->actingAs($member)
            ->get("/genres/{$openedGenre->id}");

        $shownGenre = $response->viewData('genre');
        $expectedBookIds = $booksByDay->sortKeysDesc()
            ->pluck('id')
            ->all();
        $shownBookIds = $response->viewData('books')
            ->pluck('id')
            ->all();
        $response->assertOk();
        $response->assertViewIs('genres.show');
        $this->assertTrue($shownGenre->is($openedGenre));
        $this->assertSame($expectedBookIds, $shownBookIds);
    }

    /**
     * 開くジャンルに1ページの件数より1冊多い書籍が紐付いているときに、会員がジャンル詳細を開くと、`show()` がいちばん古い書籍を1ページ目から外すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_show_passes_ten_books_when_eleven_exist(): void
    {
        $member = User::factory()
            ->create();
        [$openedGenre, $booksByDay] = $this->prepareGenreAndBooks(11);

        $response = $this->actingAs($member)
            ->get("/genres/{$openedGenre->id}");

        $oldestBook = $booksByDay[1];
        $response->assertOk();
        $response->assertViewIs('genres.show');
        $shownBooks = $response->viewData('books');
        $shownBookIds = $shownBooks->pluck('id');
        $this->assertCount(10, $shownBooks);
        $this->assertNotContains($oldestBook->id, $shownBookIds);
    }

    /**
     * ほかのジャンルにだけ書籍が紐付いているときに、会員がジャンル詳細を開くと、`show()` がほかのジャンルの書籍を渡さないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_show_excludes_books_of_other_genres(): void
    {
        $member = User::factory()
            ->create();
        [$openedGenre] = $this->prepareGenreAndBooks(isLinkedToOpenedGenre: false);

        $response = $this->actingAs($member)
            ->get("/genres/{$openedGenre->id}");

        $response->assertOk();
        $response->assertViewIs('genres.show');
        $this->assertCount(0, $response->viewData('books'));
    }

    /**
     * ジャンルが1つあるときに、会員がジャンル編集の画面を開くと、`edit()` がそのジャンルを渡して編集の画面を返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_edit_passes_genre(): void
    {
        $member = User::factory()
            ->create();
        $genre = Genre::factory()
            ->create();

        $response = $this->actingAs($member)
            ->get("/genres/{$genre->id}/edit");

        $response->assertOk();
        $response->assertViewIs('genres.edit');
        $this->assertSame($genre->id, $response->viewData('genre')->id);
    }

    /**
     * ジャンルがあるときに、会員がそのジャンルの名前を変えると、`update()` がジャンルの名前を変え、成功の文言と一緒にジャンル一覧の画面に移すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_renames_genre(): void
    {
        $member = User::factory()
            ->create();
        $genreValues = [
            'name' => '小説',
        ];
        $genre = Genre::factory()
            ->create($genreValues);
        $overrides = [
            'name' => '文学',
        ];
        $values = $this->prepareValues($overrides);

        $response = $this->actingAs($member)
            ->put("/genres/{$genre->id}", $values);

        $expectedGenre = [
            'id' => $genre->id,
            'name' => '文学',
        ];
        $response->assertStatus(302);
        $response->assertRedirect('/genres');
        $this->assertDatabaseHas('genres', $expectedGenre);
        $response->assertSessionHas('success', 'ジャンルを更新しました。');
    }

    /**
     * 会員がジャンルの名前を変え、入力チェックの後、保存する前にほかのジャンルが同じ名前になると、`update()` が名前の欄の誤りにしてジャンル編集の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_returns_name_error_on_unique_violation(): void
    {
        $member = User::factory()
            ->create();
        $genreValues = [
            'name' => '小説',
        ];
        $genre = Genre::factory()
            ->create($genreValues);
        $overrides = [
            'name' => '文学',
        ];
        $values = $this->prepareValues($overrides);
        // ほかのジャンルの名前を同時に変える操作をテストで起こせないので、入力チェックの後、ジャンルを保存する直前に同じ名前のほかのジャンルを入れる。
        $addSameNameGenre = function (Genre $updatingGenre) {
            $sameNameGenreValues = [
                'name' => $updatingGenre->name,
            ];
            $createGenre = fn () => Genre::factory()
                ->create($sameNameGenreValues);
            Genre::withoutEvents($createGenre);
        };
        Genre::updating($addSameNameGenre);

        $response = $this->actingAs($member)
            ->from("/genres/{$genre->id}/edit")
            ->put("/genres/{$genre->id}", $values);

        $expectedErrors = [
            'name' => 'このジャンル名はすでに登録されているため、別のジャンル名を入力してください。',
        ];
        $response->assertRedirect("/genres/{$genre->id}/edit");
        $response->assertSessionHasErrors($expectedErrors);
    }

    /**
     * ジャンルがあるときに、会員がそのジャンルの名前を空にして更新すると、`update()` が名前を変えないままジャンル編集の画面に戻すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_rejects_invalid_values(): void
    {
        $member = User::factory()
            ->create();
        $genreValues = [
            'name' => '小説',
        ];
        $genre = Genre::factory()
            ->create($genreValues);
        $overrides = [
            'name' => '',
        ];
        $values = $this->prepareValues($overrides);

        $response = $this->actingAs($member)
            ->from("/genres/{$genre->id}/edit")
            ->put("/genres/{$genre->id}", $values);

        $expectedGenre = [
            'id' => $genre->id,
            'name' => '小説',
        ];
        $response->assertStatus(302);
        $response->assertRedirect("/genres/{$genre->id}/edit");
        $this->assertDatabaseHas('genres', $expectedGenre);
    }

    /**
     * 書籍が紐付いていないジャンルがあるときに、会員がそのジャンルを削除すると、`destroy()` がジャンルを消し、成功の文言と一緒にジャンル一覧の画面に移すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_destroy_deletes_genre_without_books(): void
    {
        $member = User::factory()
            ->create();
        $genre = Genre::factory()
            ->create();
        // ほかのジャンルは消えないことを確かめるため、消さないジャンルを1件用意する。
        $otherGenre = Genre::factory()
            ->create();

        $response = $this->actingAs($member)
            ->delete("/genres/{$genre->id}");

        $deletedGenre = [
            'id' => $genre->id,
        ];
        $remainingGenre = [
            'id' => $otherGenre->id,
        ];
        $response->assertStatus(302);
        $response->assertRedirect('/genres');
        $this->assertDatabaseMissing('genres', $deletedGenre);
        $this->assertDatabaseHas('genres', $remainingGenre);
        $response->assertSessionHas('success', 'ジャンルを削除しました。');
    }

    /**
     * 書籍が1冊紐付いたジャンルがあるときに、会員がそのジャンルを削除すると、`destroy()` がジャンルを残し、消せないことを知らせる文言と一緒にジャンル一覧の画面に移すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_destroy_keeps_genre_with_books(): void
    {
        $member = User::factory()
            ->create();
        $genre = Genre::factory()
            ->create();
        Book::factory()
            ->hasAttached($genre)
            ->create();

        $response = $this->actingAs($member)
            ->delete("/genres/{$genre->id}");

        $remainingGenre = [
            'id' => $genre->id,
        ];
        $response->assertStatus(302);
        $response->assertRedirect('/genres');
        $this->assertDatabaseHas('genres', $remainingGenre);
        $response->assertSessionHas('error', '書籍が紐付いているジャンルは削除できません。');
    }

    /**
     * 会員が書籍の紐付いていないジャンルを削除し、消す直前に書籍が紐付くと、`destroy()` がジャンルを残し、消せないことを知らせる文言と一緒にジャンル一覧の画面に移すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_destroy_keeps_genre_on_foreign_key_violation(): void
    {
        $member = User::factory()
            ->create();
        $genre = Genre::factory()
            ->create();
        $book = Book::factory()
            ->create();
        // 同時に送られた書籍の紐付けをテストで起こせないので、書籍が紐付いていないとアプリが確かめた後、ジャンルを消す直前に書籍を紐付ける。
        $attachBook = fn (Genre $deletingGenre) => $book->genres()
            ->attach($deletingGenre->id);
        Genre::deleting($attachBook);

        $response = $this->actingAs($member)
            ->delete("/genres/{$genre->id}");

        $remainingGenre = [
            'id' => $genre->id,
        ];
        $response->assertRedirect('/genres');
        $this->assertDatabaseHas('genres', $remainingGenre);
        $response->assertSessionHas('error', '書籍が紐付いているジャンルは削除できません。');
    }

    /**
     * 書籍の紐付けではない理由でデータベースに止められたときに、会員が書籍の紐付いていないジャンルを削除すると、`destroy()` がサーバーのエラーを返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_destroy_rethrows_other_query_exception(): void
    {
        $member = User::factory()
            ->create();
        $genre = Genre::factory()
            ->create();
        // 書籍が紐付いていると伝えるのは書籍が紐付いたときだけなので、それ以外のエラー（1213）では 500 になることを確かめる。
        $message = 'Deadlock found when trying to get lock';
        $previous = new PDOException($message);
        $previous->errorInfo = ['40001', 1213, $message];
        $exception = new QueryException('mysql', 'delete from `genres`', [], $previous);
        Genre::deleting(fn () => throw $exception);

        $response = $this->actingAs($member)
            ->delete("/genres/{$genre->id}");

        $response->assertInternalServerError();
    }

    /**
     * ジャンルの入力規則を全部守った値を作り、渡した値で上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  規則を全部守った値から変える入力項目と値の組
     * @return array<string, mixed> ジャンルの登録と更新で送る値
     */
    private function prepareValues(array $overrides = []): array
    {
        $values = [
            'name' => '小説',
        ];

        return array_merge($values, $overrides);
    }

    /**
     * 画面で開くジャンルとほかのジャンルを作り、どちらかに紐付けた書籍を作って、開くジャンルと書籍を返す。
     *
     * @param  int  $bookCount  作る書籍の件数
     * @param  bool  $isLinkedToOpenedGenre  画面で開くジャンルに書籍を紐付けるか（`false` ならほかのジャンルに紐付ける）
     * @return array{0: Genre, 1: Collection<int, Book>} 画面で開くジャンルと作った書籍の組（書籍のキーは登録した日）
     */
    private function prepareGenreAndBooks(int $bookCount = 10, bool $isLinkedToOpenedGenre = true): array
    {
        [$openedGenre, $otherGenre] = Genre::factory()
            ->count(2)
            ->create();
        $linkedGenre = $isLinkedToOpenedGenre ? $openedGenre : $otherGenre;
        $createBookOnDay = function (int $day) use ($linkedGenre) {
            $bookValues = [
                'created_at' => sprintf('2026-12-%02d 10:00:00', $day),
            ];
            $book = Book::factory()
                ->hasAttached($linkedGenre)
                ->create($bookValues);

            return [
                $day => $book,
            ];
        };
        // 登録日の新しい順に並ぶことを確かめるため、登録日の順を番号の順と違う順にする。
        // いちばん古い12月1日の書籍を最初か最後にすると、番号の順に並べても1ページ目から外れて気づけないため、途中に置く。
        $booksByDay = collect([3, 10, 11, 7, 5, 9, 1, 2, 8, 4, 6])->take($bookCount)
            ->mapWithKeys($createBookOnDay);

        return [$openedGenre, $booksByDay];
    }
}
