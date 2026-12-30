<?php

namespace App\Services;

use App\Models\Review;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;

class ReviewLikeService
{
    /**
     * レビューに会員のいいねを足すか外し、足したかどうかを返す。
     *
     * @param  User  $user  いいねを押した会員
     * @param  Review  $review  いいねを押されたレビュー
     * @return bool いいねを足したら `true`、外したら `false`
     *
     * @throws QueryException レビューが消されているなどの理由でデータベースが保存を止めたとき
     */
    public function toggle(User $user, Review $review): bool
    {
        $isLiked = $user->likedReviews()
            ->whereKey($review->id)
            ->exists();

        if ($isLiked) {
            $user->likedReviews()
                ->detach($review->id);

            return false;
        }

        try {
            $user->likedReviews()
                ->attach($review->id);
        } catch (UniqueConstraintViolationException) {
            // いいねがないと確かめた後、足す前に同じいいねが足されても、レビューにいいねは付いているので、追加できたものとして扱う。
        }

        return true;
    }
}
