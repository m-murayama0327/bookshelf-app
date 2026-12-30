<?php

namespace Tests\Unit\Database\Migrations;

use App\Models\Genre;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Throwable;

class CreateGenresTableTest extends TestCase
{
    use RefreshDatabase;

    /**
     * テーブルの決まりを全部守った行が入ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_base_values_are_accepted(): void
    {
        $row = $this->genreRow();
        $error = null;

        try {
            Genre::insert($row);
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $this->assertNull($error);
        $this->assertSame(1, Genre::count());
        $this->assertDatabaseHas('genres', $row);
    }

    /**
     * ほかの行と同じ `name` の行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_duplicate_name_is_rejected(): void
    {
        $row = $this->genreRow();
        Genre::insert($row);
        $exception = null;

        try {
            Genre::insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString('Duplicate entry', $exception->getMessage());
        $this->assertSame(1, Genre::count());
    }

    /**
     * `name` を空にした行は、入れようとしてもデータベースに止められることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_null_name_is_rejected(): void
    {
        $overrides = [
            'name' => null,
        ];
        $row = $this->genreRow($overrides);
        $exception = null;

        try {
            Genre::insert($row);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(QueryException::class, $exception);
        $this->assertStringContainsString("Column 'name' cannot be null", $exception->getMessage());
        $this->assertSame(0, Genre::count());
    }

    /**
     * `down()` を呼ぶと、`genres` のテーブルがなくなることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_down_drops_table(): void
    {
        $migration = require database_path('migrations/2026_12_22_011420_create_genres_table.php');
        // ほかのテーブルの行が `genres` の行の番号を使っていてそのままでは消せないため、使っているかの確かめを一時的に止めてから消す。
        Schema::disableForeignKeyConstraints();
        // 消したテーブルはテストの後に自動では戻らないため、テストの後にテーブルを作り直す。
        $recreateTable = function () use ($migration) {
            $migration->up();
            // 確かめを止めたままでは後のテストで外部キーが働かないため、テストの後に確かめを元に戻す。
            Schema::enableForeignKeyConstraints();
        };
        $this->beforeApplicationDestroyed($recreateTable);

        $migration->down();

        $this->assertFalse(Schema::hasTable('genres'));
    }

    /**
     * `genres` のテーブルの決まりを全部守った1行に、渡した値を上書きして返す。
     *
     * @param  array<string, mixed>  $overrides  決まりを全部守った1行から変えるカラムと値の組
     * @return array<string, mixed> `genres` に入れる1行のカラムと値の組
     */
    private function genreRow(array $overrides = []): array
    {
        $row = [
            // 上限の長さでも入ることを基準の行で試すため、`name` を上限の255文字にする。
            'name' => str_repeat('あ', 255),
        ];

        return array_merge($row, $overrides);
    }
}
