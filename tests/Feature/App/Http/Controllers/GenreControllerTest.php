<?php

namespace Tests\Feature\App\Http\Controllers;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $member = User::factory()->create();
        [$genreWithBook, $genreWithoutBook] = Genre::factory()->count(2)->create();
        // 紐付く書籍のないジャンルも作るのは、ジャンルごとに数えずに全部のジャンルに同じ数を付ける誤りを見分けるため。
        Book::factory()->hasAttached($genreWithBook)->create();

        $response = $this->actingAs($member)->get('/genres');

        $response->assertOk();
        $response->assertViewIs('genres.index');
        $shownGenres = $response->viewData('genres');
        $this->assertCount(2, $shownGenres);
        $this->assertSame(1, $shownGenres->firstWhere('id', $genreWithBook->id)->books_count);
        $this->assertSame(0, $shownGenres->firstWhere('id', $genreWithoutBook->id)->books_count);
        $this->assertSame([$genreWithBook->id, $genreWithoutBook->id], $shownGenres->pluck('id')->all());
    }
}
