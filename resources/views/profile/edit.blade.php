@push('title') Profile @endpush

<x-app-layout>
    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <h1 class="adm-page-title">Profile Settings</h1>
                <p class="adm-page-sub">Manage your personal profile details and account security.</p>
            </div>
        </header>

        <div class="card adm-panel mb-2">
            <div class="card-body">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="card adm-panel mb-2">
            <div class="card-body">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        @if($setting->delete_own_profile == 1)
            <div class="card adm-panel mb-2">
                <div class="card-body">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
