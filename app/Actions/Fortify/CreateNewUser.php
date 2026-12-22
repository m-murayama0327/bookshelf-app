<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * 会員登録で送られた入力を確かめてから、会員を作って返す。
     *
     * @param  array<string, string>  $input  会員登録の画面から送られた入力
     * @return User 作った会員
     *
     * @throws ValidationException 入力が規則に合わないとき
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'password' => $this->passwordRules(),
        ], [
            // Fortify が呼ぶこの処理では FormRequest を使えないため、確かめの文言をここで決める。
            'name.required' => '名前を入力してください。',
            'name.string' => '名前は文字で入力してください。',
            'name.max' => '名前は255文字以内で入力してください。',
            'email.required' => 'メールアドレスを入力してください。',
            'email.string' => 'メールアドレスは文字で入力してください。',
            'email.email' => 'メールアドレスの形で入力してください。',
            'email.max' => 'メールアドレスは255文字以内で入力してください。',
            'email.unique' => 'このメールアドレスはすでに登録されているため、別のメールアドレスを入力してください。',
            'password.required' => 'パスワードを入力してください。',
            'password.string' => 'パスワードは文字で入力してください。',
            'password.min' => 'パスワードは8文字以上で入力してください。',
            'password.confirmed' => '確認用のパスワードが一致しないため、同じパスワードを入力してください。',
        ])->validate();

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
        ]);
    }
}
