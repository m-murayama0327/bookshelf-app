<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
}
