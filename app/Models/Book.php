<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'author',
        'isbn',
        'published_date',
        'description',
        'image_url',
    ];

    /**
     * 書籍を登録した会員を返す。
     *
     * @return BelongsTo 書籍を登録した会員
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 書籍に紐付くジャンルを返す。
     *
     * @return BelongsToMany 書籍に紐付くジャンルの一覧
     */
    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class);
    }

    /**
     * 書籍のレビューを返す。
     *
     * @return HasMany 書籍のレビューの一覧
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * 書籍を登録した日時の新しい順に並べ、同じ日時の書籍は番号の大きい順に並べる。
     *
     * @param  Builder  $query  並べる書籍を読むクエリ
     * @return void 返す値はない
     */
    public function scopeLatestFirst(Builder $query): void
    {
        // 同じ秒に登録した書籍でも開くたびに同じ並びになるように、登録した日時の後に番号でも並べる。
        $query->latest()->orderByDesc('id');
    }

    /**
     * レビューの平均評価と件数を付け、レビューのある書籍を平均評価の高い順に並べ、同じ平均評価の書籍は番号の小さい順に並べる。
     *
     * @param  Builder  $query  並べる書籍を読むクエリ
     * @return void 返す値はない
     */
    public function scopeRanked(Builder $query): void
    {
        $query->withAvg('reviews', 'rating')
            // ランキングの画面にレビューの件数を出すため、書籍ごとにレビューの件数を数えて付ける。
            ->withCount('reviews')
            // レビューのない書籍は平均評価がなく順位を付けられないため、レビューのある書籍だけを残す。
            ->has('reviews')
            ->orderByDesc('reviews_avg_rating')
            // 同じ平均評価の書籍でも開くたびに同じ並びになるように、平均評価の後に番号でも並べる。
            ->orderBy('id');
    }
}
