<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $role = trim((string) $request->query('role', ''));
        $term = trim((string) $request->query('q', ''));

        $users = User::query()
            ->withCount('canvasses')
            ->when(
                $role !== '' && array_key_exists($role, UserRole::options()),
                fn (Builder $query) => $query->where('role', $role),
            )
            ->when($term !== '', function (Builder $query) use ($term) {
                $like = '%'.$term.'%';

                $query->where(function (Builder $query) use ($like) {
                    $query->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            })
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'role', 'term'));
    }

    public function create(): View
    {
        return view('admin.users.form', [
            'user' => new User([
                'role' => UserRole::Member,
                'is_active' => true,
            ]),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['role'] = UserRole::Member->value;
        $data['created_by'] = $request->user()->id;
        $data['is_active'] = $request->boolean('is_active');

        $user = User::create($data);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Account for {$user->name} created.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['user' => $user]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        if ($user->is($request->user())) {
            if ($data['role'] !== UserRole::Head->value) {
                return back()
                    ->with('error', 'You cannot remove your own head access.')
                    ->withInput();
            }

            if (! $data['is_active']) {
                return back()
                    ->with('error', 'You cannot deactivate your own account.')
                    ->withInput();
            }
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Account for {$user->name} updated.");
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with(
            'status',
            $user->is_active
                ? "{$user->name} can sign in again."
                : "{$user->name} has been deactivated.",
        );
    }
}
