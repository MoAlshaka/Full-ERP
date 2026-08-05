<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects()
    {
        $response = $this->get('/');
        $response->assertStatus(302);
    }
}
