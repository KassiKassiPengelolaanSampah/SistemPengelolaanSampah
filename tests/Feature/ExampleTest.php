<?php

namespace Tests\Feature;

use App\Models\Bank;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        Bank::factory()->create(['name' => 'Bank Warga RW 03']);
        $response = $this->get('/');

        $response->assertOk()->assertSee('Bank Warga RW 03');
    }
}
