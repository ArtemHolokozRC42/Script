<?php

namespace App\Policies;

use App\Models\Game;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class GamePolicy
{
    public function create(User $user): bool
    {
        return $user->can('createGame');
    }

    public function update(User $user, Game $game): Response
    {
        // Адміністратор (updateGame) редагує будь-яку гру
        if ($user->can('updateGame')) {
            return Response::allow();
        }

        // Менеджер (updateOwnGame) редагує лише ігри, створені ним
        return $user->can('updateOwnGame') && $game->user_id === $user->id
            ? Response::allow()
            : Response::deny('Редагувати можна лише власні ігри.');
    }

    public function delete(User $user, Game $game): bool
    {
        return $user->can('deleteGame');
    }
}
