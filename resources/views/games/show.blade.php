@extends('layouts.app')

@section('title', $game->localizedTitle())

@section('content')
    <h1>{{ $game->localizedTitle() }}</h1>

    @if (!$game->translation())
        <p class="note">Переклад цією мовою відсутній, показано основну мову.</p>
    @endif

    <p><strong>Жанр:</strong> {{ $game->genre }}</p>
    <p><strong>Розробник:</strong> {{ $game->developer }}</p>
    <p><strong>Ціна:</strong> ${{ number_format($game->price, 2, ',', ' ') }}</p>
    <p><strong>Рік випуску:</strong> {{ $game->release_year }}</p>
    <p>
        <strong>Платформи:</strong>
        @forelse ($game->platforms as $platform)
            <span class="tag">{{ $platform->name }}</span>
        @empty
            —
        @endforelse
    </p>
    <p><strong>Опис:</strong> {{ $game->localizedDescription() ?? '—' }}</p>

    <p>
        @can('update', $game)
            <a href="{{ route('games.edit', $game) }}">Редагувати</a> |
            <a href="{{ route('games.translations.edit', $game) }}">Переклади</a> |
        @endcan
        <a href="{{ route('games.index') }}">Повернутися до списку</a>
    </p>

    @can('delete', $game)
        <form method="POST" action="{{ route('games.destroy', $game) }}"
              onsubmit="return confirm('Видалити гру?')">
            @csrf
            @method('DELETE')
            <button type="submit">Видалити</button>
        </form>
    @endcan
@endsection
