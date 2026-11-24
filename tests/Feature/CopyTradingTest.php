<?php

namespace Tests\Feature;

use App\Models\CopiedTrade;
use App\Models\CopyTrader;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CopyTradingTest extends TestCase
{
    use RefreshDatabase;

    private function user(float $balance = 1000, string $currency = 'USD'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['balance' => $balance, 'currency' => $currency])->save();

        return $user->fresh();
    }

    private function trader(float $amount = 100): CopyTrader
    {
        return CopyTrader::create([
            'name' => 'Alpha', 'amount' => $amount, 'win_rate' => '80', 'profit_share' => '10', 'win' => '20', 'loss' => '5',
        ]);
    }

    public function test_copy_trading_page_loads(): void
    {
        $this->trader();
        $user = $this->user();

        $this->actingAs($user)->get(route('user.copyTrading.index'))->assertOk()->assertSee('Alpha');
    }

    public function test_pages_survive_profit_share_saved_with_a_percent_sign(): void
    {
        $this->trader()->forceFill(['profit_share' => '10%', 'win_rate' => '85%'])->save();
        $user = $this->user();

        $this->actingAs($user)->get(route('user.copyTrading.index'))->assertOk()->assertSee('10.0%');
        $this->get(route('copy'))->assertOk();
        $this->assertSame(10.0, CopyTrader::first()->profit_share);
    }

    public function test_admin_can_save_profit_share_typed_with_a_percent_sign(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($admin)->post(route('admin.copy-trader.store'), [
            'name' => 'Beta', 'amount' => 250, 'win_rate' => '90%', 'profit_share' => '15 %', 'win' => '10', 'loss' => '2',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('15', \DB::table('copy_traders')->where('name', 'Beta')->value('profit_share'));
    }

    public function test_user_can_start_copying_a_trader(): void
    {
        $trader = $this->trader(100);
        $user = $this->user(1000);

        $this->actingAs($user)
            ->postJson(route('user.copyTrading.store'), ['trader_id' => $trader->id, 'amount' => 100], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame(1, CopiedTrade::where('user_id', $user->id)->where('status', 1)->count());
        $this->assertEquals(900, $user->fresh()->balance);
    }

    public function test_copy_trade_detail_and_stop_work(): void
    {
        $trader = $this->trader(100);
        $user = $this->user(1000);
        $this->actingAs($user)->postJson(route('user.copyTrading.store'), ['trader_id' => $trader->id, 'amount' => 100], ['X-Requested-With' => 'XMLHttpRequest']);
        $copy = CopiedTrade::firstOrFail();

        $this->actingAs($user)->get(route('user.copyTrading.detail', $copy->id))->assertOk();
        $this->actingAs($user)->get(route('user.copyTrading.index'))->assertOk();
        $this->actingAs($user)->post(route('user.copyTrading.stop', $copy->id))->assertRedirect();
        $this->assertEquals(1000, $user->fresh()->balance);
    }
}
