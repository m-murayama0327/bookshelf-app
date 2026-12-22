<?php

namespace Tests\Unit\Config;

use Laravel\Fortify\Features;
use Tests\TestCase;

class FortifyTest extends TestCase
{
    /**
     * アプリを起動したときに、`config/fortify.php` の `features` の設定で、会員登録が有効になることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_registration_is_enabled(): void
    {
        $isEnabled = Features::enabled(Features::registration());

        $this->assertTrue($isEnabled);
    }

    /**
     * アプリを起動したときに、`config/fortify.php` の `features` の設定で、パスワードの再設定が有効にならないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_reset_passwords_is_disabled(): void
    {
        $isEnabled = Features::enabled(Features::resetPasswords());

        $this->assertFalse($isEnabled);
    }

    /**
     * アプリを起動したときに、`config/fortify.php` の `features` の設定で、会員情報の更新が有効にならないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_profile_information_is_disabled(): void
    {
        $isEnabled = Features::enabled(Features::updateProfileInformation());

        $this->assertFalse($isEnabled);
    }

    /**
     * アプリを起動したときに、`config/fortify.php` の `features` の設定で、パスワードの更新が有効にならないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_update_passwords_is_disabled(): void
    {
        $isEnabled = Features::enabled(Features::updatePasswords());

        $this->assertFalse($isEnabled);
    }

    /**
     * アプリを起動したときに、`config/fortify.php` の `features` の設定で、二要素認証が有効にならないことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_two_factor_authentication_is_disabled(): void
    {
        $isEnabled = Features::enabled(Features::twoFactorAuthentication());

        $this->assertFalse($isEnabled);
    }

    /**
     * アプリを起動したときに、`config/fortify.php` の `redirects` の設定で、ログアウトの後に移る先がログインの画面のパスになることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_logout_redirect_is_login(): void
    {
        $logoutRedirect = config('fortify.redirects.logout');

        $this->assertSame('/login', $logoutRedirect);
    }

    /**
     * アプリを起動したときに、`config/fortify.php` の `home` の設定で、会員登録とログインの後に移る先が書籍一覧のパスになることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_home_is_book_index(): void
    {
        $home = config('fortify.home');

        $this->assertSame('/', $home);
    }
}
