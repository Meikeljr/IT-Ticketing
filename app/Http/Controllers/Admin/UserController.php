<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreManagedUserRequest;
use App\Http\Requests\UpdateManagedUserRequest;
use App\Models\Department;
use App\Models\User;
use App\Services\UserInvitationSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(private UserInvitationSender $invitationSender) {}

    /**
     * Display managed user accounts for the IT admin.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['pending', 'active', 'inactive'])],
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
                fn ($query, string $status) => match ($status) {
                    'pending' => $query->where('is_active', true)->whereNull('password_set_at'),
                    'active' => $query->where('is_active', true)->whereNotNull('password_set_at'),
                    'inactive' => $query->where('is_active', false),
                    default => $query,
                },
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
                'account_status' => $user->accountStatus()->value,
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
     * Create a new User account and email the activation link.
     */
    public function store(StoreManagedUserRequest $request): RedirectResponse
    {
        $user = User::query()->create([
            'name' => $request->string('name')->trim()->value(),
            'email' => $request->string('email')->trim()->lower()->value(),
            'password' => Str::password(32),
            'role' => UserRole::User,
            'department_id' => $request->integer('department_id'),
            'is_active' => true,
            'password_set_at' => null,
        ]);

        if ($this->invitationSender->send($user)) {
            Inertia::flash('toast', [
                'type' => 'success',
                'message' => __('Akun user dibuat dan email undangan sudah dikirim.'),
            ]);
        } else {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Akun user dibuat, tetapi email undangan gagal dikirim. Gunakan Kirim ulang tautan.'),
            ]);
        }

        return to_route('admin.users.index');
    }

    /**
     * Update an existing User account.
     */
    public function update(UpdateManagedUserRequest $request, User $user): RedirectResponse
    {
        $user->update([
            'name' => $request->string('name')->trim()->value(),
            'email' => $request->string('email')->trim()->lower()->value(),
            'department_id' => $request->integer('department_id'),
            'is_active' => $request->boolean('is_active'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Akun user diperbarui.')]);

        return to_route('admin.users.index');
    }

    /**
     * Resend the activation link for an account that is not activated yet.
     */
    public function resendInvitation(User $user): RedirectResponse
    {
        abort_if($user->isAdmin(), 403);

        if ($user->hasActivatedAccount()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Akun sudah aktif. Gunakan Kirim tautan reset password.'),
            ]);

            return to_route('admin.users.index');
        }

        if ($this->invitationSender->send($user)) {
            Inertia::flash('toast', [
                'type' => 'success',
                'message' => __('Tautan undangan sudah dikirim ulang.'),
            ]);
        } else {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Tautan undangan gagal dikirim. Periksa konfigurasi SMTP.'),
            ]);
        }

        return to_route('admin.users.index');
    }

    /**
     * Send a password reset link to an activated account.
     */
    public function sendPasswordReset(User $user): RedirectResponse
    {
        abort_if($user->isAdmin(), 403);

        if (! $user->hasActivatedAccount()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Akun belum diaktivasi. Gunakan Kirim ulang tautan undangan.'),
            ]);

            return to_route('admin.users.index');
        }

        if ($this->invitationSender->sendPasswordResetLink($user)) {
            Inertia::flash('toast', [
                'type' => 'success',
                'message' => __('Tautan reset password sudah dikirim.'),
            ]);
        } else {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Tautan reset password gagal dikirim. Periksa konfigurasi SMTP.'),
            ]);
        }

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
