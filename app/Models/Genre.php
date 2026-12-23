<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Genre extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
    ];

    /**
     * ジャンルに紐付く書籍を返す。
     *
     * @return BelongsToMany ジャンルに紐付く書籍の一覧
     */
    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class);
    }

    /**
     * ジャンルに紐付く書籍が1冊でもあるかを返す。
     *
     * @return bool 紐付く書籍が1冊でもあれば `true`
     */
    public function hasBooks(): bool
    {
        return $this->books()->exists();
    }
}
