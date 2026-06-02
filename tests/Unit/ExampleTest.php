<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class ExampleTest extends TestCase
{
    public function test_php_runtime_satisfies_project_constraint(): void
    {
        $this->assertGreaterThanOrEqual(80200, PHP_VERSION_ID);
    }
}
