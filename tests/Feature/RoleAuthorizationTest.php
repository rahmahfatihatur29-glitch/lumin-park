<?php

namespace Tests\Feature;

use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    public function test_public_page_has_employee_login_button_and_updated_branding(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Login Pegawai');
        $response->assertSee('href="/login"', false);
        $response->assertSee('PT Impian Jaya Bersama');
        $response->assertSee('Lumin Park');
    }

    public function test_app_shell_has_updated_branding(): void
    {
        $response = $this->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('PT Impian Jaya Bersama');
        $response->assertSee('Lumin Park');
    }

    public function test_manager_can_only_view_data_and_reports_and_cannot_access_logs_sessions_settings_or_mutations(): void
    {
        $manager = User::where('role', User::ROLE_MANAGER)->firstOrFail();
        Sanctum::actingAs($manager);

        // Read endpoints allowed for Manajer
        $this->getJson('/api/dashboard/manager')->assertStatus(200);
        $this->getJson('/api/units')->assertStatus(200);
        $this->getJson('/api/clusters')->assertStatus(200);
        $this->getJson('/api/sales')->assertStatus(200);
        $this->getJson('/api/customer-leads')->assertStatus(200);
        $this->getJson('/api/bookings')->assertStatus(200);
        $this->getJson('/api/payments')->assertStatus(200);
        $this->getJson('/api/reports/sales')->assertStatus(200);
        $this->getJson('/api/reports/settlement')->assertStatus(200);
        $this->getJson('/api/reports/performance')->assertStatus(200);
        $this->getJson('/api/reports/consumers')->assertStatus(200);

        // Excluded features: logs, sessions, settings, public page settings
        $this->getJson('/api/activity-logs')->assertStatus(403);
        $this->getJson('/api/system-logs')->assertStatus(403);
        $this->getJson('/api/sessions')->assertStatus(403);
        $this->getJson('/api/settings')->assertStatus(403);
        $this->putJson('/api/settings', ['settings' => []])->assertStatus(403);
        $this->postJson('/api/settings/public-image', [])->assertStatus(403);
        $this->getJson('/api/public-posts')->assertStatus(403);
        $this->postJson('/api/public-posts', [])->assertStatus(403);

        // Mutations forbidden for Manajer (read-only)
        $this->postJson('/api/units', [])->assertStatus(403);
        $this->postJson('/api/clusters', [])->assertStatus(403);
        $this->postJson('/api/sales', [])->assertStatus(403);
        $this->putJson('/api/sales/3', [])->assertStatus(403);
        $this->deleteJson('/api/sales/3')->assertStatus(403);
        $this->postJson('/api/sales/3/reset-password', [])->assertStatus(403);
        $this->postJson('/api/customer-leads', [])->assertStatus(403);
        $this->postJson('/api/follow-ups', [])->assertStatus(403);
        $this->postJson('/api/bookings', [])->assertStatus(403);
        $this->postJson('/api/payments', [])->assertStatus(403);
        $this->putJson('/api/payments/1/verify', [])->assertStatus(403);
        $this->postJson('/api/payment-schemes', [])->assertStatus(403);
        $this->postJson('/api/reports/summarize', [])->assertStatus(403);
    }

    public function test_super_admin_cannot_manage_payments_or_sales_data_and_can_only_view(): void
    {
        $superAdmin = User::where('role', User::ROLE_SUPER_ADMIN)->firstOrFail();
        Sanctum::actingAs($superAdmin);

        // Can view sales, payments, logs, sessions, settings
        $this->getJson('/api/sales')->assertStatus(200);
        $this->getJson('/api/payments')->assertStatus(200);
        $this->getJson('/api/activity-logs')->assertStatus(200);
        $this->getJson('/api/system-logs')->assertStatus(200);
        $this->getJson('/api/sessions')->assertStatus(200);
        $this->getJson('/api/settings')->assertStatus(200);

        // Cannot manage sales data
        $this->postJson('/api/sales', [])->assertStatus(403);
        $this->putJson('/api/sales/3', [])->assertStatus(403);
        $this->deleteJson('/api/sales/3')->assertStatus(403);
        $this->postJson('/api/sales/3/reset-password', [])->assertStatus(403);

        // Cannot manage payments
        $this->postJson('/api/payments', [])->assertStatus(403);
        $this->putJson('/api/payments/1', [])->assertStatus(403);
        $this->deleteJson('/api/payments/1')->assertStatus(403);
        $this->putJson('/api/payments/1/verify', [])->assertStatus(403);
    }

    public function test_sales_can_record_payment_but_cannot_verify_or_manage_sales(): void
    {
        $sales = User::where('role', User::ROLE_SALES)->firstOrFail();
        Sanctum::actingAs($sales);

        // Sales passes role middleware on POST /payments (fails validation 422, not 403)
        $this->postJson('/api/payments', [])->assertStatus(422);

        // Sales cannot verify payments or manage sales accounts
        $this->putJson('/api/payments/1/verify', [])->assertStatus(403);
        $this->postJson('/api/sales', [])->assertStatus(403);
    }
}
