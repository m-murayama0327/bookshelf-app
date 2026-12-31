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

    protected $fillable = ['title', 'author', 'isbn', 'published_date', 'description', 'image_url'];

    protected $casts = [
        'published_date' => 'date',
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
        // データベースは並べ方を指定しない行の順を決めないため、開くたびに同じ並びになるようにジャンルを番号の小さい順に並べる。
        return $this->belongsToMany(Genre::class)
            ->orderBy('id');
    }

    /**
     * 書籍のレビューを返す。
     *
     * @return HasMany 書籍のレビューの一覧
     */
    public function reviews(): HasMany
    {
        // データベースは並べ方を指定しない行の順を決めないため、開くたびに同じ並びになるようにレビューを番号の小さい順に並べる。
        return $this->hasMany(Review::class)
            ->orderBy('id');
    }

    /**
     * キーワードがタイトルか著者に含まれる書籍に絞る。
     *
     * @param  Builder  $query  絞る書籍を読むクエリ
     * @param  string  $keyword  タイトルか著者に含まれるかを探す語
     * @return void 返す値はない
     */
    public function scopeSearch(Builder $query, string $keyword): void
    {
        // `LIKE` は `%` を「何文字でもよい」、`_` を「どの1文字でもよい」という記号として読むため、キーワードの `%` と `_` を文字のまま探すように、前に `\` を付ける。
        // `LIKE` は `\` を次の記号を文字のまま読ませる印として使うため、キーワードの `\` も文字のまま探すように、前に `\` を付ける。
        $escapedKeyword = addcslashes($keyword, '\\%_');
        $pattern = "%{$escapedKeyword}%";
        $query->where('title', 'like', $pattern)
            ->orWhere('author', 'like', $pattern);
    }

    /**
     * 指定されたジャンルに紐付く書籍に絞る。
     *
     * @param  Builder  $query  絞る書籍を読むクエリ
     * @param  int  $genreId  絞るジャンルの番号
     * @return void 返す値はない
     */
    public function scopeInGenre(Builder $query, int $genreId): void
    {
        $query->whereHas('genres', fn (Builder $genreQuery) => $genreQuery->whereKey($genreId));
    }

    /**
     * 選ばれた並び順に書籍を並べる。
     *
     * @param  Builder  $query  並べる書籍を読むクエリ
     * @param  string  $sort  並び順の値（`newest`、`oldest`、`title`、`rating` のどれか）
     * @return void 返す値はない
     */
    public function scopeSortBy(Builder $query, string $sort): void
    {
        // データベースは並べる値が同じ行の順を決めないため、開くたびに同じ並びになるように番号でも並べる。
        match ($sort) {
            'newest' => $query->latestFirst(),
            'oldest' => $query->oldest()
                ->orderBy('id'),
            'title' => $query->orderBy('title')
                ->orderBy('id'),
            // レビューのない書籍は平均評価が `null` で、MySQL は大きい順に並べると `null` を最後に置くため、最後に回す指定は付けない。
            'rating' => $query->withAvg('reviews', 'rating')
                ->orderByDesc('reviews_avg_rating')
                ->orderBy('id'),
        };
    }

    /**
     * 書籍を登録した日時の新しい順に並べる。
     *
     * @param  Builder  $query  並べる書籍を読むクエリ
     * @return void 返す値はない
     */
    public function scopeLatestFirst(Builder $query): void
    {
        // データベースは並べる値が同じ行の順を決めないため、開くたびに同じ並びになるように番号でも並べる。
        $query->latest()
            ->orderByDesc('id');
    }

    /**
     * レビューのある書籍を平均評価の高い順に並べる。
     *
     * @param  Builder  $query  並べる書籍を読むクエリ
     * @return void 返す値はない
     */
    public function scopeRanked(Builder $query): void
    {
        // 平均評価の高い順に並べるため、書籍ごとに平均評価を付ける。
        // ランキングの画面にレビューの件数を出すため、書籍ごとに件数も付ける。
        $query->withRatingSummary()
            // レビューのない書籍は平均評価がなく順位を付けられないため、レビューのある書籍だけを残す。
            ->has('reviews')
            ->orderByDesc('reviews_avg_rating')
            // データベースは並べる値が同じ行の順を決めないため、開くたびに同じ並びになるように番号でも並べる。
            ->orderBy('id');
    }

    /**
     * 書籍ごとにレビューの平均評価と件数を付ける。
     *
     * @param  Builder  $query  平均評価と件数を付ける書籍を読むクエリ
     * @return void 返す値はない
     */
    public function scopeWithRatingSummary(Builder $query): void
    {
        $query->withAvg('reviews', 'rating')
            ->withCount('reviews');
    }
}
