<?php

namespace Tests\Unit\App\Http\Resources;

use App\Http\Resources\BookResource;
use App\Http\Resources\ReviewResource;
use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;
use Throwable;

class BookResourceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * ジャンルとレビューのある書籍を渡すと、`toArray()` が決めた項目だけを返し、平均評価を数にして返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_to_array_returns_defined_items_with_numeric_rating(): void
    {
        [$book, $genre] = $this->prepareBookAndGenre();

        $items = (new BookResource($book))->resolve();

        $genreItems = ($items['genres'] ?? null)?->resolve();
        $expectedGenreItem = [
            'id' => $genre->id,
            'name' => '小説',
        ];
        $this->assertSame([$expectedGenreItem], $genreItems);
        $itemsWithoutGenres = Arr::except($items, ['genres']);
        $expectedItems = [
            'id' => $book->id,
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
            'isbn' => '9784101010014',
            'published_date' => '2026-12-20',
            'description' => '名前のない猫が、人間たちの暮らしを語る小説。',
            'image_url' => 'https://placehold.co/200x300/e2e8f0/475569?text=1',
            'reviews_avg_rating' => 4.5,
            'reviews_count' => 2,
        ];
        $this->assertSame($expectedItems, $itemsWithoutGenres);
    }

    /**
     * レビューを一緒に読んだ書籍を渡すと、`toArray()` が書籍のレビューを `ReviewResource` で変えて返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_to_array_returns_loaded_reviews(): void
    {
        $createdBook = Book::factory()
            ->create();
        // レビューが全部返ることを確かめるため、レビューを2件書く。
        Review::factory()
            ->count(2)
            ->for($createdBook)
            ->create();
        $book = Book::with(['genres', 'reviews.user'])
            ->findOrFail($createdBook->id);

        $items = (new BookResource($book))->resolve();

        $reviewItems = ($items['reviews'] ?? null)?->resolve();
        $expectedReviewItems = ReviewResource::collection($book->reviews)
            ->resolve();
        $this->assertSame($expectedReviewItems, $reviewItems);
    }

    /**
     * レビューのない書籍を渡すと、`toArray()` が平均評価を `null` のまま返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_to_array_keeps_null_rating_for_book_without_reviews(): void
    {
        $createdBook = Book::factory()
            ->create();
        // 平均評価が `0.0` に変わらず `null` のまま返ることを確かめるため、レビューのない書籍を読む。
        $book = Book::with('genres')
            ->withRatingSummary()
            ->findOrFail($createdBook->id);

        $items = (new BookResource($book))->resolve();

        $this->assertArrayHasKey('reviews_avg_rating', $items);
        $this->assertNull($items['reviews_avg_rating']);
    }

    /**
     * 出版日のない書籍を渡すと、`toArray()` が出版日を `null` のまま返し、ほかの項目を書籍の値のとおりに返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_published_date_is_null_when_missing(): void
    {
        $overrides = [
            'published_date' => null,
        ];
        [$book, $genre] = $this->prepareBookAndGenre($overrides);
        $items = [];
        $error = null;

        try {
            $items = (new BookResource($book))->resolve();
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $this->assertNull($error);
        $this->assertArrayHasKey('published_date', $items);
        $this->assertNull($items['published_date']);
        $genreItems = ($items['genres'] ?? null)?->resolve();
        $expectedGenreItem = [
            'id' => $genre->id,
            'name' => '小説',
        ];
        $this->assertSame([$expectedGenreItem], $genreItems);
        $otherItems = Arr::except($items, ['published_date', 'genres']);
        $expectedItems = [
            'id' => $book->id,
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
            'isbn' => '9784101010014',
            'description' => '名前のない猫が、人間たちの暮らしを語る小説。',
            'image_url' => 'https://placehold.co/200x300/e2e8f0/475569?text=1',
            'reviews_avg_rating' => 4.5,
            'reviews_count' => 2,
        ];
        $this->assertSame($expectedItems, $otherItems);
    }

    /**
     * ジャンルを結んでレビューを2件書いた書籍を作り、ジャンル、平均評価、レビューの件数と一緒に読んで、結んだジャンルと返す。
     *
     * @param  array<string, mixed>  $overrides  基準の書籍の値から変えるカラムと値の組
     * @return array{0: Book, 1: Genre} 読んだ書籍と結んだジャンル
     */
    private function prepareBookAndGenre(array $overrides = []): array
    {
        $genreValues = [
            'name' => '小説',
        ];
        $genre = Genre::factory()
            ->create($genreValues);
        $bookValues = [
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
            'isbn' => '9784101010014',
            'published_date' => '2026-12-20',
            'description' => '名前のない猫が、人間たちの暮らしを語る小説。',
            'image_url' => 'https://placehold.co/200x300/e2e8f0/475569?text=1',
        ];
        $createdBook = Book::factory()
            ->hasAttached($genre)
            ->create(array_merge($bookValues, $overrides));
        $lowerReviewValues = [
            'book_id' => $createdBook->id,
            'rating' => 4,
        ];
        $higherReviewValues = [
            'book_id' => $createdBook->id,
            'rating' => 5,
        ];
        Review::factory()
            ->count(2)
            ->sequence($lowerReviewValues, $higherReviewValues)
            ->create();
        $book = Book::with('genres')
            ->withRatingSummary()
            ->findOrFail($createdBook->id);

        return [$book, $genre];
    }
}
