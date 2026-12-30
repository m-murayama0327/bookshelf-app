<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FavoriteSeeder extends Seeder
{
    /**
     * すでにあるお気に入りを残したまま、会員ごとに決めた書籍をお気に入りに足す。
     *
     * @return void 返す値はない
     */
    public function run(): void
    {
        // 要件の3〜5冊のうち、いちばん少ない3冊といちばん多い5冊の両方が画面で見えるように、山田を5冊、鈴木と佐藤を4冊、田中と高橋を3冊にする。
        $favoriteIsbnsByEmail = [
            // 山田：吾輩は猫である、リーダブルコード、サピエンス全史、Clean Code、コンテナ物語の5冊をお気に入りにする。
            'yamada@example.com' => ['9784101010014', '9784873115658', '9784309226712', '9784048930598', '9784822251468'],
            // 鈴木：人を動かす、坊っちゃん、嫌われる勇気、FACTFULNESS の4冊をお気に入りにする。
            'suzuki@example.com' => ['9784422100524', '9784101010021', '9784478025819', '9784822289607'],
            // 田中：リーダブルコード、7つの習慣、火花の3冊をお気に入りにする。
            'tanaka@example.com' => ['9784873115658', '9784863940246', '9784163902302'],
            // 佐藤：吾輩は猫である、Clean Code、FACTFULNESS、コンテナ物語の4冊をお気に入りにする。
            'sato@example.com' => ['9784101010014', '9784048930598', '9784822289607', '9784822251468'],
            // 高橋：人を動かす、サピエンス全史、嫌われる勇気の3冊をお気に入りにする。
            'takahashi@example.com' => ['9784422100524', '9784309226712', '9784478025819'],
        ];

        // 会員と書籍の番号はデータベースに入れた順で変わるため、会員をメールアドレスで、書籍を ISBN で探す。
        $usersByEmail = User::all()
            ->keyBy('email');
        $bookIdsByIsbn = Book::pluck('id', 'isbn');

        $addFavorites = function (array $isbns, string $email) use ($usersByEmail, $bookIdsByIsbn) {
            $bookIds = $bookIdsByIsbn->only($isbns)
                ->values();
            $usersByEmail[$email]->favoriteBooks()
                ->syncWithoutDetaching($bookIds);
        };

        DB::transaction(fn () => collect($favoriteIsbnsByEmail)->each($addFavorites));
    }
}
