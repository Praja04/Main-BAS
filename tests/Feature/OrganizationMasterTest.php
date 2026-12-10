<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Division;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrganizationMasterTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'username' => 'org_usr_' . uniqid(),
            'nama_lengkap' => 'Org User',
            'email' => uniqid('org_') . '@bas.test',
            'password' => bcrypt('password'),
            'jabatan' => 'staff',
            'role' => 'user',
            'departemen' => 'Engineering',
            'bagian' => 'Technical',
            'nik' => (string) random_int(100000, 999999),
        ], $overrides));
    }

    public function test_non_admin_cannot_access_organization_master_endpoints(): void
    {
        $user = $this->makeUser(['role' => 'user']);

        $this->actingAs($user)->get(route('organization.index'))->assertStatus(403);
        $this->actingAs($user)->getJson(route('organization.data'))->assertStatus(403);
        $this->actingAs($user)->postJson(route('organization.departments.store'), [])->assertStatus(403);
        $this->actingAs($user)->postJson(route('organization.divisions.store'), [])->assertStatus(403);
    }

    public function test_admin_can_crud_toggle_and_protect_used_departments_and_divisions(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'departemen' => 'IMS', 'bagian' => 'Quality']);

        $indexResp = $this->actingAs($admin)->get(route('organization.index'));
        $indexResp->assertStatus(200);
        $indexResp->assertSee('Master Departemen');
        $indexResp->assertDontSee('DataTable', false);

        // Seeded data present
        $this->actingAs($admin)->getJson(route('organization.data'))
            ->assertStatus(200)
            ->assertJsonFragment(['name' => 'Engineering'])
            ->assertJsonFragment(['name' => 'Technical']);

        // Ensure a user actually references Engineering & Technical
        $this->makeUser(['departemen' => 'Engineering', 'bagian' => 'Technical']);

        // Deleting a department still used by a user returns 422
        $engDept = Department::where('name', 'Engineering')->firstOrFail();
        $this->actingAs($admin)->deleteJson(route('organization.departments.destroy', $engDept))
            ->assertStatus(422);

        // Deleting a division still used by a user returns 422
        $techDiv = Division::where('name', 'Technical')->firstOrFail();
        $this->actingAs($admin)->deleteJson(route('organization.divisions.destroy', $techDiv))
            ->assertStatus(422);

        // Create, update, toggle, delete unused department
        $deptName = 'RND Test ' . uniqid();
        $this->actingAs($admin)->postJson(route('organization.departments.store'), [
            'code' => 'rnd' . random_int(10, 99),
            'name' => $deptName,
            'is_active' => true,
        ])->assertStatus(200)->assertJson(['success' => true]);

        $createdDept = Department::where('name', $deptName)->firstOrFail();

        // Create linked division
        $divName = 'Packaging Lab ' . uniqid();
        $this->actingAs($admin)->postJson(route('organization.divisions.store'), [
            'department_id' => $createdDept->id,
            'code' => 'PKL',
            'name' => $divName,
            'is_active' => true,
        ])->assertStatus(200)->assertJson(['success' => true]);

        $createdDiv = Division::where('name', $divName)->firstOrFail();
        $this->assertEquals($createdDept->id, $createdDiv->department_id);

        // Toggle inactive & back
        $this->actingAs($admin)->patchJson(route('organization.divisions.toggle', $createdDiv))
            ->assertStatus(200)
            ->assertJson(['is_active' => false]);
        $this->actingAs($admin)->patchJson(route('organization.departments.toggle', $createdDept))
            ->assertStatus(200)
            ->assertJson(['is_active' => false]);

        // Delete unused division & department
        $this->actingAs($admin)->deleteJson(route('organization.divisions.destroy', $createdDiv))
            ->assertStatus(200);
        $this->actingAs($admin)->deleteJson(route('organization.departments.destroy', $createdDept))
            ->assertStatus(200);

        $this->assertNull(Division::find($createdDiv->id));
        $this->assertNull(Department::find($createdDept->id));
    }

    public function test_newly_created_department_and_division_work_across_users_workflows_and_rfd(): void
    {
        Storage::fake('public');

        $admin = $this->makeUser(['role' => 'admin', 'departemen' => 'IMS', 'bagian' => 'Quality']);
        $newDeptName = 'Safety EHS ' . uniqid();
        $newDivName = 'Environment Audit ' . uniqid();

        $this->actingAs($admin)->postJson(route('organization.departments.store'), [
            'code' => 'EHS' . random_int(10, 99),
            'name' => $newDeptName,
            'is_active' => true,
        ])->assertStatus(200);

        $dept = Department::where('name', $newDeptName)->firstOrFail();

        $this->actingAs($admin)->postJson(route('organization.divisions.store'), [
            'department_id' => $dept->id,
            'code' => 'ENV',
            'name' => $newDivName,
            'is_active' => true,
        ])->assertStatus(200);

        // User creation accepts newly added master dept & division
        $spvUsername = 'ehs_spv_' . uniqid();
        $this->actingAs($admin)->postJson(route('users.store'), [
            'username' => $spvUsername,
            'nama_lengkap' => 'SPV EHS Baru',
            'password' => 'secret123',
            'email' => $spvUsername . '@bas.test',
            'jabatan' => 'supervisor',
            'role' => 'user',
            'nik' => '777888',
            'departemen' => $newDeptName,
            'bagian' => $newDivName,
        ])->assertStatus(200);

        $spvUser = User::where('username', $spvUsername)->firstOrFail();

        // Master Approval accepts newly added master dept & division
        $this->actingAs($admin)->postJson(route('approval-workflows.store'), [
            'module' => 'document_control',
            'approval_role' => 'SPV',
            'dept' => $newDeptName,
            'div' => $newDivName,
            'user_id' => $spvUser->id,
            'is_active' => true,
        ])->assertStatus(200);

        // RFD creation accepts newly added master dept & division
        $this->actingAs($spvUser)->postJson(route('ims.document-control.store'), [
            'requester_name' => 'SPV EHS Baru',
            'dept' => $newDeptName,
            'div' => $newDivName,
            'type_of_req' => 'New Doc.',
            'type_of_doc' => 'Form Digital',
            'doc_number' => 'FRM-EHS-' . random_int(100, 999),
            'doc_title' => 'Form Inspeksi Lingkungan',
            'detail_before' => '-',
            'detail_after' => 'Form baru inspeksi lingkungan',
            'file_upload' => UploadedFile::fake()->create('ehs.pdf', 100, 'application/pdf'),
        ])->assertStatus(200)->assertJson(['success' => true]);
    }
}
