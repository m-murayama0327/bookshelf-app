<?php

namespace Tests\Unit\Config;

use Pdo\Mysql;
use Tests\TestCase;

class DatabaseTest extends TestCase
{
    /**
     * `config/database.php` の `connections.mysql.options` が SSL の証明書の設定に `Mysql::ATTR_SSL_CA` の定数を使っていることを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_mysql_ssl_ca_option_uses_pdo_mysql_constant(): void
    {
        $_SERVER['MYSQL_ATTR_SSL_CA'] = '/etc/ssl/certs/ca.pem';
        $deprecations = [];
        // 非推奨の警告：PHPUnit は非推奨の警告が出てもテストを失敗にしないため、出た警告の文を集めて、検証の行で警告がなかったことを確かめる。
        $collectDeprecation = function (int $level, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;

            return true;
        };
        set_error_handler($collectDeprecation, E_DEPRECATED);

        try {
            $config = require base_path('config/database.php');
        } finally {
            restore_error_handler();
            unset($_SERVER['MYSQL_ATTR_SSL_CA']);
        }

        $this->assertSame('/etc/ssl/certs/ca.pem', $config['connections']['mysql']['options'][Mysql::ATTR_SSL_CA]);
        $this->assertSame([], $deprecations);
    }
}
