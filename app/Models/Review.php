<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Review extends Model
{
    use HasFactory;

    protected $fillable = [
        'rating',
        'comment',
    ];

    /**
     * レビューを書いた会員を返す。
     *
     * @return BelongsTo レビューを書いた会員
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * レビューした書籍を返す。
     *
     * @return BelongsTo レビューした書籍
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * レビューにいいねした会員を返す。
     *
     * 中間のテーブルの名前を `review_likes` と渡すのは、Laravel が名前から決める `review_user` ではなく、要件で決まったテーブルを使うため。
     *
     * @return BelongsToMany レビューにいいねした会員の一覧
     */
    public function likedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'review_likes');
    }
}
