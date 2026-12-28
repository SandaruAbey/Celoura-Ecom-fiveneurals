@php
    $photo = $user->profile_picture
        ? asset('assets/img/avatars/' . $user->profile_picture)
        : ($user->avatar ?: asset('assets/img/avatars/avt2.png'));
@endphp

<div class="sf-account-card">
    <h5 class="sf-account-subtitle">Account Details</h5>

    <form class="sf-account-photo" method="POST" action="{{ route('my.profile.avatar') }}" enctype="multipart/form-data">
        @csrf
        <img src="{{ $photo }}" alt="" width="80" height="80" referrerpolicy="no-referrer">
        <div>
            <input class="visually-hidden" type="file" id="profile_picture" name="profile_picture" accept="image/jpeg,image/png,image/gif" tabindex="-1" aria-hidden="true">
            <button class="sf-text-btn" type="button" id="sfPhotoButton">Change photo</button>
            <small>JPG, PNG or GIF, up to 2 MB.</small>
            @error('profile_picture')<p class="sf-field-error">{{ $message }}</p>@enderror
        </div>
    </form>

    <form class="sf-account-form" method="POST" action="{{ route('my.profile.update') }}">
        @csrf
        <div class="sf-field-grid">
            <div class="sf-field">
                <label class="sf-label" for="name">Display Name <span>*</span></label>
                <input class="sf-input" type="text" id="name" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" required>
                @error('name')<p class="sf-field-error">{{ $message }}</p>@enderror
            </div>
            <div class="sf-field">
                <label class="sf-label" for="accountEmail">Email Address</label>
                <input class="sf-input" type="email" id="accountEmail" value="{{ $user->email }}" readonly>
            </div>
        </div>
        <div class="sf-account-form-actions">
            <button class="sf-btn-fill" type="submit">Save Change</button>
        </div>
    </form>

    <h5 class="sf-account-subtitle is-next">{{ $user->password ? 'Change Password' : 'Set a Password' }}</h5>
    @unless ($user->password)
        <p class="sf-account-text">You sign in with Google. Setting a password lets you log in with your email as well.</p>
    @endunless

    <form class="sf-account-form" method="POST" action="{{ route('my.profile.password.update') }}">
        @csrf
        <div class="sf-field-grid">
            @if ($user->password)
                <div class="is-wide">
                    <x-password-input name="current_password" label="Current Password" auto="current-password" label-class="sf-label" placeholder="" />
                </div>
            @endif
            <x-password-input name="password" label="New Password" auto="new-password" label-class="sf-label" placeholder="" />
            <x-password-input name="password_confirmation" label="Confirm Password" auto="new-password" label-class="sf-label" placeholder="" />
        </div>
        <div class="sf-account-form-actions">
            <button class="sf-btn-fill" type="submit">Update Password</button>
        </div>
    </form>
</div>
