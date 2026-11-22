<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class ExampleTest extends TestCase
{
    /**
     * يتحقق من أن فحص القيمة الأساسية ينجح عندما تكون القيمة صحيحة.
     */
    public function test_that_true_is_true(): void
    {
        $this->assertTrue(true);
    }
}
