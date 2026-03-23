<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\UserResource;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): AnonymousResourceCollection
    {
        $users = User::withTrashed()
            ->when($request->search, fn($q, $s) => 
            $q->where('name', 'like', "%{$s}%")
                ->orWhere('email', 'like', "{$s}")
        )
        ->when($request->role, fn ($q, $s) => 
            $q->where('role', $r)
        )
        ->when($request->status, fn ($q, $s) =>
            $s === 'deleted' ? $q->onlyTrashed() : $q->whereNull('deleted_at')
        )
        ->orderBy('name')
        ->paginate(25);

        return UserResource::collection($users);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(storeUserRequest $request): UserResource
    {
        $user = User::create([
            'name'      => $request->name,
            'email'     => $request->email,
            'password'  => Hash::make($request->password),
            'role'      => $request->role,
        ]);

        return new UserResource($user);
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user): UserResource
    {
        return new UserResource($user);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $user->update(array_filter([
            'name'  => $request->name,
            'email' => $request->email,
            'role'  => $request->role,
        

        'password' => $request->filled('password')
            ? Hash::make($request->password)
            : null,
        ], fn($v) => $v !== null));

        return new UserResource($user->fresh());

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user): Response
    {
        abort_if(
            $user->id === auth()->id,
            422,
            'You cannot delete your own account'
        );

        $user->delete();

        return response()->noContent();
    }

    public function restore(User $user): UserResource
    {
        $user->restore();

        return new UserResource($user->fresh());
    }
}