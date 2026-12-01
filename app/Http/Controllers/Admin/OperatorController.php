<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PermissionEffect;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\SetOperatorPermissionRequest;
use App\Http\Requests\StoreOperatorRequest;
use App\Http\Requests\UpdateOperatorRequest;
use App\Models\Permission;
use App\Models\PermissionPreset;
use App\Models\User;
use App\Services\OperatorAccountService;
use App\Services\PermissionManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OperatorController extends Controller
{
    public function index(): View
    {
        return view('admin.operators.index', [
            'operators' => User::query()
                ->select(['id', 'name', 'email', 'username', 'created_at'])
                ->where('role', UserRole::Admin->value)
                ->with('permissionPresets:id,name,slug')
                ->orderBy('name')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.operators.form', [
            'operator' => null,
            'presets' => PermissionPreset::query()->orderBy('name')->get(),
            'permissions' => collect(),
        ]);
    }

    public function store(
        StoreOperatorRequest $request,
        OperatorAccountService $operators,
        PermissionManagementService $permissions,
    ): RedirectResponse {
        $attributes = $request->safe()->only(['name', 'email', 'username', 'password']);
        $preset = PermissionPreset::query()->findOrFail($request->validated('permission_preset_id'));
        $operator = $operators->create($request->user(), $attributes, $preset, $permissions);

        return redirect()
            ->route('admin.operators.edit', $operator)
            ->with('status', 'Akun operator berhasil dibuat dengan preset izin yang dipilih.');
    }

    public function edit(User $operator): View
    {
        $this->ensureOperator($operator);
        $operator->load(['permissionPresets', 'permissionOverrides']);

        return view('admin.operators.form', [
            'operator' => $operator,
            'presets' => PermissionPreset::query()->orderBy('name')->get(),
            'permissions' => Permission::query()
                ->where('superadmin_only', false)
                ->where('key', '!=', 'votes.view_details')
                ->orderBy('key')
                ->get(),
        ]);
    }

    public function update(
        UpdateOperatorRequest $request,
        User $operator,
        OperatorAccountService $operators,
    ): RedirectResponse {
        $this->ensureOperator($operator);
        $operators->update(
            $request->user(),
            $operator,
            $request->safe()->only(['name', 'email', 'username', 'password']),
        );

        return redirect()
            ->route('admin.operators.edit', $operator)
            ->with('status', 'Informasi akun operator berhasil diperbarui.');
    }

    public function destroy(User $operator, OperatorAccountService $operators): RedirectResponse
    {
        $this->ensureOperator($operator);
        $operators->delete(request()->user(), $operator);

        return redirect()
            ->route('admin.operators.index')
            ->with('status', 'Akun operator dihapus. Riwayat aktivitasnya tetap disimpan.');
    }

    public function assignPreset(
        User $operator,
        PermissionPreset $preset,
        PermissionManagementService $permissions,
    ): RedirectResponse {
        $this->ensureOperator($operator);
        $permissions->assignPreset(request()->user(), $operator, $preset);

        return back()->with('status', 'Preset izin berhasil ditambahkan.');
    }

    public function removePreset(
        User $operator,
        PermissionPreset $preset,
        PermissionManagementService $permissions,
    ): RedirectResponse {
        $this->ensureOperator($operator);
        $permissions->removePreset(request()->user(), $operator, $preset);

        return back()->with('status', 'Preset izin berhasil dicabut.');
    }

    public function setPermission(
        SetOperatorPermissionRequest $request,
        User $operator,
        Permission $permission,
        PermissionManagementService $permissions,
    ): RedirectResponse {
        $this->ensureOperator($operator);
        $permissions->setOverride(
            $request->user(),
            $operator,
            $permission,
            PermissionEffect::from($request->validated('effect')),
        );

        return back()->with('status', 'Izin individual berhasil diperbarui.');
    }

    public function removePermissionOverride(
        User $operator,
        Permission $permission,
        PermissionManagementService $permissions,
    ): RedirectResponse {
        $this->ensureOperator($operator);
        $permissions->removeOverride(request()->user(), $operator, $permission);

        return back()->with('status', 'Override izin individual berhasil dihapus.');
    }

    private function ensureOperator(User $operator): void
    {
        abort_unless($operator->hasRole(UserRole::Admin), 404);
    }
}
