@php
    $editing = $member->exists;
    $currentRole = old('role', $member->roles->first()?->name ?? ($roles->count() === 1 ? $roles->first()->name : ''));
    $blocked = $blocked ?? null;
    $me = auth()->user();
@endphp

@push('title')
    {{ $editing ? $member->name : 'Invite staff' }}
@endpush

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <a class="adm-back" href="{{ route('users.index') }}"><i class="bx bx-chevron-left" aria-hidden="true"></i>Staff</a>
                <h1 class="adm-page-title">{{ $editing ? $member->name : 'Invite staff' }}</h1>
                @if ($editing)
                    <p class="adm-page-sub text-break">{{ $member->email }}</p>
                @endif
            </div>
        </header>

        <form class="adm-form-grid" method="POST" novalidate id="adEditForm"
            data-ad-unsaved="{{ $errors->any() ? 'dirty' : '' }}"
            action="{{ $editing ? route('users.update', $member->id) : route('users.store') }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <div class="card adm-panel">
                <div class="mb-4">
                    <label class="form-label" for="staffName">Name <span class="starRequired" aria-hidden="true">*</span></label>
                    <input class="form-control @error('name') is-invalid @enderror" type="text" id="staffName" name="name" value="{{ old('name', $member->name) }}"
                        required maxlength="255" autocomplete="off" @error('name') aria-describedby="staffNameError" aria-invalid="true" @enderror @unless ($editing) autofocus @endunless>
                    @error('name')
                        <div class="invalid-feedback" id="staffNameError">{{ $message }}</div>
                    @enderror
                </div>

                @unless ($editing)
                    <div class="mb-4">
                        <label class="form-label" for="staffEmail">Email <span class="starRequired" aria-hidden="true">*</span></label>
                        <input class="form-control @error('email') is-invalid @enderror" type="email" id="staffEmail" name="email" value="{{ old('email') }}"
                            required maxlength="255" autocomplete="off" autocapitalize="none" spellcheck="false"
                            aria-describedby="staffEmailHelp @error('email') staffEmailError @enderror" @error('email') aria-invalid="true" @enderror>
                        @error('email')
                            <div class="invalid-feedback" id="staffEmailError">{{ $message }}</div>
                        @enderror
                        <div class="form-text" id="staffEmailHelp">We email them a link to set their own password. It works for 7 days.</div>
                    </div>
                @endunless

                <div>
                    <label class="form-label" for="staffRoleField">Role <span class="starRequired" aria-hidden="true">*</span></label>
                    <select class="form-select @error('role') is-invalid @enderror" id="staffRoleField" name="role" required
                        aria-describedby="staffRoleHelp @error('role') staffRoleError @enderror" @if ($editing && $member->is($me)) disabled @endif>
                        @if ($currentRole === '')
                            <option value="" selected disabled>Choose a role</option>
                        @endif
                        @foreach ($roles as $option)
                            <option value="{{ $option->name }}" @selected($currentRole === $option->name)>{{ ucfirst($option->name) }}</option>
                        @endforeach
                    </select>
                    @if ($editing && $member->is($me))
                        <input type="hidden" name="role" value="{{ $currentRole }}">
                    @endif
                    @error('role')
                        <div class="invalid-feedback" id="staffRoleError">{{ $message }}</div>
                    @enderror
                    <div class="form-text" id="staffRoleHelp">
                        @if ($editing && $member->is($me))
                            You cannot change your own role.
                        @else
                            The role decides which sections they can open. Set roles up in Roles &amp; Permissions.
                        @endif
                    </div>
                </div>

                <div class="adm-form-card-footer">
                    <a class="btn btn-secondary" href="{{ route('users.index') }}">Cancel</a>
                    <button class="btn btn-primary" type="submit">{{ $editing ? 'Save changes' : 'Send invitation' }}</button>
                </div>
            </div>

            <div class="adm-form-side">
                @if ($editing)
                    <div class="card adm-panel">
                        <h2 class="adm-panel-title mb-3">Access</h2>
                        <dl class="adm-order-facts mb-3">
                            <div><dt>Status</dt><dd>
                                @if ($member->is_blocked)
                                    <span class="badge bg-danger">Suspended</span>
                                @elseif ($member->invited_at)
                                    <span class="badge bg-warning">Invited {{ $member->invited_at->diffForHumans() }}</span>
                                @else
                                    <span class="badge bg-success">Active</span>
                                @endif
                            </dd></div>
                            <div><dt>Last signed in</dt><dd>{{ $member->last_login_at?->format('j M Y, g:i a') ?? 'Not recorded yet' }}</dd></div>
                            <div><dt>Added</dt><dd>{{ $member->created_at->format('j M Y') }}</dd></div>
                        </dl>

                        @if ($blocked)
                            <p class="adm-panel-note mb-0">{{ $blocked }}</p>
                        @else
                            <div class="d-grid gap-2">
                                @can('reset_password_user_management')
                                    <button class="btn btn-secondary" type="button" data-bs-toggle="modal" data-bs-target="#resetUserPasswordModal">
                                        <i class="bx bx-key me-1" aria-hidden="true"></i>Set / Reset Password
                                    </button>
                                @endcan
                                @if ($member->invited_at && $me->can('create_user_management'))
                                    <button class="btn btn-secondary" type="submit" form="resendInvite">Resend invitation</button>
                                @endif
                                @can('update_user_management')
                                    <button class="btn {{ $member->is_blocked ? 'btn-secondary' : 'btn-outline-danger' }}" type="button" data-bs-toggle="modal" data-bs-target="#suspendStaff">
                                        {{ $member->is_blocked ? 'Reactivate' : 'Suspend' }}
                                    </button>
                                @endcan
                                @can('delete_user_management')
                                    <button class="btn btn-outline-danger" type="button" data-bs-toggle="modal" data-bs-target="#removeStaff">Remove access</button>
                                @endcan
                            </div>
                        @endif
                    </div>
                @else
                    <div class="card adm-panel">
                        <h2 class="adm-panel-title mb-2">How invitations work</h2>
                        <ul class="adm-invite-tips mb-0">
                            <li>
                                <i class="bx bx-envelope" aria-hidden="true"></i>
                                <span>An email invitation with a secure password setup link is sent right away.</span>
                            </li>
                            <li>
                                <i class="bx bx-time-five" aria-hidden="true"></i>
                                <span>The link stays active for <strong>7 days</strong> and can be resent anytime from the Invited tab.</span>
                            </li>
                            <li>
                                <i class="bx bx-shield-quarter" aria-hidden="true"></i>
                                <span>Access is strictly controlled by the selected role's permissions.</span>
                            </li>
                        </ul>
                        @can('role_management')
                            @if (systemControl()->featureEnabled('roles'))
                                <div class="mt-3 pt-3 border-top">
                                    <a class="adm-panel-link" href="{{ route('roles.index') }}">
                                        Manage roles &amp; permissions <i class="bx bx-right-arrow-alt" aria-hidden="true"></i>
                                    </a>
                                </div>
                            @endif
                        @endcan
                    </div>
                @endif
            </div>
        </form>
    </div>

    @if ($editing && ! $blocked)
        <form id="resendInvite" method="POST" action="{{ route('users.invite', $member->id) }}" hidden>@csrf</form>

        <div class="modal fade" id="suspendStaff" tabindex="-1" aria-labelledby="suspendStaffTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" method="POST" action="{{ route('users.suspend', $member->id) }}">
                    @csrf
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="suspendStaffTitle">{{ $member->is_blocked ? "Reactivate {$member->name}?" : "Suspend {$member->name}?" }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-0">{{ $member->is_blocked ? 'They can sign in again with their password.' : 'They are signed out at once and cannot sign in until you reactivate them. Nothing is deleted.' }}</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn {{ $member->is_blocked ? 'btn-primary' : 'btn-danger' }}">{{ $member->is_blocked ? 'Reactivate' : 'Suspend' }}</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="modal fade" id="removeStaff" tabindex="-1" aria-labelledby="removeStaffTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" method="POST" action="{{ route('users.destroy', $member->id) }}">
                    @csrf
                    @method('DELETE')
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="removeStaffTitle">Remove {{ $member->name }}'s access?</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-0">They are signed out and cannot sign in. Their name stays on their past work. You can restore them later from Removed.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Remove access</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($editing && ! $blocked)
        @can('reset_password_user_management')
            @include('user.partials.reset-password-modal', ['targetUser' => $member])
        @endcan
    @endif
</x-app-layout>
