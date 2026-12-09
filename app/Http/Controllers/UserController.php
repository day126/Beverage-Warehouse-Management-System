<?php

namespace App\Http\Controllers;

use App\Models\InventoryIdempotencyKey;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::query()->orderBy('name')->paginate(20);
        $headBarCount = User::query()->where('role', User::ROLE_HEAD_BAR)->count();

        return view('pengguna.index', compact('users', 'headBarCount'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'string', Rule::in([User::ROLE_BARTENDER, User::ROLE_HEAD_BAR])],
        ], [
            'role.in' => 'Akun baru hanya dapat memiliki role Bartender atau Head Bar.',
        ]);

        DB::transaction(function () use ($data): void {
            $this->lockRoleAssignments();
            $this->ensureHeadBarAvailable($data['role']);
            User::create($data);
        }, attempts: 3);

        return redirect()->route('pengguna.index')->with('success', 'Akun pengguna berhasil dibuat.');
    }

    public function update(Request $request, User $pengguna): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($pengguna->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'string', Rule::in(array_keys(User::ROLES))],
        ]);

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $selfRoleChanged = DB::transaction(function () use ($data, $pengguna, $request): bool {
            $this->lockRoleAssignments();
            $user = User::query()->lockForUpdate()->findOrFail($pengguna->id);

            if ($user->is($request->user()) && $data['role'] !== $user->role) {
                return true;
            }
            if ($data['role'] === User::ROLE_MANAJER && $user->role !== User::ROLE_MANAJER) {
                throw ValidationException::withMessages(['role' => 'Akun tidak dapat diubah menjadi Manajer Operasional.']);
            }
            if ($user->role !== User::ROLE_HEAD_BAR) {
                $this->ensureHeadBarAvailable($data['role']);
            }

            $user->update($data);

            return false;
        }, attempts: 3);

        if ($selfRoleChanged) {
            return back()->with('error', 'Anda tidak dapat mengubah role akun Anda sendiri.');
        }

        return redirect()->route('pengguna.index')->with('success', 'Akun pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $pengguna): RedirectResponse
    {
        if ($pengguna->is($request->user())) {
            return back()->with('error', 'Akun yang sedang digunakan tidak dapat dihapus.');
        }

        $deleted = DB::transaction(function () use ($pengguna): bool {
            $user = User::query()->lockForUpdate()->findOrFail($pengguna->id);

            if ($user->transaksiStoks()->exists() || InventoryIdempotencyKey::query()->where('user_id', $user->id)->exists()) {
                return false;
            }

            $user->delete();

            return true;
        });

        if (! $deleted) {
            return back()->with('error', 'Akun tidak dapat dihapus karena sudah memiliki riwayat transaksi.');
        }

        return redirect()->route('pengguna.index')->with('success', 'Akun pengguna berhasil dihapus.');
    }

    private function lockRoleAssignments(): void
    {
        // A write serializes role assignments on SQLite as well as row-locking databases.
        if (DB::table('user_role_locks')->where('id', 1)->increment('version') !== 1) {
            throw new \RuntimeException('Kunci pengaturan role pengguna tidak ditemukan.');
        }
    }

    private function ensureHeadBarAvailable(string $role): void
    {
        if ($role === User::ROLE_HEAD_BAR && User::query()->where('role', User::ROLE_HEAD_BAR)->lockForUpdate()->get(['id'])->count() >= 2) {
            throw ValidationException::withMessages(['role' => 'Jumlah Head Bar maksimal dua akun.']);
        }
    }
}
