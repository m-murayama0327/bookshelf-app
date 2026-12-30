<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `book_genre` のテーブルを作る。
     *
     * @return void 返す値はない
     */
    public function up(): void
    {
        $defineColumns = function (Blueprint $table) {
            $table->foreignId('book_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('genre_id')
                ->constrained()
                ->restrictOnDelete();
            $table->primary(['book_id', 'genre_id']);
        };

        Schema::create('book_genre', $defineColumns);
    }

    /**
     * `book_genre` のテーブルを消す。
     *
     * @return void 返す値はない
     */
    public function down(): void
    {
        Schema::dropIfExists('book_genre');
    }
};
