<?php

namespace Tests\Unit\Config;

use Pdo\Mysql;
use Tests\TestCase;

class DatabaseTest extends TestCase
{
    /**
     * `config/database.php` の `connections.mysql.options` で、SSL の証明書の設定の定数を `Mysql::ATTR_SSL_CA` にしたことを確かめる。
     *
     * @return void 返す値はない
     */
    public function test_mysql_ssl_ca_option_uses_pdo_mysql_constant(): void
    {
        $_ENV['MYSQL_ATTR_SSL_CA'] = '/etc/ssl/certs/ca.pem';
        $_SERVER['MYSQL_ATTR_SSL_CA'] = '/etc/ssl/certs/ca.pem';
        $deprecations = [];
        // 非推奨の警告：PHPUnit は非推奨の警告ではテストを落とさないため、出た警告の文を集めて、確かめの行で警告がなかったことを見る。
        $collectDeprecation = function (int $level, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;

            return true;
        };
        set_error_handler($collectDeprecation, E_DEPRECATED);

        try {
            $config = require base_path('config/database.php');
        } finally {
            restore_error_handler();
            unset($_ENV['MYSQL_ATTR_SSL_CA'], $_SERVER['MYSQL_ATTR_SSL_CA']);
        }

        $this->assertSame('/etc/ssl/certs/ca.pem', $config['connections']['mysql']['options'][Mysql::ATTR_SSL_CA]);
        $this->assertSame([], $deprecations);
    }
}
