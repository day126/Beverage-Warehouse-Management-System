<?php

namespace App\Http\Controllers;

use App\Models\InventoryIdempotencyKey;
use App\Models\StockOpname;
use App\Models\User;
use App\Models\WarehouseSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    private const ADMIN_EMAIL = 'admin@warehouse.com';

    public function index(Request $request): View
    {
        $isAdmin = $request->user()->can('manage-users');
        $users = $isAdmin
            ? User::query()->orderBy('name')->paginate(20)
            : null;

        return view('settings.index', [
            'settings' => WarehouseSetting::current(),
            'settingsAvailable' => Schema::hasTable('warehouse_settings'),
            'isAdmin' => $isAdmin,
            'users' => $users,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        if (! Schema::hasTable('warehouse_settings')) {
            return back()->with('error', 'Pengaturan belum dapat disimpan. Terapkan migrasi warehouse settings terlebih dahulu.');
        }

        $data = $request->validate([
            'warehouse_name' => ['sometimes', 'required', 'string', 'max:255'],
            'address' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'default_stock_minimum' => ['sometimes', 'required', 'integer', 'min:0', 'max:2147483647'],
            'critical_stock_threshold' => ['sometimes', 'required', 'integer', 'min:0', 'max:2147483647'],
            'milliliters_per_point' => ['sometimes', 'required', 'integer', 'min:1', 'max:100000'],
            'locations' => ['sometimes', 'required', 'string', 'max:5000'],
        ]);

        if (array_key_exists('locations', $data)) {
            $locations = collect(preg_split('/\R/u', $data['locations']) ?: [])
                ->map(fn (string $location): string => trim($location))
                ->filter()
                ->unique()
                ->values();

            if ($locations->isEmpty()) {
                return back()->withInput()->withErrors(['locations' => 'Minimal satu lokasi gudang harus tersedia.']);
            }

            $data['locations'] = $locations->all();
        }

        $settings = WarehouseSetting::query()->firstOrNew(
            ['scope' => 'warehouse'],
            WarehouseSetting::defaults()
        );
        $settings->fill($data)->save();
        WarehouseSetting::clearCache();

        return back()->with('success', 'Pengaturan gudang berhasil disimpan.');
    }

    public function updateAccount(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        if (strcasecmp($user->email, self::ADMIN_EMAIL) === 0
            && strcasecmp($data['email'], self::ADMIN_EMAIL) !== 0) {
            return back()->withInput()->withErrors([
                'email' => 'Email akun admin utama tidak dapat diubah karena digunakan untuk otorisasi administrator.',
            ]);
        }

        $user->update($data);

        return back()->with('success', 'Profil akun berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->update(['password' => $data['password']]);
        $request->session()->regenerate();

        return back()->with('success', 'Kata sandi berhasil diperbarui.');
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::create($data);

        return back()->with('success', 'Akun pengguna berhasil dibuat.');
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        abort_if(strcasecmp($user->email, self::ADMIN_EMAIL) === 0, 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);

        return back()->with('success', 'Akun pengguna berhasil diperbarui.');
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user()) || strcasecmp($user->email, self::ADMIN_EMAIL) === 0) {
            return back()->with('error', 'Akun admin utama dan akun yang sedang digunakan tidak dapat dihapus.');
        }

        if (StockOpname::query()->where('user_id', $user->id)->exists()
            || InventoryIdempotencyKey::query()->where('user_id', $user->id)->exists()) {
            return back()->with('error', 'Akun tidak dapat dihapus karena sudah memiliki riwayat operasional.');
        }

        $user->delete();

        return back()->with('success', 'Akun pengguna berhasil dihapus.');
    }
}
