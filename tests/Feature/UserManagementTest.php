<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'username' => 'usr_' . uniqid(),
            'nama_lengkap' => 'Regular User',
            'email' => uniqid('usr_') . '@bas.test',
            'password' => bcrypt('password'),
            'jabatan' => 'staff',
            'role' => 'user',
            'departemen' => 'Engineering',
            'bagian' => 'Technical',
            'nik' => (string) random_int(100000, 999999),
        ], $overrides));
    }

    public function test_non_admin_cannot_access_user_management_endpoints(): void
    {
        $user = $this->makeUser(['role' => 'user']);

        $this->actingAs($user)->get(route('users.index'))->assertStatus(403);
        $this->actingAs($user)->getJson(route('users.get'))->assertStatus(403);
        $this->actingAs($user)->postJson(route('users.store'), [])->assertStatus(403);
    }

    public function test_admin_can_view_ims_styled_user_management_without_datatables(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'departemen' => 'IMS', 'bagian' => 'Quality']);

        $resp = $this->actingAs($admin)->get(route('users.index'));
        $resp->assertStatus(200);
        $resp->assertSee('Engineering');
        $resp->assertSee('Technical');
        $resp->assertDontSee('IMS Modules', false);
        $resp->assertDontSee('DataTable', false);
    }

    public function test_admin_can_create_update_and_delete_user_with_ims_standard_fields(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'departemen' => 'IMS', 'bagian' => 'Quality']);
        $username = 'spv_eng_' . uniqid();

        // Reject invalid non-IMS department/division
        $this->actingAs($admin)->postJson(route('users.store'), [
            'username' => $username,
            'nama_lengkap' => 'Andi Wijaya',
            'password' => 'secret123',
            'email' => $username . '@bas.test',
            'jabatan' => 'supervisor',
            'role' => 'user',
            'nik' => '998877',
            'departemen' => 'Divisi Tidak Valid',
            'bagian' => 'Bagian Tidak Valid',
        ])->assertStatus(422)->assertJsonValidationErrors(['departemen', 'bagian']);

        // Create valid user
        $this->actingAs($admin)->postJson(route('users.store'), [
            'username' => $username,
            'nama_lengkap' => 'Andi Wijaya',
            'password' => 'secret123',
            'email' => $username . '@bas.test',
            'jabatan' => 'supervisor',
            'role' => 'user',
            'nik' => '998877',
            'departemen' => 'Engineering',
            'bagian' => 'Technical',
        ])->assertStatus(200)->assertJsonStructure(['success']);

        $created = User::where('username', $username)->firstOrFail();
        $this->assertEquals('Andi Wijaya', $created->nama_lengkap);
        $this->assertEquals('Engineering', $created->departemen);
        $this->assertEquals('Technical', $created->bagian);
        $this->assertEquals('supervisor', $created->jabatan);

        // Update user
        $this->actingAs($admin)->postJson(route('users.update', $created->id), [
            'username' => $username,
            'nama_lengkap' => 'Andi Wijaya Updated',
            'email' => $username . '@bas.test',
            'jabatan' => 'dept_head',
            'role' => 'user',
            'nik' => '998878',
            'departemen' => 'Production',
            'bagian' => 'Manufacturing',
        ])->assertStatus(200)->assertJsonStructure(['success']);

        $created->refresh();
        $this->assertEquals('Andi Wijaya Updated', $created->nama_lengkap);
        $this->assertEquals('Production', $created->departemen);
        $this->assertEquals('Manufacturing', $created->bagian);
        $this->assertEquals('dept_head', $created->jabatan);

        // Delete user
        $this->actingAs($admin)->deleteJson(route('users.destroy', $created->id))
            ->assertStatus(200)
            ->assertJsonStructure(['success']);

        $this->assertNull(User::find($created->id));
    }
}
