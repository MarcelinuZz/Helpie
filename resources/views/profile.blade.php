@extends('layout.master')
@section('title', 'Profile')
@section('content')
    <section class="page-block">
        <div class="page-heading"><h1>Your profile</h1><p>Choose what people see when you chat with them.</p></div>
        <div class="profile-shell">
            <aside class="profile-summary">
                <div class="profile-banner" aria-hidden="true"><i class="bi bi-heart-fill"></i><i class="bi bi-stars"></i></div>
                @include('layout.avatar', ['avatarName' => $user->name, 'avatarUrl' => $user->avatar_url, 'avatarClass' => 'profile-avatar'])
                <h2>{{ $user->name }}</h2>
                <p>{{ $user->isAdmin() ? 'Helpie team' : 'Helpie member' }} · Joined {{ $user->created_at->format('M Y') }}</p>
                @if ($user->bio)<p class="pre-line">{{ $user->bio }}</p>@endif
                <form method="post" action="{{ route('logout') }}">@csrf
                    <button type="submit" class="button outline"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Sign out</button>
                </form>
            </aside>
            <section class="panel padded">
                <h2>Edit profile</h2>
                @include('layout.errors')
                <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="field-list" data-profile-form>
                    @csrf @method('PATCH')
                    <label class="field">Profile picture <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" data-picture><small>JPG, PNG, or WebP. Up to 4 MB.</small></label>
                    <img class="upload-preview" data-picture-preview alt="Selected profile picture" width="84" height="84" hidden>
                    <label class="field">Display name<input type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="80" required></label>
                    <label class="field">Email address<input type="email" value="{{ $user->email }}" readonly><small>Your verified sign-in email.</small></label>
                    <label class="field">About you<textarea name="bio" rows="4" maxlength="300" placeholder="Tell people a little about yourself">{{ old('bio', $user->bio) }}</textarea></label>
                    <div><button class="button primary" type="submit"><i class="bi bi-check2" aria-hidden="true"></i> Save profile</button></div>
                </form>
            </section>
        </div>
    </section>
@endsection
