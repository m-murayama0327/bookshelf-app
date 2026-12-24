<?php

namespace App\Services;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;

class FavoriteService
{
    /**
     * 会員が書籍をお気に入りにしていれば外し、していなければ足して、足したかを返す。
     *
     * @param  User  $user  お気に入りのボタンを押した会員
     * @param  Book  $book  お気に入りのボタンを押された書籍
     * @return bool お気に入りに足したら `true`、外したら `false`
     *
     * @throws QueryException 確かめの後に書籍が消され、データベースの外部キーの制約に止められたとき
     */
    public function toggle(User $user, Book $book): bool
    {
        $isFavorite = $user->favoriteBooks()
            ->whereKey($book->id)
            ->exists();

        if ($isFavorite) {
            $user->favoriteBooks()
                ->detach($book->id);

            return false;
        }

        try {
            $user->favoriteBooks()
                ->attach($book->id);
        } catch (UniqueConstraintViolationException) {
            // 確かめた後に同じお気に入りが同時に足されたときは、押した結果のとおりお気に入りにある状態なので、追加として扱う。
        }

        return true;
    }
}
