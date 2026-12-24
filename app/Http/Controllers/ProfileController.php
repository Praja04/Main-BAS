<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\OrganizationMasterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function __construct(protected OrganizationMasterService $orgService)
    {
        $this->middleware('auth');
    }

    public function show()
    {
        $user = Auth::user();
        return view('profile.show', compact('user'));
    }

    public function edit()
    {
        $user = Auth::user();

        return view('profile.edit', [
            'user' => $user,
            'departments' => $this->orgService->getDepartmentNames(),
            'divisions' => $this->orgService->getDivisionNames(),
            'divisionItems' => $this->orgService->getActiveDivisions(),
        ]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'username' => 'required|string|unique:users,username,' . $user->id,
            'nama_lengkap' => 'required|string',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'nik' => 'required|string|unique:users,nik,' . $user->id,
            'departemen' => ['required', 'string', Rule::in($this->orgService->getDepartmentNames())],
            'bagian' => ['required', 'string', Rule::in($this->orgService->getDivisionNames())],
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ], [
            'departemen.required' => 'Departemen wajib dipilih.',
            'departemen.in' => 'Departemen yang dipilih tidak terdaftar di Master Departemen.',
            'bagian.required' => 'Divisi / Bagian wajib dipilih.',
            'bagian.in' => 'Divisi / Bagian yang dipilih tidak terdaftar di Master Divisi.',
        ]);

        if ($request->hasFile('image')) {
            // Hapus gambar lama jika ada
            if ($user->image && file_exists(public_path('uploads/users/' . $user->image))) {
                unlink(public_path('uploads/users/' . $user->image));
            }

            // Upload gambar baru ke public/uploads/users
            $file = $request->file('image');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/users'), $filename);
            $user->image = $filename;
        }

        $user->update([
            'username' => $request->username,
            'nama_lengkap' => $request->nama_lengkap,
            'email' => $request->email,
            'nik' => $request->nik,
            'departemen' => $request->departemen,
            'bagian' => $request->bagian,
            'image' => $user->image ?? $user->getOriginal('image'),
        ]);

        return redirect()->route('profile.show')->with('success', 'Profil berhasil diperbarui');
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Password saat ini salah']);
        }

        $user->update([
            'password' => Hash::make($request->new_password)
        ]);

        return back()->with('success', 'Password berhasil diubah');
    }
}
