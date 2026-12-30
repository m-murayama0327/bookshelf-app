<?php

namespace Tests\Unit\Database\Seeders;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use Throwable;

class UserSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * `users` が空の状態で `run()` を呼ぶと、要件で決まった5人の会員が入ることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_users_are_seeded(): void
    {
        $this->seed(UserSeeder::class);

        $yamada = [
            'name' => '山田太郎',
            'email' => 'yamada@example.com',
        ];
        $suzuki = [
            'name' => '鈴木花子',
            'email' => 'suzuki@example.com',
        ];
        $tanaka = [
            'name' => '田中一郎',
            'email' => 'tanaka@example.com',
        ];
        $sato = [
            'name' => '佐藤美咲',
            'email' => 'sato@example.com',
        ];
        $takahashi = [
            'name' => '高橋健太',
            'email' => 'takahashi@example.com',
        ];
        $expectedUsers = [$yamada, $suzuki, $tanaka, $sato, $takahashi];
        $users = User::orderBy('id')
            ->get(['name', 'email'])
            ->toArray();
        $this->assertSame($expectedUsers, $users);
        User::all()->each(fn (User $user) => $this->assertTrue(Hash::check('password', $user->password)));
    }

    /**
     * `run()` を2回呼んでも、同じメールアドレスの会員が増えず、`users` が1回目の後の件数のままになることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_users_are_not_duplicated_on_second_run(): void
    {
        $this->seed(UserSeeder::class);
        $error = null;

        try {
            $this->seed(UserSeeder::class);
        } catch (Throwable $caught) {
            $error = $caught->getMessage();
        }

        $this->assertNull($error);
        $this->assertSame(5, User::count());
    }
}
