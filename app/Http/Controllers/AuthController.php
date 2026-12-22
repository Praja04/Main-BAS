<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use App\Models\User;
use App\Services\OrganizationMasterService;
use App\Services\PortalTokenService;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    protected PortalTokenService $portalTokenService;
    protected OrganizationMasterService $orgService;

    public function __construct(PortalTokenService $portalTokenService, OrganizationMasterService $orgService)
    {
        $this->portalTokenService = $portalTokenService;
        $this->orgService = $orgService;
    }

    /**
     * Tampilkan form login.
     * Jika ada ?portal=xxx, simpan di session untuk SSO redirect setelah login.
     * Jika user sudah login dan ada ?portal=xxx, langsung redirect ke portal.
     */
    public function showLoginForm(Request $request)
    {
        if ($request->has('portal')) {
            $portal = $request->query('portal');

            // Jika sudah login, langsung redirect ke portal
            if (Auth::check()) {
                return $this->redirectToPortal(Auth::user(), $portal);
            }

            // Simpan target portal di session untuk dipakai setelah login
            Session::put('sso_portal', $portal);
        }

        return view('auth.login');
    }

    /**
     * Proses login dengan rate limiting (maksimal 5x gagal per menit per username + IP).
     */
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $maxAttempts = 5;
        $decaySeconds = 60;
        $throttleKey = Str::transliterate(Str::lower(trim((string) $request->username))) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            Log::warning('Login rate limit exceeded', [
                'username' => $request->username,
                'ip' => $request->ip(),
                'retry_after' => $seconds,
            ]);

            return response()->json([
                'success' => false,
                'message' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
                'retry_after' => $seconds,
            ], 429)->header('Retry-After', (string) $seconds);
        }

        $user = User::where('username', $request->username)
            ->orWhere('nik', $request->username)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            RateLimiter::hit($throttleKey, $decaySeconds);
            $remaining = RateLimiter::remaining($throttleKey, $maxAttempts);

            return response()->json([
                'success' => false,
                'message' => $remaining > 0
                    ? "Username atau password salah. Sisa percobaan: {$remaining} kali."
                    : 'Username atau password salah. Batas percobaan tercapai, silakan tunggu 1 menit sebelum mencoba lagi.',
                'remaining_attempts' => $remaining,
            ], 401);
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user);
        $request->session()->regenerate();

        // Cek apakah ada tujuan portal SSO dari session
        $portal = Session::pull('sso_portal');

        if ($portal) {
            Session::forget('url.intended');
            $redirectUrl = $this->portalTokenService->generateRedirectUrl($user, $portal);

            if (!$redirectUrl) {
                Log::warning("SSO: Portal tidak valid [{$portal}] pada saat login");
                // Fallback ke dashboard jika portal tidak valid
                $redirectUrl = route('dashboard.index');
            }
        } else {
            $redirectUrl = $this->resolveIntendedRedirectUrl($request);
        }

        return response()->json([
            'success'  => true,
            'message'  => 'Selamat datang, ' . $user->username,
            'redirect' => $redirectUrl,
        ]);
    }

    /**
     * Resolve safe internal intended URL after login, falling back to dashboard.
     */
    protected function resolveIntendedRedirectUrl(Request $request): string
    {
        $intendedUrl = Session::pull('url.intended');
        $fallback = route('dashboard.index');

        if (!is_string($intendedUrl) || trim($intendedUrl) === '') {
            return $fallback;
        }

        $intendedUrl = trim($intendedUrl);
        $isRelative = str_starts_with($intendedUrl, '/') && !str_starts_with($intendedUrl, '//');
        $host = parse_url($intendedUrl, PHP_URL_HOST);

        if (!$isRelative && (!is_string($host) || strcasecmp($host, $request->getHost()) !== 0)) {
            return $fallback;
        }

        $path = (string) (parse_url($intendedUrl, PHP_URL_PATH) ?? '/');
        if (in_array($path, ['/login', '/logout'], true)) {
            return $fallback;
        }

        return $intendedUrl;
    }

    /**
     * Helper: generate token dan redirect user ke portal.
     */
    protected function redirectToPortal(User $user, string $portal)
    {
        $url = $this->portalTokenService->generateRedirectUrl($user, $portal);

        if (!$url) {
            return redirect()->route('dashboard.index')->with('error', 'Portal tidak valid');
        }

        return redirect()->away($url);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->flush();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('message', 'Logout berhasil');
    }

    // ==================== User Management ====================

    public function manage_user()
    {
        return view('user.manage_user', [
            'departments' => $this->orgService->getDepartmentNames(),
            'divisions' => $this->orgService->getDivisionNames(),
            'divisionItems' => $this->orgService->getActiveDivisions(),
            'jabatanOptions' => config('ims.jabatan_options', []),
        ]);
    }

    public function getUsers()
    {
        $users = User::select('id', 'username', 'nama_lengkap', 'jabatan', 'role', 'email', 'nik', 'image', 'created_at', 'departemen', 'bagian')
            ->orderByDesc('id')
            ->get();

        return response()->json($users);
    }

    public function store(Request $request)
    {
        $request->validate([
            'username'     => 'required|string|max:255|unique:users,username',
            'nama_lengkap' => 'required|string|max:255',
            'password'     => 'required|string|min:6',
            'email'        => 'required|email|max:255',
            'jabatan'      => ['required', 'string', Rule::in(array_keys(config('ims.jabatan_options', [])))],
            'role'         => 'required|in:admin,user',
            'nik'          => 'required|string|max:50',
            'departemen'   => ['required', 'string', Rule::in($this->orgService->getDepartmentNames())],
            'bagian'       => ['required', 'string', Rule::in($this->orgService->getDivisionNames())],
            'image'        => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $imageName = null;
        if ($request->hasFile('image')) {
            $uploadDir = public_path('uploads/users');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $imageName = time() . '.' . $request->image->extension();
            $request->image->move($uploadDir, $imageName);
        }

        User::create([
            'username'     => $request->username,
            'nama_lengkap' => $request->nama_lengkap,
            'password'     => bcrypt($request->password),
            'email'        => $request->email,
            'nik'          => $request->nik,
            'jabatan'      => $request->jabatan,
            'role'         => $request->role,
            'departemen'   => $request->departemen,
            'bagian'       => $request->bagian,
            'image'        => $imageName,
        ]);

        return response()->json(['success' => 'User created successfully.']);
    }

    public function edit($id)
    {
        $user = User::findOrFail($id);
        return response()->json($user);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'username'     => 'required|string|max:255|unique:users,username,' . $id,
            'nama_lengkap' => 'required|string|max:255',
            'email'        => 'required|email|max:255',
            'jabatan'      => ['required', 'string', Rule::in(array_keys(config('ims.jabatan_options', [])))],
            'role'         => 'required|in:admin,user',
            'nik'          => 'required|string|max:50',
            'departemen'   => ['required', 'string', Rule::in($this->orgService->getDepartmentNames())],
            'bagian'       => ['required', 'string', Rule::in($this->orgService->getDivisionNames())],
            'password'     => 'nullable|string|min:6',
            'image'        => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $user = User::findOrFail($id);

        if ($request->hasFile('image')) {
            $uploadDir = public_path('uploads/users');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            if ($user->image && file_exists($uploadDir . '/' . $user->image)) {
                unlink($uploadDir . '/' . $user->image);
            }
            $imageName = time() . '.' . $request->image->extension();
            $request->image->move($uploadDir, $imageName);
            $user->image = $imageName;
        }

        $user->update([
            'username'     => $request->username,
            'nama_lengkap' => $request->nama_lengkap,
            'email'        => $request->email,
            'jabatan'      => $request->jabatan,
            'role'         => $request->role,
            'nik'          => $request->nik,
            'departemen'   => $request->departemen,
            'bagian'       => $request->bagian,
            'password'     => $request->password ? bcrypt($request->password) : $user->password,
        ]);

        return response()->json(['success' => 'User updated successfully.']);
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        if ($user->image && file_exists(public_path('uploads/users/' . $user->image))) {
            unlink(public_path('uploads/users/' . $user->image));
        }
        $user->delete();
        return response()->json(['success' => 'User deleted successfully.']);
    }

    public function getTotalUsers()
    {
        $totalUsers = User::count();

        return response()->json([
            'success'     => true,
            'total_users' => $totalUsers,
        ]);
    }
}
