<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\City;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['role', 'search', 'status', 'department_id']);

        $users = User::query()
            ->with(['department', 'city'])
            ->withCount(['reports', 'assignedReports'])
            ->when(! empty($filters['role']), fn ($q) => $q->where('role', $filters['role']))
            ->when(! empty($filters['department_id']), fn ($q) => $q->where('department_id', (int) $filters['department_id']))
            ->when(isset($filters['status']) && $filters['status'] !== '', fn ($q) => $q->where('is_active', $filters['status'] === '1'))
            ->when(! empty($filters['search']), function ($q) use ($filters) {
                $term = '%'.trim((string) $filters['search']).'%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', $term)->orWhere('email', 'like', $term);
                });
            })
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $departments = Department::query()->active()->orderBy('name')->get();
        $cities = City::query()->active()->orderBy('name')->get();
        $roles = UserRole::cases();
        $roleStats = User::query()->selectRaw('role, COUNT(*) as total, SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active')
            ->groupBy('role')->get()->keyBy(fn ($row) => $row->role->value);

        return view('admin.users.index', compact('users', 'departments', 'cities', 'roles', 'filters', 'roleStats'));
    }

    public function create(): View
    {
        $departments = Department::query()->active()->orderBy('name')->get();
        $cities = City::query()->active()->orderBy('name')->get();
        $roles = UserRole::cases();

        return view('admin.users.form', [
            'user' => new User(['is_active' => true, 'role' => UserRole::AGENT]),
            'departments' => $departments,
            'cities' => $cities,
            'roles' => $roles,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'address' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => mb_strtolower($validated['email']),
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'department_id' => $validated['role'] === UserRole::AGENT->value ? ($validated['department_id'] ?? null) : null,
            'city_id' => $validated['city_id'] ?? null,
            'address' => $validated['address'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'password' => Hash::make($validated['password']),
            'locale' => 'fr',
            'email_verified_at' => now(),
        ]);

        AuditLog::record('admin.user_created', $user, ['role' => $user->role->value], $request->user(), $request);

        return redirect()->route('admin.users.index')->with('success', __('Compte utilisateur créé avec succès.'));
    }

    public function edit(User $user): View
    {
        $departments = Department::query()->active()->orderBy('name')->get();
        $cities = City::query()->active()->orderBy('name')->get();
        $roles = UserRole::cases();

        return view('admin.users.form', compact('user', 'departments', 'cities', 'roles'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'address' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        if ($user->id === $request->user()->id && ! $request->boolean('is_active', true)) {
            return back()->withErrors(['is_active' => __('Vous ne pouvez pas désactiver votre propre compte administrateur.')]);
        }

        $payload = [
            'name' => $validated['name'],
            'email' => mb_strtolower($validated['email']),
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'department_id' => $validated['role'] === UserRole::AGENT->value ? ($validated['department_id'] ?? null) : null,
            'city_id' => $validated['city_id'] ?? null,
            'address' => $validated['address'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        AuditLog::record('admin.user_updated', $user, ['role' => $user->role->value], $request->user(), $request);

        return redirect()->route('admin.users.index')->with('success', __('Compte utilisateur mis à jour.'));
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => __('Vous ne pouvez pas modifier votre propre statut d’activation.')]);
        }

        $user->update(['is_active' => ! $user->is_active]);

        AuditLog::record('admin.user_toggled', $user, ['is_active' => $user->is_active], $request->user(), $request);

        return back()->with('success', $user->is_active ? 'Compte activé.' : 'Compte désactivé.');
    }
}
