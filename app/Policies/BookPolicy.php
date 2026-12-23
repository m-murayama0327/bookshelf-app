<?php

namespace App\Policies;

use App\Models\Book;
use App\Models\User;

class BookPolicy
{
    /**
     * ログイン中の会員が書籍の登録者なら、書籍の更新（編集の画面を開くことを含む）を許す。
     *
     * @param  User  $user  ログイン中の会員
     * @param  Book  $book  更新する書籍
     * @return bool 登録者なら `true`
     */
    public function update(User $user, Book $book): bool
    {
        return $user->id === $book->user_id;
    }

    /**
     * ログイン中の会員が書籍の登録者なら、書籍の削除を許す。
     *
     * @param  User  $user  ログイン中の会員
     * @param  Book  $book  削除する書籍
     * @return bool 登録者なら `true`
     */
    public function delete(User $user, Book $book): bool
    {
        return $user->id === $book->user_id;
    }
}
