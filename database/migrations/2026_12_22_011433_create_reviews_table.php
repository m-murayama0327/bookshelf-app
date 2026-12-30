<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `reviews` のテーブルを作る。
     *
     * @return void 返す値はない
     */
    public function up(): void
    {
        $defineColumns = function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained()
                ->restrictOnDelete();
            $table->foreignId('book_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')
                ->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'book_id']);
        };

        Schema::create('reviews', $defineColumns);

        // Laravel 10 のテーブルを作るメソッドには CHECK 制約を書くメソッドがないため、作った後に SQL で足す。
        DB::statement('ALTER TABLE reviews ADD CONSTRAINT reviews_rating_check CHECK (rating BETWEEN 1 AND 5)');
    }

    /**
     * `reviews` のテーブルを消す。
     *
     * @return void 返す値はない
     */
    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
