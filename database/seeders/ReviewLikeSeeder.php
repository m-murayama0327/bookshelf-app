<?php

namespace Database\Seeders;

use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReviewLikeSeeder extends Seeder
{
    /**
     * 会員とレビューの初期データに、レビューごとに0〜3人の会員のいいねを、レビューを書いた会員を除き、すでにある紐付けを消さずに足す。
     *
     * いいねの数は、0〜3人のレビューが画面で見えるように、レビューを番号の順に並べて0、1、2、3人の順に繰り返して決める。
     * いいねする会員は、書いた会員を選ばないように、会員を山田、鈴木、田中、佐藤、高橋の順に並べた輪の中で、書いた会員の次の会員から順に選ぶ。
     *
     * @return void 返す値はない
     */
    public function run(): void
    {
        $emails = ['yamada@example.com', 'suzuki@example.com', 'tanaka@example.com', 'sato@example.com', 'takahashi@example.com'];
        $userIdsByEmail = User::whereIn('email', $emails)->pluck('id', 'email');
        $userIds = collect($emails)->map(fn (string $email) => $userIdsByEmail[$email]);
        $reviews = Review::orderBy('id')
            ->get();
        $addLikes = function (Review $review, int $index) use ($userIds) {
            $likerIds = collect([1, 2, 3])->take($index % 4)
                ->map(fn (int $step) => $userIds[($userIds->search($review->user_id) + $step) % $userIds->count()])
                ->all();
            $review->likedByUsers()
                ->syncWithoutDetaching($likerIds);
        };

        DB::transaction(fn () => $reviews->each($addLikes));
    }
}
