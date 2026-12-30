<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * 要件で決まった5人の会員を入れる。
     *
     * 何度動かしても同じ会員が2人にならないように、メールアドレスで探して、なければ作る。
     *
     * @return void 返す値はない
     */
    public function run(): void
    {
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
        $users = [$yamada, $suzuki, $tanaka, $sato, $takahashi];

        $createUser = function (array $user) {
            $emailValues = [
                'email' => $user['email'],
            ];
            $otherValues = [
                'name' => $user['name'],
                'password' => Hash::make('password'),
            ];
            User::firstOrCreate($emailValues, $otherValues);
        };

        DB::transaction(fn () => collect($users)->each($createUser));
    }
}
