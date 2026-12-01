<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->get('q', ''));

        $users = User::query()
            ->withCount('favorites')
            ->with('profile:id,user_id,completed_at')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->get('filter') === 'admin', fn ($q) => $q->where('is_admin', true))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $stats = [
            'total' => User::count(),
            'admins' => User::where('is_admin', true)->count(),
            'with_profile' => User::has('profile')->count(),
        ];

        return view('admin.users.index', compact('users', 'stats', 'search'));
    }

    public function show(User $user)
    {
        $user->load([
            'profile',
            'favorites' => fn ($q) => $q->with('operator:id,name')->latest('favorites.created_at'),
        ]);

        return view('admin.users.show', compact('user'));
    }

    public function toggleAdmin(Request $request, User $user)
    {
        // Kullanıcının kendi yetkisini kaldırmasını engelle.
        if ($user->is($request->user())) {
            return back()->with('status', 'Kendi yönetici yetkinizi değiştiremezsiniz.');
        }

        $user->update(['is_admin' => ! $user->is_admin]);

        return back()->with('status', 'Kullanıcı yetkisi güncellendi.');
    }
}
