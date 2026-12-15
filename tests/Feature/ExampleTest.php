<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_first_visit_is_sent_to_the_welcome_screen(): void
    {
        // Use an absolute URL so this smoke test is independent of the device host name.
        $response = $this->get('http://localhost/');

        $response->assertRedirect('http://localhost/selamat-datang');
    }
}
