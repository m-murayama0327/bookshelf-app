<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReviewSeeder extends Seeder
{
    /**
     * 会員と書籍の初期データに、書籍ごとに決めた会員、評価、コメントの32件のレビューを入れる。
     *
     * 評価は、ランキングで平均評価の高い順の並び、平均評価が同じ書籍の番号の小さい順の並び、ランキングに出ない11位の書籍が画面で見えるように決めた。
     * 番号は入れた順で変わるため、会員はメールアドレスで、書籍は ISBN で探す。
     *
     * @return void 返す値はない
     */
    public function run(): void
    {
        $reviewsByIsbn = [
            // 吾輩は猫である：平均評価をサピエンス全史と同じ 4.50 にして、番号の小さいこちらをランキングの3位にする。
            '9784101010014' => [
                ['email' => 'yamada@example.com', 'rating' => 5, 'comment' => '猫の目から見た人間の姿がおかしくて、何度も笑いました。'],
                ['email' => 'suzuki@example.com', 'rating' => 5, 'comment' => '昔の言葉づかいなのに、読み進めるほど味が出てきます。'],
                ['email' => 'tanaka@example.com', 'rating' => 4, 'comment' => '長い話ですが、猫のつぶやきが楽しく最後まで読めました。'],
                ['email' => 'sato@example.com', 'rating' => 4, 'comment' => '明治の暮らしの様子が分かり、話の背景も面白かったです。'],
            ],
            // 人を動かす：平均評価を 4.67 にして、ランキングの2位にする。
            '9784422100524' => [
                ['email' => 'suzuki@example.com', 'rating' => 5, 'comment' => '人と話すときに気をつけることが具体的に分かりました。'],
                ['email' => 'tanaka@example.com', 'rating' => 5, 'comment' => '仕事の打ち合わせで、相手の話を先に聞くようになりました。'],
                ['email' => 'takahashi@example.com', 'rating' => 4, 'comment' => '古い本ですが、今の職場でも使える話が多いです。'],
            ],
            // リーダブルコード：平均評価を 5.00 にして、ランキングの1位にする。
            '9784873115658' => [
                ['email' => 'tanaka@example.com', 'rating' => 5, 'comment' => '変数の名前の付け方を見直すきっかけになりました。'],
                ['email' => 'sato@example.com', 'rating' => 5, 'comment' => '例のコードが短く、すぐに自分のコードで試せました。'],
                ['email' => 'takahashi@example.com', 'rating' => 5, 'comment' => 'チームの全員に読んでほしい1冊です。'],
            ],
            // 7つの習慣：平均評価を 3.67 にして、ランキングの8位にする。
            '9784863940246' => [
                ['email' => 'yamada@example.com', 'rating' => 4, 'comment' => '仕事の優先順位の付け方を考え直せました。'],
                ['email' => 'sato@example.com', 'rating' => 4, 'comment' => '習慣ごとに章が分かれていて、少しずつ読めました。'],
                ['email' => 'takahashi@example.com', 'rating' => 3, 'comment' => '大事な話ですが、全部を続けるのは難しそうです。'],
            ],
            // 坊っちゃん：平均評価を 3.50 にして、ランキングの9位にする。
            '9784101010021' => [
                ['email' => 'suzuki@example.com', 'rating' => 4, 'comment' => 'まっすぐな主人公の言い分が気持ちよかったです。'],
                ['email' => 'takahashi@example.com', 'rating' => 3, 'comment' => '話は面白いですが、昔の言葉で読むのに時間がかかりました。'],
            ],
            // サピエンス全史：平均評価を吾輩は猫であると同じ 4.50 にして、番号の大きいこちらをランキングの4位にする。
            '9784309226712' => [
                ['email' => 'yamada@example.com', 'rating' => 5, 'comment' => '人類の歴史を大きな流れでつかめました。'],
                ['email' => 'tanaka@example.com', 'rating' => 4, 'comment' => '農業の始まりの見方が新しく、考えさせられました。'],
            ],
            // Clean Code：平均評価を 4.33 にして、ランキングの5位にする。
            '9784048930598' => [
                ['email' => 'yamada@example.com', 'rating' => 5, 'comment' => '関数を小さく分ける理由がよく分かりました。'],
                ['email' => 'suzuki@example.com', 'rating' => 4, 'comment' => '量は多いですが、手元に置いて読み返しています。'],
                ['email' => 'sato@example.com', 'rating' => 4, 'comment' => 'テストを先に書く話が、今の仕事に役立ちました。'],
            ],
            // 嫌われる勇気：平均評価を 3.33 にして、ランキングの10位にする。
            '9784478025819' => [
                ['email' => 'tanaka@example.com', 'rating' => 4, 'comment' => '対話の形なので、難しい考え方も読みやすかったです。'],
                ['email' => 'sato@example.com', 'rating' => 3, 'comment' => '納得できる話と、納得しにくい話が半分ずつでした。'],
                ['email' => 'takahashi@example.com', 'rating' => 3, 'comment' => '考え方は分かりましたが、すぐに実行するのは難しいです。'],
            ],
            // 火花：平均評価をいちばん低い 3.00 にして、ランキングに出ない11位にする。
            '9784163902302' => [
                ['email' => 'yamada@example.com', 'rating' => 3, 'comment' => '芸人の世界の厳しさは伝わりましたが、話が重く感じました。'],
                ['email' => 'suzuki@example.com', 'rating' => 3, 'comment' => '先輩と後輩の会話は良かったですが、結末は好みが分かれそうです。'],
                ['email' => 'tanaka@example.com', 'rating' => 3, 'comment' => '文章はきれいですが、私には少し合いませんでした。'],
            ],
            // FACTFULNESS：平均評価を 3.75 にして、ランキングの7位にする。
            '9784822289607' => [
                ['email' => 'suzuki@example.com', 'rating' => 4, 'comment' => '思い込みで世界を見ていたことに気づきました。'],
                ['email' => 'tanaka@example.com', 'rating' => 4, 'comment' => 'グラフが多く、数字の読み方の練習になりました。'],
                ['email' => 'sato@example.com', 'rating' => 4, 'comment' => 'ニュースの見方が少し変わりました。'],
                ['email' => 'takahashi@example.com', 'rating' => 3, 'comment' => '話は分かりやすいですが、同じ話が何度か出てきます。'],
            ],
            // コンテナ物語：平均評価を 4.00 にして、ランキングの6位にする。
            '9784822251468' => [
                ['email' => 'yamada@example.com', 'rating' => 5, 'comment' => '箱ひとつで世界の物流が変わった話に驚きました。'],
                ['email' => 'sato@example.com', 'rating' => 3, 'comment' => '面白い話ですが、港の話が続くところは読み飛ばしました。'],
            ],
        ];

        $userIdsByEmail = User::pluck('id', 'email');
        $bookIdsByIsbn = Book::pluck('id', 'isbn');

        DB::transaction(fn () => collect($reviewsByIsbn)
            ->flatMap(fn (array $reviews, int|string $isbn) => collect($reviews)->map(fn (array $review) => [
                'user_id' => $userIdsByEmail[$review['email']],
                'book_id' => $bookIdsByIsbn[$isbn],
                'rating' => $review['rating'],
                'comment' => $review['comment'],
            ]))
            ->each(fn (array $row) => Review::create($row))
        );
    }
}
