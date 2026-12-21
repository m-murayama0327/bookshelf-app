<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    /**
     * 会員が登録した書籍を返す。
     *
     * @return HasMany 会員が登録した書籍の一覧
     */
    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    /**
     * 会員が書いたレビューを返す。
     *
     * @return HasMany 会員が書いたレビューの一覧
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * 会員がお気に入りにした書籍を、お気に入りに足した日時と一緒に返す。
     *
     * 中間のテーブルの名前を `favorites` と渡すのは、Laravel が名前から決める `book_user` ではなく、要件で決まったテーブルを使うため。
     *
     * @return BelongsToMany 会員がお気に入りにした書籍の一覧
     */
    public function favoriteBooks(): BelongsToMany
    {
        return $this->belongsToMany(Book::class, 'favorites')->withTimestamps();
    }

    /**
     * 会員がいいねしたレビューを返す。
     *
     * 中間のテーブルの名前を `review_likes` と渡すのは、Laravel が名前から決める `review_user` ではなく、要件で決まったテーブルを使うため。
     *
     * @return BelongsToMany 会員がいいねしたレビューの一覧
     */
    public function likedReviews(): BelongsToMany
    {
        return $this->belongsToMany(Review::class, 'review_likes');
    }
}
