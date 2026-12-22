<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Division;
use App\Models\IMS\ImsMasterDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MasterAccessControlTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeUser(array $overrides = []): User
    {
        $suffix = uniqid();

        return User::create(array_merge([
            'username' => 'mac_' . $suffix,
            'email' => 'mac_' . $suffix . '@example.com',
            'password' => Hash::make('password123'),
            'nama_lengkap' => 'Access User ' . $suffix,
            'nik' => random_int(10000000, 99999999),
            'role' => 'user',
            'departemen' => 'Engineering',
            'bagian' => 'Manufacturing',
            'jabatan' => 'Staff',
            'is_active' => true,
        ], $overrides));
    }

    public function test_dc_center_can_access_master_approval_and_organization_but_not_master_user(): void
    {
        $dcCenter = $this->makeUser([
            'departemen' => 'IMS',
            'jabatan' => 'dc_center',
        ]);

        $this->actingAs($dcCenter)->get(route('approval-workflows.index'))->assertOk();
        $this->actingAs($dcCenter)->getJson(route('approval-workflows.data'))->assertOk();
        $this->actingAs($dcCenter)->get(route('organization.index'))->assertOk();
        $this->actingAs($dcCenter)->getJson(route('organization.data'))->assertOk();

        $this->actingAs($dcCenter)->get(route('users.index'))->assertForbidden();
    }

    public function test_regular_user_cannot_access_master_approval_or_organization(): void
    {
        $regular = $this->makeUser();

        $this->actingAs($regular)->get(route('approval-workflows.index'))->assertForbidden();
        $this->actingAs($regular)->get(route('organization.index'))->assertForbidden();
        $this->actingAs($regular)->get(route('users.index'))->assertForbidden();
    }

    public function test_admin_can_access_all_master_pages(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);

        $this->actingAs($admin)->get(route('approval-workflows.index'))->assertOk();
        $this->actingAs($admin)->get(route('organization.index'))->assertOk();
        $this->actingAs($admin)->get(route('users.index'))->assertOk();
    }

    public function test_ims_sidebar_shows_master_links_only_for_admin_and_dc_center(): void
    {
        $dcCenter = $this->makeUser([
            'departemen' => 'IMS',
            'jabatan' => 'dc_center',
        ]);
        $regular = $this->makeUser();

        $this->actingAs($dcCenter)->get(route('ims.dashboard'))
            ->assertOk()
            ->assertSee('Master Approval')
            ->assertSee('Master Dept &amp; Divisi', false);

        $this->actingAs($regular)->get(route('ims.dashboard'))
            ->assertOk()
            ->assertDontSee('Master Approval')
            ->assertDontSee('Master Dept &amp; Divisi', false);
    }

    public function test_validation_errors_return_clear_indonesian_messages_instead_of_translation_keys(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $code = 'TST' . random_int(100, 999);
        $deptName = 'Dept Unik ' . uniqid();
        $divName = 'Div Unik ' . uniqid();

        Department::create(['code' => $code, 'name' => $deptName, 'is_active' => true]);
        Division::create(['code' => 'DV' . random_int(10, 99), 'name' => $divName, 'is_active' => true]);

        $dupDeptResp = $this->actingAs($admin)->postJson(route('organization.departments.store'), [
            'code' => $code,
            'name' => $deptName,
        ]);
        $dupDeptResp->assertStatus(422)
            ->assertJsonFragment(['code' => ['Kode departemen sudah terdaftar. Gunakan kode lain.']])
            ->assertJsonFragment(['name' => ['Nama departemen sudah terdaftar. Gunakan nama lain.']]);

        $dupDivResp = $this->actingAs($admin)->postJson(route('organization.divisions.store'), [
            'name' => $divName,
        ]);
        $dupDivResp->assertStatus(422)
            ->assertJsonFragment(['name' => ['Nama divisi/bagian sudah terdaftar. Gunakan nama lain.']]);

        $docNum = 'SOP/VAL/' . uniqid();
        ImsMasterDocument::create([
            'doc_number' => $docNum,
            'doc_title' => 'Existing Doc',
            'type_of_doc' => 'SOP',
            'dept' => $deptName,
            'div' => $divName,
            'revision_number' => 0,
            'status' => 'Aktif',
        ]);

        $dupMlodResp = $this->actingAs($admin)->postJson(route('ims.document-control.mlod.internal.store'), [
            'doc_number' => $docNum,
            'doc_title' => 'Duplicate MLOD',
            'type_of_doc' => 'SOP',
            'dept' => $deptName,
            'div' => $divName,
            'revision_number' => 0,
            'status' => 'Aktif',
        ]);
        $dupMlodResp->assertStatus(422)
            ->assertJsonFragment(['doc_number' => ['Nomor dokumen (Doc. Number) sudah terdaftar di MLOD Internal.']]);
    }
}
