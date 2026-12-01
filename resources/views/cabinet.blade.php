@extends('layouts.app')

@section('title', 'Особистий кабінет')

@section('content')
    <h1>Особистий кабінет</h1>

    <p><strong>Ім'я:</strong> {{ $user->name }}</p>
    <p><strong>Електронна пошта:</strong> {{ $user->email }}</p>
    <p><strong>Ролі:</strong> {{ $roles->implode(', ') ?: '—' }}</p>
    <p><a href="{{ route('profile.edit') }}">Редагувати профіль</a></p>

    @role('admin')
    <h2>Стан системи</h2>
    <p>Ігор: {{ $stats['games'] }} · Записів блогу: {{ $stats['posts'] }} · Користувачів: {{ $stats['users'] }}</p>

    <table>
        <thead><tr><th>Роль</th><th>Користувачів</th></tr></thead>
        <tbody>
        @foreach ($roleStats as $role)
            <tr><td>{{ $role->name }}</td><td>{{ $role->users_count }}</td></tr>
        @endforeach
        </tbody>
    </table>
    <p><a href="{{ route('users.index') }}">Керування користувачами</a></p>
    @endrole

    @isset($games)
        <h2>Мої ігри ({{ $gamesTotal }})</h2>
        <p><a href="{{ route('games.create') }}">Додати гру</a></p>
        <table>
            <thead><tr><th>#</th><th>Назва</th><th>Платформ</th><th>Створено</th><th>Дії</th></tr></thead>
            <tbody>
            @forelse ($games as $i => $game)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td><a href="{{ route('games.show', $game) }}">{{ $game->title }}</a></td>
                    <td>{{ $game->platforms_count }}</td>
                    <td>{{ $game->created_at->format('d.m.Y H:i') }}</td>
                    <td>
                        @can('update', $game)
                            <a href="{{ route('games.edit', $game) }}">Редагувати</a>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Ви ще не додали жодної гри.</td></tr>
            @endforelse
            </tbody>
        </table>
    @endisset

    @isset($posts)
        <h2>Мої записи блогу</h2>
        @forelse ($posts as $post)
            <p><a href="{{ route('blog.show', $post) }}">{{ $post->title }}</a></p>
        @empty
            <p>Ви ще не створили жодного запису.</p>
        @endforelse
    @endisset

    @if (!isset($games) && !isset($posts) && !isset($stats))
        <p>Ваша роль дозволяє переглядати каталог ігор, блог і платформи. Для створення матеріалів потрібна роль менеджера або автора.</p>
    @endif
@endsection
