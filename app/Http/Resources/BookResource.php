<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookResource extends JsonResource
{
    /**
     * 公開 API の応答に入れる書籍の項目を返す。
     *
     * @param  Request  $request  公開 API に送られたリクエスト
     * @return array<string, mixed> 項目の名前と値の組
     */
    public function toArray(Request $request): array
    {
        // `withAvg()` の平均評価は PHP に小数の文字列で渡るため、API を使う側が数として扱えるように数に変える。
        // `(float)` は `null` を `0.0` に変えるため、レビューのない書籍を0点と取り違えないように `null` のまま返す。
        $averageRating = $this->reviews_avg_rating === null ? null : (float) $this->reviews_avg_rating;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'author' => $this->author,
            'isbn' => $this->isbn,
            'published_date' => $this->published_date?->format('Y-m-d'),
            'description' => $this->description,
            'image_url' => $this->image_url,
            'genres' => GenreResource::collection($this->genres),
            'reviews_avg_rating' => $averageRating,
            'reviews_count' => $this->reviews_count,
            'reviews' => ReviewResource::collection($this->whenLoaded('reviews')),
        ];
    }
}
