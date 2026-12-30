<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FavoriteSeeder extends Seeder
{
    /**
     * 会員と書籍の初期データに、会員ごとに決めた3〜5冊のお気に入りを、すでにある紐付けを消さずに足す。
     *
     * 冊数は、要件の3〜5冊の下限と上限が画面で見えるように、山田を5冊、鈴木と佐藤を4冊、田中と高橋を3冊にした。
     * 番号は入れた順で変わるため、会員はメールアドレスで、書籍は ISBN で探す。
     *
     * @return void 返す値はない
     */
    public function run(): void
    {
        $favoriteIsbnsByEmail = [
            // 山田：吾輩は猫である、リーダブルコード、サピエンス全史、Clean Code、コンテナ物語
            'yamada@example.com' => ['9784101010014', '9784873115658', '9784309226712', '9784048930598', '9784822251468'],
            // 鈴木：人を動かす、坊っちゃん、嫌われる勇気、FACTFULNESS
            'suzuki@example.com' => ['9784422100524', '9784101010021', '9784478025819', '9784822289607'],
            // 田中：リーダブルコード、7つの習慣、火花
            'tanaka@example.com' => ['9784873115658', '9784863940246', '9784163902302'],
            // 佐藤：吾輩は猫である、Clean Code、FACTFULNESS、コンテナ物語
            'sato@example.com' => ['9784101010014', '9784048930598', '9784822289607', '9784822251468'],
            // 高橋：人を動かす、サピエンス全史、嫌われる勇気
            'takahashi@example.com' => ['9784422100524', '9784309226712', '9784478025819'],
        ];

        $usersByEmail = User::all()->keyBy('email');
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
