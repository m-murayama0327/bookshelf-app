<?php

namespace App\Services;

use App\Models\Book;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BookService
{
    /**
     * 受けた会員を登録者にして書籍を作り、ジャンルを紐付けて返す。
     *
     * @param  User  $owner  書籍を登録する会員
     * @param  array<string, mixed>  $values  確かめた入力（ジャンルの番号の配列 `genres` を含む）
     * @return Book 作った書籍
     */
    public function create(User $owner, array $values): Book
    {
        // 書籍の行とジャンルの紐付けの片方だけが保存されないように、1つのトランザクションの中で書く。
        return DB::transaction(function () use ($owner, $values) {
            $book = $owner->books()->create($values);
            $book->genres()->attach($values['genres']);

            return $book;
        });
    }

    /**
     * 確かめた値で書籍を更新し、ジャンルの紐付けを送られたジャンルに置き換えて返す。
     *
     * @param  Book  $book  更新する書籍
     * @param  array<string, mixed>  $values  確かめた入力（ジャンルの番号の配列 `genres` を含む）
     * @return Book 更新した書籍
     */
    public function update(Book $book, array $values): Book
    {
        // 書籍の行とジャンルの紐付けの片方だけが変わらないように、1つのトランザクションの中で書く。
        return DB::transaction(function () use ($book, $values) {
            $book->update($values);
            $book->genres()->sync($values['genres']);

            return $book;
        });
    }
}
