<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\Game;
use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class CabinetController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $data = [
            'user'  => $user,
            'roles' => $user->getRoleNames(),
        ];

        // Розділ адміністратора: статистика системи
        if ($user->hasRole('admin')) {
            $data['stats'] = [
                'games' => Game::count(),
                'posts' => Blog::count(),
                'users' => User::count(),
            ];
            $data['roleStats'] = Role::query()->withCount('users')->orderBy('name')->get();
        }

        // Розділ менеджера: власні ігри
        if ($user->can('createGame')) {
            $data['games'] = $user->games()->withCount('platforms')->latest()->limit(10)->get();
            $data['gamesTotal'] = $user->games()->count();
        }

        // Розділ автора: власні записи блогу
        if ($user->can('createPost')) {
            $data['posts'] = Blog::query()
                ->where('user_id', $user->id)
                ->orderByDesc('dt_created')
                ->limit(10)
                ->get();
        }

        return view('cabinet', $data);
    }
}
