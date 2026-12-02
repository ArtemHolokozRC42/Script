<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        // Скидання кешу дозволів
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Дозволи
        $permissions = [
            'createPost', 'updatePost', 'updateOwnPost',
            'createGame', 'updateGame', 'updateOwnGame', 'deleteGame',
        ];

        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }

        // Ролі: набір дозволів кожної ролі перелічено повністю
        // (пакет не підтримує успадкування ролей)
        Role::findOrCreate('player', 'web')->syncPermissions([]);
        Role::findOrCreate('author', 'web')->syncPermissions(['createPost', 'updateOwnPost']);
        Role::findOrCreate('manager', 'web')->syncPermissions(['createGame', 'updateOwnGame']);
        Role::findOrCreate('admin', 'web')->syncPermissions($permissions);
    }
}
