<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('roles')
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = '%'.$request->input('search').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->when($request->filled('role'), fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('name', $request->input('role'))))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $roles = Role::with('permissions')->withCount('users')->orderBy('name')->get();

        return view('users.index', compact('users', 'roles'));
    }

    public function create()
    {
        return view('users.create', [
            'user'  => new User(['is_active' => true]),
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    public function store(UserRequest $request)
    {
        DB::transaction(function () use ($request): void {
            $user = new User();
            $user->name      = $request->input('name');
            $user->email     = $request->input('email');
            $user->password  = Hash::make($request->input('password'));
            $user->is_active = $request->boolean('is_active');
            $user->save();

            $user->syncRoles([$request->input('role')]);
        });

        return redirect()->route('users.index')->with('success', 'User created.');
    }

    public function edit(User $user)
    {
        return view('users.edit', [
            'user'  => $user->load('roles'),
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    public function update(UserRequest $request, User $user)
    {
        DB::transaction(function () use ($request, $user): void {
            $isSelf   = $user->id === auth()->id();
            $newRole  = $request->input('role');
            $isActive = $request->boolean('is_active');

            if ($isSelf && ! $isActive) {
                throw ValidationException::withMessages(['is_active' => 'You cannot deactivate your own account.']);
            }
            if ($isSelf && ! $user->hasRole($newRole)) {
                throw ValidationException::withMessages(['role' => 'You cannot change your own role.']);
            }

            // শেষ active super-admin-কে নামানো/বন্ধ করা যাবে না
            if ($user->hasRole('super-admin') && ($newRole !== 'super-admin' || ! $isActive)) {
                $others = User::role('super-admin')->where('is_active', true)->where('id', '!=', $user->id)->lockForUpdate()->count();
                if ($others === 0) {
                    throw ValidationException::withMessages(['role' => 'At least one active super-admin must remain.']);
                }
            }

            $user->name      = $request->input('name');
            $user->email     = $request->input('email');
            $user->is_active = $isActive;
            if ($request->filled('password')) {
                $user->password = Hash::make($request->input('password'));
            }
            $user->save();

            $user->syncRoles([$newRole]);
        });

        return redirect()->route('users.index')->with('success', 'User updated.');
    }
}
