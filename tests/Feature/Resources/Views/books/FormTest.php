<?php

namespace Tests\Feature\Resources\Views\books;

use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 登録者が書籍編集の画面を開くと、`_form.blade.php` が ISBN 欄の名前の後に必須の印を出すことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_form_shows_required_mark_after_isbn_label(): void
    {
        $book = Book::factory()
            ->create();

        $response = $this->actingAs($book->user)
            ->get("/books/{$book->id}/edit");

        $response->assertSeeText('ISBN-13 *');
    }
}
