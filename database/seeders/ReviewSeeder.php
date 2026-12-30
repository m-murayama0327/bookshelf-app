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
     * 書籍ごとに決めた会員、評価、コメントでレビューを入れる。
     *
     * @return void 返す値はない
     */
    public function run(): void
    {
        $iAmACatReviewByYamada = [
            'email' => 'yamada@example.com',
            'rating' => 5,
            'comment' => '猫の目から見た人間の姿がおかしくて、何度も笑いました。',
        ];
        $iAmACatReviewBySuzuki = [
            'email' => 'suzuki@example.com',
            'rating' => 5,
            'comment' => '昔の言葉づかいなのに、読み進めるほど味が出てきます。',
        ];
        $iAmACatReviewByTanaka = [
            'email' => 'tanaka@example.com',
            'rating' => 4,
            'comment' => '長い話ですが、猫のつぶやきが楽しく最後まで読めました。',
        ];
        $iAmACatReviewBySato = [
            'email' => 'sato@example.com',
            'rating' => 4,
            'comment' => '明治の暮らしの様子が分かり、話の背景も面白かったです。',
        ];
        $howToWinFriendsReviewBySuzuki = [
            'email' => 'suzuki@example.com',
            'rating' => 5,
            'comment' => '人と話すときに気をつけることが具体的に分かりました。',
        ];
        $howToWinFriendsReviewByTanaka = [
            'email' => 'tanaka@example.com',
            'rating' => 5,
            'comment' => '仕事の打ち合わせで、相手の話を先に聞くようになりました。',
        ];
        $howToWinFriendsReviewByTakahashi = [
            'email' => 'takahashi@example.com',
            'rating' => 4,
            'comment' => '古い本ですが、今の職場でも使える話が多いです。',
        ];
        $readableCodeReviewByTanaka = [
            'email' => 'tanaka@example.com',
            'rating' => 5,
            'comment' => '変数の名前の付け方を見直すきっかけになりました。',
        ];
        $readableCodeReviewBySato = [
            'email' => 'sato@example.com',
            'rating' => 5,
            'comment' => '例のコードが短く、すぐに自分のコードで試せました。',
        ];
        $readableCodeReviewByTakahashi = [
            'email' => 'takahashi@example.com',
            'rating' => 5,
            'comment' => 'チームの全員に読んでほしい1冊です。',
        ];
        $sevenHabitsReviewByYamada = [
            'email' => 'yamada@example.com',
            'rating' => 4,
            'comment' => '仕事の優先順位の付け方を考え直せました。',
        ];
        $sevenHabitsReviewBySato = [
            'email' => 'sato@example.com',
            'rating' => 4,
            'comment' => '習慣ごとに章が分かれていて、少しずつ読めました。',
        ];
        $sevenHabitsReviewByTakahashi = [
            'email' => 'takahashi@example.com',
            'rating' => 3,
            'comment' => '大事な話ですが、全部を続けるのは難しそうです。',
        ];
        $botchanReviewBySuzuki = [
            'email' => 'suzuki@example.com',
            'rating' => 4,
            'comment' => 'まっすぐな主人公の言い分が気持ちよかったです。',
        ];
        $botchanReviewByTakahashi = [
            'email' => 'takahashi@example.com',
            'rating' => 3,
            'comment' => '話は面白いですが、昔の言葉で読むのに時間がかかりました。',
        ];
        $sapiensReviewByYamada = [
            'email' => 'yamada@example.com',
            'rating' => 5,
            'comment' => '人類の歴史を大きな流れでつかめました。',
        ];
        $sapiensReviewByTanaka = [
            'email' => 'tanaka@example.com',
            'rating' => 4,
            'comment' => '農業の始まりの見方が新しく、考えさせられました。',
        ];
        $cleanCodeReviewByYamada = [
            'email' => 'yamada@example.com',
            'rating' => 5,
            'comment' => '関数を小さく分ける理由がよく分かりました。',
        ];
        $cleanCodeReviewBySuzuki = [
            'email' => 'suzuki@example.com',
            'rating' => 4,
            'comment' => '量は多いですが、手元に置いて読み返しています。',
        ];
        $cleanCodeReviewBySato = [
            'email' => 'sato@example.com',
            'rating' => 4,
            'comment' => 'テストを先に書く話が、今の仕事に役立ちました。',
        ];
        $courageToBeDislikedReviewByTanaka = [
            'email' => 'tanaka@example.com',
            'rating' => 4,
            'comment' => '対話の形なので、難しい考え方も読みやすかったです。',
        ];
        $courageToBeDislikedReviewBySato = [
            'email' => 'sato@example.com',
            'rating' => 3,
            'comment' => '納得できる話と、納得しにくい話が半分ずつでした。',
        ];
        $courageToBeDislikedReviewByTakahashi = [
            'email' => 'takahashi@example.com',
            'rating' => 3,
            'comment' => '考え方は分かりましたが、すぐに実行するのは難しいです。',
        ];
        $sparkReviewByYamada = [
            'email' => 'yamada@example.com',
            'rating' => 3,
            'comment' => '芸人の世界の厳しさは伝わりましたが、話が重く感じました。',
        ];
        $sparkReviewBySuzuki = [
            'email' => 'suzuki@example.com',
            'rating' => 3,
            'comment' => '先輩と後輩の会話は良かったですが、結末は好みが分かれそうです。',
        ];
        $sparkReviewByTanaka = [
            'email' => 'tanaka@example.com',
            'rating' => 3,
            'comment' => '文章はきれいですが、私には少し合いませんでした。',
        ];
        $factfulnessReviewBySuzuki = [
            'email' => 'suzuki@example.com',
            'rating' => 4,
            'comment' => '思い込みで世界を見ていたことに気づきました。',
        ];
        $factfulnessReviewByTanaka = [
            'email' => 'tanaka@example.com',
            'rating' => 4,
            'comment' => 'グラフが多く、数字の読み方の練習になりました。',
        ];
        $factfulnessReviewBySato = [
            'email' => 'sato@example.com',
            'rating' => 4,
            'comment' => 'ニュースの見方が少し変わりました。',
        ];
        $factfulnessReviewByTakahashi = [
            'email' => 'takahashi@example.com',
            'rating' => 3,
            'comment' => '話は分かりやすいですが、同じ話が何度か出てきます。',
        ];
        $theBoxReviewByYamada = [
            'email' => 'yamada@example.com',
            'rating' => 5,
            'comment' => '箱ひとつで世界の物流が変わった話に驚きました。',
        ];
        $theBoxReviewBySato = [
            'email' => 'sato@example.com',
            'rating' => 3,
            'comment' => '面白い話ですが、港の話が続くところは読み飛ばしました。',
        ];
        // ランキングの画面で、平均評価の高い順に並ぶこと、平均評価が同じなら番号の小さい順に並ぶこと、11位の書籍が出ないことの3つを見られるように、書籍ごとの平均評価を決める。
        $reviewsByIsbn = [
            // 吾輩は猫である：平均評価をサピエンス全史と同じ 4.50 にして、番号の小さいこちらをランキングの3位にする。
            '9784101010014' => [$iAmACatReviewByYamada, $iAmACatReviewBySuzuki, $iAmACatReviewByTanaka, $iAmACatReviewBySato],
            // 人を動かす：平均評価を 4.67 にして、ランキングの2位にする。
            '9784422100524' => [$howToWinFriendsReviewBySuzuki, $howToWinFriendsReviewByTanaka, $howToWinFriendsReviewByTakahashi],
            // リーダブルコード：平均評価を 5.00 にして、ランキングの1位にする。
            '9784873115658' => [$readableCodeReviewByTanaka, $readableCodeReviewBySato, $readableCodeReviewByTakahashi],
            // 7つの習慣：平均評価を 3.67 にして、ランキングの8位にする。
            '9784863940246' => [$sevenHabitsReviewByYamada, $sevenHabitsReviewBySato, $sevenHabitsReviewByTakahashi],
            // 坊っちゃん：平均評価を 3.50 にして、ランキングの9位にする。
            '9784101010021' => [$botchanReviewBySuzuki, $botchanReviewByTakahashi],
            // サピエンス全史：平均評価を吾輩は猫であると同じ 4.50 にして、番号の大きいこちらをランキングの4位にする。
            '9784309226712' => [$sapiensReviewByYamada, $sapiensReviewByTanaka],
            // Clean Code：平均評価を 4.33 にして、ランキングの5位にする。
            '9784048930598' => [$cleanCodeReviewByYamada, $cleanCodeReviewBySuzuki, $cleanCodeReviewBySato],
            // 嫌われる勇気：平均評価を 3.33 にして、ランキングの10位にする。
            '9784478025819' => [$courageToBeDislikedReviewByTanaka, $courageToBeDislikedReviewBySato, $courageToBeDislikedReviewByTakahashi],
            // 火花：平均評価をいちばん低い 3.00 にして、ランキングに出ない11位にする。
            '9784163902302' => [$sparkReviewByYamada, $sparkReviewBySuzuki, $sparkReviewByTanaka],
            // FACTFULNESS：平均評価を 3.75 にして、ランキングの7位にする。
            '9784822289607' => [$factfulnessReviewBySuzuki, $factfulnessReviewByTanaka, $factfulnessReviewBySato, $factfulnessReviewByTakahashi],
            // コンテナ物語：平均評価を 4.00 にして、ランキングの6位にする。
            '9784822251468' => [$theBoxReviewByYamada, $theBoxReviewBySato],
        ];

        // 会員と書籍の番号はデータベースに入れた順で変わるため、会員をメールアドレスで、書籍を ISBN で探す。
        $userIdsByEmail = User::pluck('id', 'email');
        $bookIdsByIsbn = Book::pluck('id', 'isbn');

        $createBookReviews = function (array $reviews, int|string $isbn) use ($userIdsByEmail, $bookIdsByIsbn) {
            $createReview = function (array $review) use ($userIdsByEmail, $bookIdsByIsbn, $isbn) {
                $reviewValues = [
                    'user_id' => $userIdsByEmail[$review['email']],
                    'book_id' => $bookIdsByIsbn[$isbn],
                    'rating' => $review['rating'],
                    'comment' => $review['comment'],
                ];
                Review::create($reviewValues);
            };
            collect($reviews)->each($createReview);
        };

        DB::transaction(fn () => collect($reviewsByIsbn)->each($createBookReviews));
    }
}
