## Ролі та доступ (RBAC)
Пакет `spatie/laravel-permission`. Ролі: `admin`, `manager`, `author`, `player`.
Дозволи: `createPost`, `updatePost`, `updateOwnPost`, `createGame`, `updateGame`, `updateOwnGame`, `deleteGame`.
- Політики: `app/Policies` (`GamePolicy`, `BlogPolicy`, `UserPolicy`) — перевіряють належність запису користувачу (`user_id`).
- Глобальне правило адміністратора: `Gate::before` в `AppServiceProvider`; правило `viewStats` для статистики.
- Маршрути: `auth`, `role:admin`, `permission:...`, `can:viewStats`.
- Тестові облікові записи (локально): `admin|author|other|manager|player.lab9@example.test`, пароль `Lab9-Temporary!`.
- Ролі й дозволи відтворюються командою `php artisan db:seed --class=RbacSeeder`.
