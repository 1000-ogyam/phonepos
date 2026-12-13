<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class AppOriginTest extends TestCase
{
    public function test_scheme_relative_and_bare_hosts_become_https(): void
    {
        $this->assertSame('https://pos26.shop', app_origin('//pos26.shop'));
        $this->assertSame('https://pos26.shop', app_origin('//pos26.shop/'));
        $this->assertSame('https://pos26.shop', app_origin('pos26.shop'));
        $this->assertSame('https://pos26.shop', app_origin('https://pos26.shop/'));
        $this->assertSame('http://localhost/pos', app_origin('http://localhost/pos'));
        $this->assertNull(app_origin(''));
        $this->assertNull(app_origin(null));
    }
}
