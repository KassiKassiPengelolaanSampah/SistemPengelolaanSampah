<?php

namespace Tests\Feature;

use App\Models\Bank;
use App\Models\Customer;
use App\Models\Deposit;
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

    public function test_landing_page_counts_registered_households_and_completed_waste_across_banks(): void
    {
        $first = Customer::factory()->create(['no_kk' => '1234567890123456']);
        $second = Customer::factory()->create(['no_kk' => '1234567890123457']);
        Customer::factory()->create(['no_kk' => null]);
        Deposit::factory()->create(['customer_id' => $first->id, 'total_weight' => '1000.125', 'status' => 'selesai']);
        Deposit::factory()->create(['customer_id' => $second->id, 'total_weight' => '2.500', 'status' => 'selesai']);
        Deposit::factory()->create(['customer_id' => $second->id, 'total_weight' => '99.000', 'status' => 'pending']);

        $this->get('/')->assertOk()
            ->assertViewHas('householdCount', 2)
            ->assertSeeText('1.002,625 kg')
            ->assertDontSee($first->no_kk);
    }

    public function test_landing_page_lists_locations_in_rw_order_with_position_indicators(): void
    {
        Bank::factory()->create(['name' => 'Bank Melati', 'rw' => '14']);
        Bank::factory()->create(['name' => 'Bank Mawar', 'rw' => '02']);

        $this->get('/')->assertOk()
            ->assertSeeTextInOrder(['Bank Mawar', 'Bank Melati'])
            ->assertDontSeeText('RW 02')->assertDontSeeText('RW 14')
            ->assertSeeTextInOrder(['Lokasi 1 dari 2', 'Lokasi 2 dari 2'])
            ->assertDontSeeText('Jeda')
            ->assertDontSeeText('Berikutnya');
    }
}
