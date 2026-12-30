<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `favorites` のテーブルを作る。
     *
     * @return void 返す値はない
     */
    public function up(): void
    {
        $defineColumns = function (Blueprint $table) {
            $table->foreignId('user_id')
                ->constrained()
                ->restrictOnDelete();
            $table->foreignId('book_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'book_id']);
        };

        Schema::create('favorites', $defineColumns);
    }

    /**
     * `favorites` のテーブルを消す。
     *
     * @return void 返す値はない
     */
    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }
};
