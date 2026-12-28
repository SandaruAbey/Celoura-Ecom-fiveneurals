@push('title') Profile @endpush

<x-app-layout>
    <div class="ad-page">
        <header class="ad-page-head">
            <div>
                <h1 class="ad-page-title">Profile Settings</h1>
                <p class="ad-page-sub">Manage your personal profile details and account security.</p>
            </div>
        </header>

        <div class="card ad-panel mb-2">
            <div class="card-body">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="card ad-panel mb-2">
            <div class="card-body">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        @if($setting->delete_own_profile == 1)
            <div class="card ad-panel mb-2">
                <div class="card-body">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
