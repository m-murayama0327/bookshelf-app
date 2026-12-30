<?php

namespace App\Services;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class BookService
{
    /**
     * 渡された会員を登録者にして書籍を作り、ジャンルを紐付けて返す。
     *
     * @param  User  $owner  書籍を登録する会員
     * @param  array<string, mixed>  $values  入力チェックを通った値（ジャンルの番号の配列 `genres` を含む）
     * @return Book 作った書籍
     *
     * @throws QueryException 選んだジャンルが消されているなどの理由でデータベースが保存を止めたとき
     */
    public function create(User $owner, array $values): Book
    {
        $createBook = function () use ($owner, $values) {
            $book = $owner->books()
                ->create($values);
            $book->genres()
                ->attach($values['genres']);

            return $book;
        };

        // 書籍の行とジャンルの紐付けの片方だけが保存されないように、1つのトランザクションの中で書く。
        return DB::transaction($createBook);
    }

    /**
     * 渡された値で書籍を更新してジャンルの紐付けを置き換え、更新した書籍を返す。
     *
     * @param  Book  $book  更新する書籍
     * @param  array<string, mixed>  $values  入力チェックを通った値（ジャンルの番号の配列 `genres` を含む）
     * @return Book 更新した書籍
     *
     * @throws ModelNotFoundException 入力チェックの後、保存する前に、更新する書籍が消されたとき
     * @throws QueryException 選んだジャンルが消されているなどの理由でデータベースが保存を止めたとき
     */
    public function update(Book $book, array $values): Book
    {
        $updateBook = function () use ($book, $values) {
            // 同じ書籍の更新が同時に送られても、同じジャンルの紐付けを2つの更新が重ねて書かないように、先に書籍の行をロックして読み直す。
            $book = Book::lockForUpdate()
                ->findOrFail($book->id);

            $book->update($values);
            $book->genres()
                ->sync($values['genres']);

            return $book;
        };

        // 書籍の行とジャンルの紐付けの片方だけが変わらないように、1つのトランザクションの中で書く。
        return DB::transaction($updateBook);
    }
}
