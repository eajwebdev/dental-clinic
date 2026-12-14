<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Users', ['users' => User::orderBy('name')->get(['id', 'name', 'email', 'role'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        User::create($request->validate([...$this->rules(), 'password' => ['required', Password::min(10)]]));

        return back()->with('success', 'User added.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([...$this->rules($user), 'password' => ['nullable', Password::min(10)]]);

        if ($user->isAdmin() && $data['role'] !== UserRole::Admin->value && $this->isLastAdmin($user)) {
            throw ValidationException::withMessages(['role' => 'The clinic needs at least one admin.']);
        }

        $user->update(array_filter($data));

        return back()->with('success', 'User saved.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user()) || $this->isLastAdmin($user)) {
            throw ValidationException::withMessages(['user' => 'You cannot remove yourself or the last admin.']);
        }

        $user->delete();

        return back()->with('success', 'User removed.');
    }

    private function isLastAdmin(User $user): bool
    {
        return $user->isAdmin() && User::where('role', UserRole::Admin)->whereKeyNot($user->id)->doesntExist();
    }

    /** @return array<string, list<mixed>> */
    private function rules(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:150', Rule::unique('users', 'email')->ignore($user)],
            'role' => ['required', Rule::enum(UserRole::class)],
        ];
    }
}
