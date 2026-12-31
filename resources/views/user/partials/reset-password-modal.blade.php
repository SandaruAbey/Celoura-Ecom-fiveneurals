@props(['targetUser'])

@if (session('generated_password'))
    <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3" role="alert">
        <div>
            <strong>Generated password for {{ $targetUser->name }}:</strong>
            <code class="ms-2 fs-6 user-select-all" id="generatedPwdCode">{{ session('generated_password') }}</code>
            <div class="small text-muted mt-1">Copy this password now — it will not be shown again.</div>
        </div>
        <button type="button" class="btn btn-sm btn-secondary" onclick="navigator.clipboard?.writeText(document.getElementById('generatedPwdCode').textContent)">
            <i class="bx bx-copy me-1" aria-hidden="true"></i>Copy
        </button>
    </div>
@endif

<style>
    .adm-pwd-seg {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 4px;
        padding: 4px;
        background: #F4F4F5;
        border: 1px solid #E4E4E7;
        border-radius: 10px;
    }
    .adm-pwd-seg input[type="radio"] {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }
    .adm-pwd-seg label {
        margin: 0;
        padding: 8px 12px;
        border-radius: 7px;
        font-size: 13px;
        font-weight: 600;
        color: #52525B;
        text-align: center;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        transition: all 0.16s ease;
    }
    .adm-pwd-seg label:hover {
        color: #17171A;
    }
    .adm-pwd-seg input[type="radio"]:checked + label {
        background: #17171A;
        color: #FFFFFF;
        box-shadow: 0 2px 6px rgba(23, 23, 26, 0.16);
    }
    .adm-pwd-box {
        background: #FAFAFA;
        border: 1px solid #EBEBED;
        border-radius: 12px;
        padding: 12px 14px;
    }
</style>

<div class="modal fade" id="resetUserPasswordModal" tabindex="-1" aria-labelledby="resetUserPasswordTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" action="{{ route('users.reset-password', $targetUser->id) }}">
            @csrf
            <div class="modal-header border-bottom-0 pb-2">
                <div>
                    <h2 class="modal-title h5 mb-0" id="resetUserPasswordTitle">Set / Reset Password</h2>
                    <p class="text-muted small mb-0 mt-1">Update credentials for this account.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-2">
                <div class="adm-pwd-box d-flex align-items-center gap-3 mb-3">
                    <x-admin-avatar :user="$targetUser" :size="38" />
                    <div class="min-w-0">
                        <div class="fw-semibold text-dark text-truncate" style="font-size: 14px;">{{ $targetUser->name }}</div>
                        <div class="text-muted text-truncate" style="font-size: 12.5px;">{{ $targetUser->email }}</div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Password option</label>
                    <div class="adm-pwd-seg" role="radiogroup" aria-label="Password mode">
                        <input type="radio" name="password_mode" id="pwdModeRandom" value="random" checked>
                        <label for="pwdModeRandom">
                            <i class="bx bx-refresh" aria-hidden="true"></i>Generate random
                        </label>

                        <input type="radio" name="password_mode" id="pwdModeManual" value="manual">
                        <label for="pwdModeManual">
                            <i class="bx bx-key" aria-hidden="true"></i>Enter manually
                        </label>
                    </div>
                </div>

                <div id="manualPwdFields" class="mb-3" hidden>
                    <div class="mb-3">
                        <label class="form-label" for="adminNewPassword">New password</label>
                        <input type="password" class="form-control @error('new_password') is-invalid @enderror" id="adminNewPassword" name="new_password"
                            minlength="8" maxlength="128" autocomplete="new-password" placeholder="At least 8 characters">
                        @error('new_password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div>
                        <label class="form-label" for="adminNewPasswordConfirm">Confirm new password</label>
                        <input type="password" class="form-control" id="adminNewPasswordConfirm" name="new_password_confirmation"
                            minlength="8" maxlength="128" autocomplete="new-password" placeholder="Re-enter password">
                    </div>
                </div>

                <div class="adm-pwd-box d-flex flex-column gap-2">
                    <div class="form-check mb-0">
                        <input type="hidden" name="send_email" value="0">
                        <input class="form-check-input" type="checkbox" id="resetSendEmail" name="send_email" value="1" checked>
                        <label class="form-check-label" for="resetSendEmail" style="font-size: 13.5px;">
                            Send the new password to <strong>{{ $targetUser->email }}</strong> via email
                        </label>
                    </div>

                    <div class="form-check mb-0">
                        <input type="hidden" name="must_change_password" value="0">
                        <input class="form-check-input" type="checkbox" id="resetMustChange" name="must_change_password" value="1" checked>
                        <label class="form-check-label" for="resetMustChange" style="font-size: 13.5px;">
                            Ask user to change password on first login with this new password
                        </label>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top-0 pt-2">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="bx bx-lock-alt me-1" aria-hidden="true"></i>Update Password
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        const manualRadio = document.getElementById('pwdModeManual');
        const randomRadio = document.getElementById('pwdModeRandom');
        const manualBox = document.getElementById('manualPwdFields');
        const pwdInput = document.getElementById('adminNewPassword');
        const confirmInput = document.getElementById('adminNewPasswordConfirm');
        const sync = () => {
            const isManual = manualRadio?.checked === true;
            if (manualBox) manualBox.hidden = !isManual;
            if (pwdInput) pwdInput.required = isManual;
            if (confirmInput) confirmInput.required = isManual;
        };
        manualRadio?.addEventListener('change', sync);
        randomRadio?.addEventListener('change', sync);
        sync();
    })();
</script>
