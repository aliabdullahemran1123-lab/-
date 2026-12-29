<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class StaffUserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $users = User::query()
            ->where('role', 'registrar')
            ->when($search !== '', fn ($query) => $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }))
            ->withCount('submittedCertificateRequests')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('staff-users.index', compact('users', 'search'));
    }

    public function create(): View
    {
        return view('staff-users.create', [
            'permissions' => User::STAFF_PERMISSION_LABELS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', Rule::in(array_keys(User::STAFF_PERMISSION_LABELS))],
        ], [
            'permissions.required' => 'اختر صلاحية واحدة على الأقل للموظف.',
            'permissions.min' => 'اختر صلاحية واحدة على الأقل للموظف.',
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'registrar',
            'staff_permissions' => array_values(array_unique($data['permissions'])),
            'is_active' => true,
        ]);

        return redirect()->route('staff-users.index')
            ->with('status', 'تم إنشاء حساب الموظف بالصلاحيات المحددة.');
    }

    public function edit(User $staffUser): View
    {
        $this->ensureManagedStaffAccount($staffUser);

        return view('staff-users.edit', [
            'staffUser' => $staffUser,
            'permissions' => User::STAFF_PERMISSION_LABELS,
            'selectedPermissions' => $staffUser->staffPermissionLabels(),
        ]);
    }

    public function update(Request $request, User $staffUser): RedirectResponse
    {
        $this->ensureManagedStaffAccount($staffUser);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staffUser->id)],
            'password' => ['nullable', 'confirmed', Password::min(12)],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', Rule::in(array_keys(User::STAFF_PERMISSION_LABELS))],
            'is_active' => ['required', 'boolean'],
        ], [
            'permissions.required' => 'يجب إبقاء صلاحية واحدة على الأقل للموظف.',
            'permissions.min' => 'يجب إبقاء صلاحية واحدة على الأقل للموظف.',
        ]);

        $staffUser->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'staff_permissions' => array_values(array_unique($data['permissions'])),
            'is_active' => $data['is_active'],
        ]);
        if (filled($data['password'] ?? null)) {
            $staffUser->password = $data['password'];
        }
        $staffUser->save();

        return redirect()->route('staff-users.index')
            ->with('status', 'تم حفظ تعديلات حساب الموظف وصلاحياته.');
    }

    private function ensureManagedStaffAccount(User $user): void
    {
        abort_unless($user->role === 'registrar', 404);
    }
}
