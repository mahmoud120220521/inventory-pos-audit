<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_cashier_does_not_receive_purchase_expense_or_return_figures(): void
    {
        $response = $this->actingAs(User::where('email', 'cashier@test.com')->firstOrFail())
            ->get(route('dashboard'))
            ->assertOk();

        $kpis = $response->viewData('kpis');
        foreach (['total_purchases', 'total_expenses', 'total_returns', 'net_cash_flow', 'suppliers_count'] as $key) {
            $this->assertNull($kpis[$key], $key);
        }
        $this->assertSame([], $response->viewData('chartSeries')['purchases']);
        $this->assertNotNull($kpis['total_revenue']);
        $response->assertDontSee('Total Outflow')
            ->assertDontSee('Sales Returns')
            ->assertDontSee('7d Purchases')
            ->assertSee('Completed Sales');
    }

    public function test_admin_still_sees_every_figure(): void
    {
        $this->actingAs(User::where('email', 'admin@test.com')->firstOrFail())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Total Outflow')
            ->assertSee('Sales Returns')
            ->assertSee('7d Purchases');
    }
}
