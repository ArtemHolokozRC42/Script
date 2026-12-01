@extends('layouts.app')

@section('title', 'Редагування користувача')

@section('content')
    <h1>Редагування користувача</h1>

    <form method="POST" action="{{ route('users.update', $user) }}" novalidate>
        @csrf
        @method('PUT')

        <div class="field">
            <label for="name">Ім'я</label>
            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}">
        </div>

        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}">
        </div>

        <h3>Ролі користувача</h3>
        @foreach ($roles as $role)
            <label class="check">
                <input type="checkbox" name="roles[]" value="{{ $role }}"
                    @checked(in_array($role, old('roles', $selected), true))>
                {{ $role }}
            </label>
        @endforeach

        @if ($errors->any())
            <div class="error">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <button type="submit">Зберегти</button>
        <a href="{{ route('users.index') }}">Скасувати</a>
    </form>
@endsection
