<div id="google-auth-settings" class="content">
    <form action="{{ route('settings.googleauthsettings') }}" method="POST">
        @csrf
        <div>
            <div class="content-header mb-3">
                <h6 class="mb-0">Google Sign-In Settings</h6>
            </div>

            <div class="col-sm-6">
                <label class="form-label" for="google_signin_enable">Enable Google Sign-In <span
                        class="text-danger">*</span></label>
                <select class="form-select" name="google_signin_enable" id="google_signin_enable" required>
                    <option value="1" @selected($setting->google_signin_enable == 1)>Enabled</option>
                    <option value="0" @selected($setting->google_signin_enable == 0)>Disabled</option>
                </select>
                <p class="form-text">
                    Enable or disable Google Sign-In authentication for the system.
                </p>
            </div>

            <div class="" id="google-keys"
                style="display: {{ $setting->google_signin_enable == 1 ? 'block' : 'none' }}">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="google_client_id">Google Client ID <span
                                class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="google_client_id" id="google_client_id"
                            value="{{ old('google_client_id', $setting->google_client_id ?? '') }}">
                        <p class="form-text">
                            Enter the Google OAuth Client ID.
                        </p>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="google_client_secret">Google Client Secret <span
                                class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="google_client_secret" id="google_client_secret"
                            value="{{ old('google_client_secret', $setting->google_client_secret ?? '') }}">
                        <p class="form-text">
                            Enter the Google OAuth Client Secret.
                        </p>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="google_redirect_uri">Google Redirect URI <span
                                class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="google_redirect_uri" id="google_redirect_uri"
                            value="{{ old('google_redirect_uri', $setting->google_redirect_uri ?? '') }}">
                        <p class="form-text">
                            Enter the Google OAuth Redirect URI (e.g., {{ url('/auth/google/callback') }}).
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-12 d-flex justify-content-end mt-3">
                <input class="btn btn-primary" type="submit" value="Update">
            </div>
        </div>
    </form>
</div>