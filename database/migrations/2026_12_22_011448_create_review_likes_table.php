<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `review_likes` のテーブルを作る。
     *
     * @return void 返す値はない
     */
    public function up(): void
    {
        $defineColumns = function (Blueprint $table) {
            $table->foreignId('user_id')
                ->constrained()
                ->restrictOnDelete();
            $table->foreignId('review_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->primary(['user_id', 'review_id']);
        };

        Schema::create('review_likes', $defineColumns);
    }

    /**
     * `review_likes` のテーブルを消す。
     *
     * @return void 返す値はない
     */
    public function down(): void
    {
        Schema::dropIfExists('review_likes');
    }
};
