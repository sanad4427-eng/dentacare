<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * User management — admin only (protected by 'role:admin' in routes/web.php).
 * The admin can add staff, edit them, and enable/disable their accounts.
 *
 * We DISABLE accounts instead of deleting them, because old appointments,
 * payments and records still point to that user.
 */
class UserController extends Controller
{
    /** GET /admin/users — list all staff, with an optional search and role filter. */
    public function index(Request $request): View
    {
        $users = User::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where(function ($q) use ($request) {
                    $q->where('name', 'like', '%'.$request->search.'%')
                      ->orWhere('username', 'like', '%'.$request->search.'%');
                });
            })
            ->when($request->filled('role'), fn ($query) => $query->where('role', $request->role))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    /** GET /admin/users/create */
    public function create(): View
    {
        return view('admin.users.create', ['user' => new User(['is_active' => true])]);
    }

    /** POST /admin/users */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules());

        User::create($data); // the password is hashed by the 'hashed' cast in the model

        return redirect()->route('admin.users.index')->with('success', 'User added.');
    }

    /** GET /admin/users/{user}/edit */
    public function edit(User $user): View
    {
        return view('admin.users.edit', compact('user'));
    }

    /** PUT /admin/users/{user} */
    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate($this->rules($user));

        // Empty password field = keep the old password.
        if (empty($data['password'])) {
            unset($data['password']);
        }

        // The admin must not remove their own admin role or disable themselves,
        // otherwise nobody could manage the system.
        if ($user->is($request->user())) {
            $data['role'] = User::ROLE_ADMIN;
            $data['is_active'] = true;
        }

        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', 'User updated.');
    }

    /** PATCH /admin/users/{user}/toggle — enable or disable an account. */
    public function toggle(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot disable your own account.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', $user->is_active ? 'Account enabled.' : 'Account disabled.');
    }

    /** Validation rules shared by store() and update(). */
    private function rules(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users')->ignore($user)],
            // Required when adding, optional when editing.
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::in(User::ROLES)],
            // Specialty only makes sense for dentists.
            'specialty' => ['nullable', 'required_if:role,dentist', 'string', 'max:100'],
            'is_active' => ['boolean'],
        ];
    }
}
