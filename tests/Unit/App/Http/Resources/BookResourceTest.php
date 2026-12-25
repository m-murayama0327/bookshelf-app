<?php

namespace Tests\Unit\App\Http\Resources;

use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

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
            ->create($bookValues);
        $lowerReview = [
            'book_id' => $createdBook->id,
            'rating' => 4,
        ];
        $higherReview = [
            'book_id' => $createdBook->id,
            'rating' => 5,
        ];
        Review::factory()
            ->count(2)
            ->sequence($lowerReview, $higherReview)
            ->create();
        $book = Book::with('genres')
            ->withRatingSummary()
            ->findOrFail($createdBook->id);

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
     * レビューのない書籍を渡すと、`toArray()` が平均評価を `null` のまま返すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_to_array_keeps_null_rating_for_book_without_reviews(): void
    {
        $createdBook = Book::factory()
            ->create();
        // `(float)` で `null` を `0.0` に変える誤りがあると平均評価が `0.0` になってテストが落ちるため、レビューのない書籍を読む。
        $book = Book::with('genres')
            ->withRatingSummary()
            ->findOrFail($createdBook->id);

        $items = (new BookResource($book))->resolve();

        $this->assertArrayHasKey('reviews_avg_rating', $items);
        $this->assertNull($items['reviews_avg_rating']);
    }
}
