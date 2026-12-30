<?php

namespace App\Services;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;

class FavoriteService
{
    /**
     * 会員のお気に入りに書籍を足すか外し、足したかどうかを返す。
     *
     * @param  User  $user  お気に入りのボタンを押した会員
     * @param  Book  $book  お気に入りのボタンを押された書籍
     * @return bool お気に入りに足したら `true`、外したら `false`
     *
     * @throws QueryException 書籍が消されているなどの理由でデータベースが保存を止めたとき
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
            // お気に入りにないと確かめた後、足す前に同じお気に入りが足されても、書籍はお気に入りに入っているので、追加できたものとして扱う。
        }

        return true;
    }
}
