@extends('layouts.app')

@section('title', 'Користувачі')

@section('content')
    <h1>Користувачі системи</h1>

    @if (session('status'))
        <p class="status">{{ session('status') }}</p>
    @endif

    <table>
        <thead>
        <tr><th>№</th><th>Ім'я</th><th>Email</th><th>Ролі</th><th>Зареєстровано</th><th>Дії</th></tr>
        </thead>
        <tbody>
        @forelse ($users as $i => $user)
            <tr>
                <td>{{ $users->firstItem() + $i }}</td>
                <td>{{ $user->name }}</td>
                <td>{{ $user->email }}</td>
                <td>{{ $user->getRoleNames()->implode(', ') ?: '—' }}</td>
                <td>{{ $user->created_at->format('d.m.Y') }}</td>
                <td>
                    @can('update', $user)
                        <a href="{{ route('users.edit', $user) }}">Редагувати</a>
                    @endcan

                    @can('delete', $user)
                        <form method="POST" action="{{ route('users.destroy', $user) }}"
                              style="display:inline" onsubmit="return confirm('Видалити користувача?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit">Видалити</button>
                        </form>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="6">Користувачів немає.</td></tr>
        @endforelse
        </tbody>
    </table>

    {{ $users->links() }}
@endsection
