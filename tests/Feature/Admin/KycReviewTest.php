<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Merchant;
use App\Models\MerchantKyc;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KycReviewTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;
    private Merchant $merchant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
        ]);

        $this->merchant = Merchant::create([
            'business_name' => 'Test Business',
            'business_email' => 'merchant@test.com',
            'phone' => '08012345678',
            'password' => bcrypt('Password1'),
            'status' => 'inactive',
            'kyc_status' => 'submitted',
            'business_type' => 'individual',
            'available_balance' => 0,
            'pending_balance' => 0,
            'withdrawn_balance' => 0,
        ]);

        MerchantKyc::create([
            'merchant_id' => $this->merchant->id,
            'bvn' => '12345678901',
            'nin' => '98765432101',
            'government_id_path' => 'kyc/' . $this->merchant->id . '/government_id.pdf',
            'proof_of_address_path' => 'kyc/' . $this->merchant->id . '/proof_of_address.pdf',
            'passport_photo_path' => 'kyc/' . $this->merchant->id . '/passport_photo.jpg',
            'bank_name' => 'First Bank',
            'bank_account_number' => '0123456789',
            'bank_account_name' => 'Test Business Account',
            'submitted_at' => now(),
        ]);
    }

    public function test_kyc_approval_sets_status_approved_and_active_and_reviewed_at(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.kyc.approve', $this->merchant));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->merchant->refresh();
        $this->assertEquals('approved', $this->merchant->kyc_status);
        $this->assertEquals('active', $this->merchant->status);

        $kyc = $this->merchant->kyc;
        $this->assertNotNull($kyc->reviewed_at);
    }

    public function test_kyc_rejection_requires_reason(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.kyc.reject', $this->merchant), []);

        $response->assertSessionHasErrors('reason');

        $this->merchant->refresh();
        $this->assertEquals('submitted', $this->merchant->kyc_status);
    }

    public function test_kyc_rejection_sets_status_rejected_and_stores_reason(): void
    {
        $reason = 'Documents are blurry and unreadable';

        $response = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.kyc.reject', $this->merchant), [
                'reason' => $reason,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->merchant->refresh();
        $this->assertEquals('rejected', $this->merchant->kyc_status);

        $kyc = $this->merchant->kyc;
        $this->assertEquals($reason, $kyc->rejection_reason);
        $this->assertNotNull($kyc->reviewed_at);
    }

    public function test_admin_kyc_list_shows_submitted_merchants_by_default(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.kyc-review'));

        $response->assertStatus(200);
        $response->assertSee('Test Business');
    }

    public function test_admin_kyc_list_filters_by_status(): void
    {
        // Create an approved merchant
        $approvedMerchant = Merchant::create([
            'business_name' => 'Approved Business',
            'business_email' => 'approved@test.com',
            'phone' => '08099999999',
            'password' => bcrypt('Password1'),
            'status' => 'active',
            'kyc_status' => 'approved',
            'business_type' => 'individual',
            'available_balance' => 0,
            'pending_balance' => 0,
            'withdrawn_balance' => 0,
        ]);

        MerchantKyc::create([
            'merchant_id' => $approvedMerchant->id,
            'bvn' => '11111111111',
            'nin' => '22222222222',
            'bank_name' => 'GTBank',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Approved Account',
            'submitted_at' => now()->subDay(),
            'reviewed_at' => now(),
        ]);

        // Filter by approved status
        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.kyc-review', ['status' => 'approved']));

        $response->assertStatus(200);
        $response->assertSee('Approved Business');
        $response->assertDontSee('Test Business');

        // Filter by submitted status
        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.kyc-review', ['status' => 'submitted']));

        $response->assertStatus(200);
        $response->assertSee('Test Business');
        $response->assertDontSee('Approved Business');
    }

    public function test_secure_document_serving_route(): void
    {
        Storage::fake();

        $filePath = 'kyc/' . $this->merchant->id . '/government_id.pdf';
        Storage::put($filePath, 'fake-pdf-content');

        $this->merchant->kyc->update(['government_id_path' => $filePath]);

        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.kyc-document', [
                'merchant' => $this->merchant->slug,
                'field' => 'government_id_path',
            ]));

        $response->assertStatus(200);
    }

    public function test_secure_document_serving_rejects_invalid_field(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.kyc-document', [
                'merchant' => $this->merchant->slug,
                'field' => 'invalid_field',
            ]));

        $response->assertStatus(404);
    }

    public function test_audit_log_created_on_kyc_approval(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.kyc.approve', $this->merchant));

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Merchant::class,
            'auditable_id' => $this->merchant->id,
            'action' => 'kyc_approved',
            'user_type' => 'admin',
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_audit_log_created_on_kyc_rejection(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.kyc.reject', $this->merchant), [
                'reason' => 'Invalid documents',
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Merchant::class,
            'auditable_id' => $this->merchant->id,
            'action' => 'kyc_rejected',
            'user_type' => 'admin',
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_cannot_approve_non_submitted_merchant(): void
    {
        $this->merchant->update(['kyc_status' => 'pending']);

        $response = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.kyc.approve', $this->merchant));

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->merchant->refresh();
        $this->assertEquals('pending', $this->merchant->kyc_status);
    }

    public function test_cannot_reject_non_submitted_merchant(): void
    {
        $this->merchant->update(['kyc_status' => 'approved']);

        $response = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.kyc.reject', $this->merchant), [
                'reason' => 'Some reason',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->merchant->refresh();
        $this->assertEquals('approved', $this->merchant->kyc_status);
    }
}
