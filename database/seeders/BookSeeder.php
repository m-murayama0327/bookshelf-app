<?php

namespace Database\Seeders;

use App\Models\Genre;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BookSeeder extends Seeder
{
    /**
     * 要件で決まった11冊の書籍を、最初の会員が登録した書籍として入れ、書籍ごとに要件で決まったジャンルを紐付ける。
     *
     * 何度動かしても同じ書籍が2冊にならないように、ISBN で探して、なければ作る。
     * 何度動かしても同じ紐付けが2つにならないように、ジャンルは今の紐付けを要件のジャンルに置き換える形で紐付ける。
     *
     * @return void 返す値はない
     */
    public function run(): void
    {
        $user = User::first();
        $genreIdsByName = Genre::pluck('id', 'name');
        $iAmACat = [
            'title' => '吾輩は猫である',
            'author' => '夏目漱石',
            'isbn' => '9784101010014',
            'published_date' => '1905-01-01',
            'description' => '中学校の英語教師の家に住みついた名前のない猫が、人間たちの暮らしを語る長編小説。',
            'genres' => ['小説'],
        ];
        $howToWinFriends = [
            'title' => '人を動かす',
            'author' => 'D・カーネギー',
            'isbn' => '9784422100524',
            'published_date' => '1936-10-01',
            'description' => '人に好かれ、人を動かすための原則を、多くの例をもとに説いた本。',
            'genres' => ['ビジネス', '自己啓発'],
        ];
        $readableCode = [
            'title' => 'リーダブルコード',
            'author' => 'Dustin Boswell',
            'isbn' => '9784873115658',
            'published_date' => '2012-06-23',
            'description' => '読みやすいコードを書くための考え方と技法をまとめた本。',
            'genres' => ['技術書'],
        ];
        $sevenHabits = [
            'title' => '7つの習慣',
            'author' => 'スティーブン・R・コヴィー',
            'isbn' => '9784863940246',
            'published_date' => '2013-08-30',
            'description' => '成果を上げる人に共通する7つの習慣を説いた本。',
            'genres' => ['ビジネス', '自己啓発'],
        ];
        $botchan = [
            'title' => '坊っちゃん',
            'author' => '夏目漱石',
            'isbn' => '9784101010021',
            'published_date' => '1906-04-01',
            'description' => '東京から四国の中学校に赴任した若い教師の騒動を描いた小説。',
            'genres' => ['小説'],
        ];
        $sapiens = [
            'title' => 'サピエンス全史',
            'author' => 'ユヴァル・ノア・ハラリ',
            'isbn' => '9784309226712',
            'published_date' => '2016-09-08',
            'description' => '人類の歴史を、認知、農業、科学の3つの革命から読み解く本。',
            'genres' => ['歴史', '科学'],
        ];
        $cleanCode = [
            'title' => 'Clean Code',
            'author' => 'Robert C. Martin',
            'isbn' => '9784048930598',
            'published_date' => '2017-12-18',
            'description' => '直しやすいコードを書くための原則と実践を示した本。',
            'genres' => ['技術書'],
        ];
        $courageToBeDisliked = [
            'title' => '嫌われる勇気',
            'author' => '岸見一郎・古賀史健',
            'isbn' => '9784478025819',
            'published_date' => '2013-12-13',
            'description' => 'アドラー心理学の考え方を、哲人と青年の対話で伝える本。',
            'genres' => ['自己啓発'],
        ];
        $spark = [
            'title' => '火花',
            'author' => '又吉直樹',
            'isbn' => '9784163902302',
            'published_date' => '2015-03-11',
            'description' => '売れない若手の芸人と先輩の芸人の交流を描いた小説。',
            'genres' => ['小説'],
        ];
        $factfulness = [
            'title' => 'FACTFULNESS',
            'author' => 'ハンス・ロスリング',
            'isbn' => '9784822289607',
            'published_date' => '2019-01-11',
            'description' => 'データをもとに世界を正しく見る習慣を説いた本。',
            'genres' => ['ビジネス', '科学'],
        ];
        $theBox = [
            'title' => 'コンテナ物語',
            'author' => 'マルク・レビンソン',
            'isbn' => '9784822251468',
            'published_date' => '2007-01-18',
            'description' => '輸送用のコンテナが世界の経済を変えた歴史をたどる本。',
            'genres' => ['ビジネス', '歴史'],
        ];
        $books = [$iAmACat, $howToWinFriends, $readableCode, $sevenHabits, $botchan, $sapiens, $cleanCode, $courageToBeDisliked, $spark, $factfulness, $theBox];

        $createBook = function (array $book, int $index) use ($user, $genreIdsByName) {
            $isbnValues = [
                'isbn' => $book['isbn'],
            ];
            $otherValues = [
                'title' => $book['title'],
                'author' => $book['author'],
                'published_date' => $book['published_date'],
                'description' => $book['description'],
                'image_url' => 'https://placehold.co/200x300/e2e8f0/475569?text='.($index + 1),
            ];
            $genreIds = $genreIdsByName->only($book['genres'])
                ->values();
            $user->books()
                ->firstOrCreate($isbnValues, $otherValues)
                ->genres()
                ->sync($genreIds);
        };

        DB::transaction(fn () => collect($books)->each($createBook));
    }
}
