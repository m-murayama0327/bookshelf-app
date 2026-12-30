<?php

namespace Database\Seeders;

use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReviewLikeSeeder extends Seeder
{
    /**
     * すでにあるいいねを残したまま、レビューごとに決めた会員のいいねを足す。
     *
     * @return void 返す値はない
     */
    public function run(): void
    {
        $emails = ['yamada@example.com', 'suzuki@example.com', 'tanaka@example.com', 'sato@example.com', 'takahashi@example.com'];
        $userIdsByEmail = User::whereIn('email', $emails)
            ->pluck('id', 'email');
        $userIds = collect($emails)->map(fn (string $email) => $userIdsByEmail[$email]);
        $reviews = Review::orderBy('id')
            ->get();
        $addLikes = function (Review $review, int $index) use ($userIds) {
            // いいねが0人、1人、2人、3人のレビューを全部画面で見られるように、番号の順に並べたレビューのいいねの数を0、1、2、3人の順で繰り返す。
            $likerIds = collect([1, 2, 3])->take($index % 4)
                // レビューを書いた会員のいいねを付けないように、`$userIds` の中で書いた会員の次の会員から順に選び、最後まで来たら先頭に戻る。
                ->map(fn (int $step) => $userIds[($userIds->search($review->user_id) + $step) % $userIds->count()]);
            $review->likedByUsers()
                ->syncWithoutDetaching($likerIds);
        };

        DB::transaction(fn () => $reviews->each($addLikes));
    }
}
