<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_ping_endpoint_returns_successful_response(): void
    {
        $response = $this->getJson('/api/ping');

        $response->assertOk()->assertJson([
            'status' => 'ok',
        ]);
    }
}
