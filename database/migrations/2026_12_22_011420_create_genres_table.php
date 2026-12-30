<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `genres` のテーブルを作る。
     *
     * @return void 返す値はない
     */
    public function up(): void
    {
        $defineColumns = function (Blueprint $table) {
            $table->id();
            $table->string('name')
                ->unique();
            $table->timestamps();
        };

        Schema::create('genres', $defineColumns);
    }

    /**
     * `genres` のテーブルを消す。
     *
     * @return void 返す値はない
     */
    public function down(): void
    {
        Schema::dropIfExists('genres');
    }
};
