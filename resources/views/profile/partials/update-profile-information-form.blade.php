<section>
    <header>
        <h2 class="h5 mb-1">
            {{ __('Profile Information') }}
        </h2>

        <p class="text-muted mb-0">
            {{ __("Update your account's profile information and email address.") }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="adm-form mt-4" enctype="multipart/form-data">
        @csrf
        @method('patch')

        <div class="mb-3">
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" name="name" type="text" :value="old('name', $user->name)"
                required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div class="mb-3">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" name="email" type="email" :value="old('email', $user->email)"
                autocomplete="username" disabled/>
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && !$user->hasVerifiedEmail())
                <div>
                    <p class="small mt-2 mb-0">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification"
                            class="btn btn-link btn-sm p-0 align-baseline">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="small text-success mt-2 mb-0">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>
        <div class="mb-3">
            <label class="form-label" for="profile_picture">Profile Picture</label>
            <div class="d-flex align-items-center gap-3 mb-2">
                @php($currentAvatar = $user->avatarUrl())
                <div id="profileAvatarPreviewWrap" style="width: 56px; height: 56px; border-radius: 50%; overflow: hidden; border: 1px solid #e4e4e7; background: #18181b; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: 20px; flex-shrink: 0;">
                    @if ($currentAvatar)
                        <img id="profileAvatarPreview" src="{{ $currentAvatar }}" alt="{{ $user->name }}" style="width: 100%; height: 100%; object-fit: cover; display: block;">
                    @else
                        <span id="profileAvatarInitial">{{ mb_strtoupper(mb_substr(trim((string) $user->name), 0, 1)) ?: '?' }}</span>
                    @endif
                </div>
                <div class="flex-grow-1">
                    <input type="file" class="form-control @error('profile_picture') is-invalid @enderror" id="profile_picture" name="profile_picture" accept="image/jpeg,image/png,image/jpg,image/gif">
                    <div class="form-text">JPG, PNG, or GIF (max 2 MB).</div>
                    @error('profile_picture')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

        <script>
            document.getElementById('profile_picture')?.addEventListener('change', function () {
                const file = this.files && this.files[0];
                const wrap = document.getElementById('profileAvatarPreviewWrap');
                if (!file || !wrap) return;
                const img = document.createElement('img');
                img.src = URL.createObjectURL(file);
                img.alt = '';
                img.style.cssText = 'width:100%;height:100%;object-fit:cover;display:block;';
                wrap.replaceChildren(img);
            });
        </script>

        <div class="d-flex align-items-center gap-3">
            <x-primary-button>{{ __('Save') }}</x-primary-button>
        </div>
    </form>
</section>
