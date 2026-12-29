<?php

namespace Tests\Feature;

use App\Models\CertificateRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_staff_with_only_selected_permissions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $response = $this->actingAs($admin)->post(route('staff-users.store'), [
            'name' => 'موظف الطلبات',
            'email' => 'requests.staff@example.test',
            'password' => 'Initial-Staff123',
            'password_confirmation' => 'Initial-Staff123',
            'permissions' => ['manage-certificate-requests'],
        ]);

        $staff = User::where('email', 'requests.staff@example.test')->firstOrFail();
        $response->assertRedirect(route('staff-users.index'));
        $this->assertSame('registrar', $staff->role);
        $this->assertTrue($staff->is_active);
        $this->assertTrue($staff->can('manage-certificate-requests'));
        $this->assertFalse($staff->can('issue-certificates'));
        $this->assertFalse($staff->can('manage-students'));
        $this->assertFalse($staff->can('manage-staff-users'));

        $this->actingAs($staff)
            ->get(route('certificate-requests.index'))
            ->assertOk();
        $this->get(route('students.index'))->assertForbidden();
        $this->get(route('staff-users.index'))->assertForbidden();
    }

    public function test_only_admin_can_manage_staff_and_admin_accounts_cannot_be_edited_there(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $registrar = User::factory()->create(['role' => 'registrar']);

        $this->actingAs($registrar)
            ->get(route('staff-users.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('staff-users.edit', $admin))
            ->assertNotFound();
    }

    public function test_request_permission_allows_review_but_not_issuing_certificates(): void
    {
        $staff = User::factory()->create([
            'role' => 'registrar',
            'staff_permissions' => ['manage-certificate-requests'],
        ]);
        $student = User::factory()->create([
            'role' => 'student',
            'student_number' => '2025-STAFF-001',
        ]);
        $request = CertificateRequest::create([
            'request_number' => 'VXR-2026-STAFF001',
            'student_id' => $student->id,
            'submitted_by' => $student->id,
            'degree' => 'بكالوريوس',
            'faculty' => 'كلية الاختبار',
            'major' => 'نظم المعلومات',
            'graduation_date' => '2025-06-15',
            'honors' => 'ممتاز',
            'status' => CertificateRequest::STATUS_SUBMITTED,
        ]);

        $this->actingAs($staff)
            ->post(route('certificate-requests.assign', $request))
            ->assertRedirect();
        $request->refresh();
        $this->assertSame(CertificateRequest::STATUS_UNDER_REVIEW, $request->status);

        $this->post(route('certificate-requests.status', $request), [
            'status' => CertificateRequest::STATUS_APPROVED,
        ])->assertRedirect();

        $this->post(route('certificate-requests.issue', $request))
            ->assertForbidden();
    }

    public function test_admin_can_suspend_staff_and_suspended_session_is_ended(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create([
            'role' => 'registrar',
            'staff_permissions' => ['view-dashboard'],
        ]);

        $this->actingAs($admin)
            ->put(route('staff-users.update', $staff), [
                'name' => $staff->name,
                'email' => $staff->email,
                'permissions' => ['view-dashboard'],
                'is_active' => '0',
            ])
            ->assertRedirect(route('staff-users.index'));

        $this->assertFalse($staff->fresh()->is_active);
        $staff->refresh();
        $this->actingAs($staff)
            ->get(route('home'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_staff_account_cannot_be_created_without_a_granted_permission(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('staff-users.store'), [
                'name' => 'موظف بلا صلاحيات',
                'email' => 'no.permissions@example.test',
                'password' => 'Initial-Staff123',
                'password_confirmation' => 'Initial-Staff123',
                'permissions' => ['manage-staff-users'],
            ])
            ->assertSessionHasErrors('permissions.0');

        $this->assertDatabaseMissing('users', ['email' => 'no.permissions@example.test']);
    }
}
