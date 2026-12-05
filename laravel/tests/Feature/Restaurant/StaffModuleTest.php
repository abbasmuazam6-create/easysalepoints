<?php

namespace Tests\Feature\Restaurant;

use Illuminate\Support\Facades\DB;
use Tests\MysqlFeatureTestCase;

/**
 * Staff module: login accounts, attendance, payroll with configurable deductions, advances.
 */
class StaffModuleTest extends MysqlFeatureTestCase
{
    private function lastMonth(): string
    {
        return now()->startOfMonth()->subMonth()->format('Y-m');
    }

    private function addMember(array $overrides = []): int
    {
        return $this->postJson('/api/staff/members', array_merge([
            'name' => 'Ali Waiter',
            'phone' => '0300-1234567',
            'joining_date' => now()->subYear()->toDateString(),
            'monthly_salary' => 30000,
        ], $overrides))->assertStatus(201)->json('data.id');
    }

    private function mark(int $memberId, string $date, string $status): void
    {
        $this->postJson('/api/staff/attendance/day', [
            'date' => $date,
            'records' => [['staff_member_id' => $memberId, 'status' => $status]],
        ])->assertOk();
    }

    public function test_staff_login_account_and_app_login(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);

        $id = $this->addMember(['app_login' => true, 'username' => 'Ali.Rider', 'password' => 'secret123']);
        $userId = DB::table('staff_members')->where('id', $id)->value('user_id');
        $this->assertNotNull($userId);
        $this->assertSame('ali.rider', DB::table('users')->where('id', $userId)->value('username'));
        $this->assertDatabaseHas('shop_user_assignments', ['user_id' => $userId, 'shop_id' => $shopId]);

        // duplicate username refused
        $this->postJson('/api/staff/members', ['name' => 'Other', 'app_login' => true, 'username' => 'ali.rider', 'password' => 'secret123'])
            ->assertStatus(422);

        // the app login is a public route
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/staff-app/login', ['username' => 'ali.rider', 'password' => 'wrong'])->assertStatus(401);
        $this->postJson('/api/staff-app/login', ['username' => 'ALI.RIDER', 'password' => 'secret123'])
            ->assertOk()
            ->assertJsonPath('data.staff.id', $id)
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_salary_is_not_cut_when_deductions_are_disabled(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $id = $this->addMember();
        $period = $this->lastMonth();
        $this->mark($id, $period . '-03', 'absent');
        $this->mark($id, $period . '-04', 'absent');

        $this->postJson('/api/staff/payslips/generate', ['period' => $period])->assertOk();
        $slip = DB::table('staff_payslips')->where('staff_member_id', $id)->first();
        $this->assertEquals(30000, (float) $slip->net_salary);
        $this->assertEquals(2, (float) $slip->absent_days);
    }

    public function test_deductions_advances_and_payments(): void
    {
        $shopId = $this->makeShop('restaurant');
        $this->actAsAdminFor($shopId);
        $id = $this->addMember();
        $period = $this->lastMonth();

        $this->putJson('/api/staff/settings', ['settings' => [
            'deductions_enabled' => true, 'day_rate_basis' => 'fixed', 'day_rate_days' => 30, 'half_day_value' => 0.5,
        ]])->assertOk();

        $this->mark($id, $period . '-03', 'absent');
        $this->mark($id, $period . '-04', 'absent');
        $this->mark($id, $period . '-05', 'half_day');

        // advance given during that month
        $this->postJson('/api/staff/advances', ['staff_member_id' => $id, 'amount' => 5000, 'date' => $period . '-10'])
            ->assertStatus(201);

        $this->postJson('/api/staff/payslips/generate', ['period' => $period])->assertOk();
        // generating again never duplicates
        $this->postJson('/api/staff/payslips/generate', ['period' => $period])->assertOk();
        $this->assertSame(1, DB::table('staff_payslips')->where('staff_member_id', $id)->count());

        $slip = DB::table('staff_payslips')->where('staff_member_id', $id)->first();
        // 2.5 days x (30000 / 30) = 2500 ; advance 5000
        $this->assertEquals(2500, (float) $slip->absent_deduction);
        $this->assertEquals(5000, (float) $slip->advance_deduction);
        $this->assertEquals(22500, (float) $slip->net_salary);

        // bonus recalculates while unpaid
        $this->putJson("/api/staff/payslips/{$slip->id}", ['bonus' => 1000])->assertOk()
            ->assertJsonPath('data.net_salary', '23500.00');

        // pay in two parts; overpay refused
        $this->postJson("/api/staff/payslips/{$slip->id}/pay", ['amount' => 10000])->assertOk()->assertJsonPath('data.status', 'partial');
        $this->postJson("/api/staff/payslips/{$slip->id}/pay", ['amount' => 20000])->assertStatus(422);
        $this->postJson("/api/staff/payslips/{$slip->id}/pay", ['amount' => 13500])->assertOk()->assertJsonPath('data.status', 'paid');

        // no changes after payment
        $this->putJson("/api/staff/payslips/{$slip->id}", ['bonus' => 5000])->assertStatus(422);

        // expenses: advance 5000 + salary payments 23500 = 28500 cash out
        $this->assertEquals(28500, (float) DB::table('expenses')->where('shop_id', $shopId)->whereNull('deleted_at')->sum('amount'));
    }
}
