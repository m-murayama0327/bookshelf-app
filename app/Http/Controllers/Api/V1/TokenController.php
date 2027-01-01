<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreTokenRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class TokenController extends Controller
{
    /**
     * メールアドレスとパスワードが合う会員のトークンを作り、トークンの JSON を返す。
     *
     * @param  StoreTokenRequest  $request  入力チェックを通ったメールアドレスとパスワード
     * @return JsonResponse 作ったトークンの JSON（ステータスコードは 201）
     *
     * @throws ValidationException メールアドレスの会員がいないか、パスワードが違うとき
     */
    public function store(StoreTokenRequest $request): JsonResponse
    {
        $user = User::firstWhere('email', $request->validated('email'));
        // 文言を分けると、そのメールアドレスの会員がいるかを他の人が調べられるため、会員がいないときもパスワードが違うときも同じ文言を返す。
        if ($user === null || ! Hash::check($request->validated('password'), $user->password)) {
            $errors = [
                'email' => __('auth.failed'),
            ];

            throw ValidationException::withMessages($errors);
        }

        $token = $user->createToken('api');
        $body = [
            'data' => [
                'token' => $token->plainTextToken,
            ],
        ];

        return response()->json($body, 201);
    }
}
