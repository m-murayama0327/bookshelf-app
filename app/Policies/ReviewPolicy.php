<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    /**
     * ログイン中の会員がレビューの投稿者なら、レビューの更新（編集の画面を開くことを含む）を許す。
     *
     * @param  User  $user  ログイン中の会員
     * @param  Review  $review  更新するレビュー
     * @return bool 投稿者なら `true`
     */
    public function update(User $user, Review $review): bool
    {
        return $user->id === $review->user_id;
    }

    /**
     * ログイン中の会員がレビューの投稿者なら、レビューの削除を許す。
     *
     * @param  User  $user  ログイン中の会員
     * @param  Review  $review  削除するレビュー
     * @return bool 投稿者なら `true`
     */
    public function delete(User $user, Review $review): bool
    {
        return $user->id === $review->user_id;
    }
}
