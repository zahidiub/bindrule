<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_percent_and_format_keep_two_decimal_places(): void
    {
        $this->assertSame('3500.00', Money::percentOf('5000', '70'));
        $this->assertSame('4000.00', Money::sub('5000', '1000'));
        $this->assertSame('PKR 1,500.50', Money::format('1500.5'));
    }
}
