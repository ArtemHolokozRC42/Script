<?php

namespace App\Policies;

use App\Models\Blog;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BlogPolicy
{
    public function create(User $user): bool
    {
        return $user->can('createPost');
    }

    public function update(User $user, Blog $blog): Response
    {
        // Хто має updatePost, редагує будь-який запис
        if ($user->can('updatePost')) {
            return Response::allow();
        }

        // Автор редагує лише власний запис
        return $user->can('updateOwnPost') && $blog->user_id === $user->id
            ? Response::allow()
            : Response::deny('Редагувати можна лише власні записи.');
    }

    public function delete(User $user, Blog $blog): bool
    {
        return $user->hasRole('admin');
    }
}
