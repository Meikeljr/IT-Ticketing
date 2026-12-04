<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreManagedUserRequest;
use App\Http\Requests\UpdateManagedUserRequest;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Display managed user accounts for the IT admin.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
        ]);

        $users = User::query()
            ->where('role', UserRole::User)
            ->with('department:id,name')
            ->withCount('tickets')
            ->when(
                $filters['search'] ?? null,
                fn ($query, string $search) => $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                }),
            )
            ->when(
                $filters['status'] ?? null,
                fn ($query, string $status) => $query->where('is_active', $status === 'active'),
            )
            ->when(
                $filters['department_id'] ?? null,
                fn ($query, int|string $departmentId) => $query->where('department_id', $departmentId),
            )
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/users/index', [
            'users' => $users->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'department_id' => $user->department_id,
                'department' => $user->department?->name,
                'is_active' => $user->is_active,
                'tickets_count' => $user->tickets_count,
                'created_at' => $user->created_at?->toIso8601String(),
            ]),
            'filters' => [
                'search' => $filters['search'] ?? null,
                'status' => $filters['status'] ?? null,
                'department_id' => isset($filters['department_id']) ? (string) $filters['department_id'] : null,
            ],
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Create a new User account.
     */
    public function store(StoreManagedUserRequest $request): RedirectResponse
    {
        User::query()->create([
            'name' => $request->string('name')->trim()->value(),
            'email' => $request->string('email')->trim()->lower()->value(),
            'password' => $request->string('password')->value(),
            'role' => UserRole::User,
            'department_id' => $request->filled('department_id') ? $request->integer('department_id') : null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Akun user berhasil dibuat.')]);

        return to_route('admin.users.index');
    }

    /**
     * Update an existing User account.
     */
    public function update(UpdateManagedUserRequest $request, User $user): RedirectResponse
    {
        $attributes = [
            'name' => $request->string('name')->trim()->value(),
            'email' => $request->string('email')->trim()->lower()->value(),
            'department_id' => $request->filled('department_id') ? $request->integer('department_id') : null,
            'is_active' => $request->boolean('is_active'),
        ];

        if ($request->filled('password')) {
            $attributes['password'] = $request->string('password')->value();
        }

        $user->update($attributes);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Akun user diperbarui.')]);

        return to_route('admin.users.index');
    }

    /**
     * Toggle active status of a User account.
     */
    public function toggleActive(User $user): RedirectResponse
    {
        abort_if($user->isAdmin(), 403);

        $nextActive = ! $user->is_active;
        $user->update(['is_active' => $nextActive]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $nextActive ? __('Akun user diaktifkan.') : __('Akun user dinonaktifkan.'),
        ]);

        return to_route('admin.users.index');
    }
}
