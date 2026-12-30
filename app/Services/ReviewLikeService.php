<?php

namespace App\Services;

use App\Models\Review;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;

class ReviewLikeService
{
    /**
     * 会員がレビューにいいねしていれば外し、していなければ足して、足したかを返す。
     *
     * @param  User  $user  いいねを押した会員
     * @param  Review  $review  いいねを押されたレビュー
     * @return bool いいねを足したら `true`、外したら `false`
     *
     * @throws QueryException 確かめの後にレビューが消され、データベースの外部キーの制約に止められたとき
     */
    public function toggle(User $user, Review $review): bool
    {
        $isLiked = $user->likedReviews()
            ->whereKey($review->id)
            ->exists();

        if ($isLiked) {
            $user->likedReviews()->detach($review->id);

            return false;
        }

        try {
            $user->likedReviews()->attach($review->id);
        } catch (UniqueConstraintViolationException) {
            // 確かめた後に同じいいねが同時に足されたときは、押した結果のとおりいいねがある状態なので、追加として扱う。
        }

        return true;
    }
}
