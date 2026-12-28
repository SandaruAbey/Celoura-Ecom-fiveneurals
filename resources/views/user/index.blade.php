@push('title')
    Staff
@endpush

@php
    $filtered = $search !== '' || $role !== '';
    $tabUrl = fn ($key) => route('users.index', array_filter(['tab' => $key !== 'active' ? $key : null]));
    $me = auth()->user();
    $canEdit = $me->can('update_user_management');
    $canDelete = $me->can('delete_user_management');
    $canRestore = $me->can('restore_user_management');
    $canInvite = $me->can('create_user_management');
    $empty = [
        'active' => ['bx-group', 'No active staff.'],
        'invited' => ['bx-envelope', 'No invitations waiting. People appear here until they set their password.'],
        'suspended' => ['bx-block', 'No one is suspended.'],
        'removed' => ['bx-trash', 'No removed staff.'],
    ];
@endphp

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <h1 class="adm-page-title">Staff</h1>
                <p class="adm-page-sub">People who can sign in to this admin panel. Customers are under Customers.</p>
            </div>
            <div class="adm-page-actions">
                <a class="btn btn-secondary" href="{{ route('users.export', request()->query()) }}">
                    <i class="bx bx-download me-1" aria-hidden="true"></i>Export CSV
                </a>
                @if ($canInvite)
                    <a class="btn btn-primary" href="{{ route('users.create') }}"><i class="bx bx-user-plus me-1" aria-hidden="true"></i>Invite staff</a>
                @endif
            </div>
        </header>

        <nav class="adm-tabs" aria-label="Staff status">
            @foreach (\App\Http\Controllers\UserController::TABS as $key => $label)
                @continue(in_array($key, ['invited', 'suspended', 'removed'], true) && $tabCounts[$key] === 0 && $tab !== $key)
                <a href="{{ $tabUrl($key) }}" @class(['is-active' => $tab === $key]) @if ($tab === $key) aria-current="page" @endif>
                    {{ $label }} <span class="adm-tab-count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        <section class="card adm-panel" aria-label="{{ \App\Http\Controllers\UserController::TABS[$tab] }} staff">
            <form class="adm-toolbar" method="GET" action="{{ route('users.index') }}" role="search">
                @if ($tab !== 'active')
                    <input type="hidden" name="tab" value="{{ $tab }}">
                @endif
                <div class="adm-search">
                    <label class="visually-hidden" for="staffSearch">Search staff</label>
                    <i class="bx bx-search" aria-hidden="true"></i>
                    <input class="form-control" type="search" id="staffSearch" name="search" value="{{ $search }}" placeholder="Search by name or email">
                </div>
                @if ($roles->count() > 1)
                    <div class="adm-filter">
                        <label class="visually-hidden" for="staffRole">Role</label>
                        <select class="form-select" id="staffRole" name="role">
                            <option value="">All roles</option>
                            @foreach ($roles as $option)
                                <option value="{{ $option->name }}" @selected($role === $option->name)>{{ ucfirst($option->name) }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <button class="btn btn-secondary" type="submit">Search</button>
                @if ($filtered)
                    <a class="btn btn-link adm-clear" href="{{ $tabUrl($tab) }}">Clear</a>
                @endif
            </form>

            @if ($staff->isNotEmpty())
                <div class="table-responsive">
                    <table class="table adm-table adm-table-fit align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Name</th>
                                <th scope="col">Role</th>
                                <th scope="col" class="adm-hide-md">Last signed in</th>
                                <th scope="col" class="adm-hide-lg">Added</th>
                                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($staff as $member)
                                @php $isMe = $member->is($me); @endphp
                                <tr>
                                    <td>
                                        <div class="adm-product">
                                            <x-admin-avatar :user="$member" />
                                            <div class="adm-product-info">
                                                <span class="d-flex flex-wrap align-items-center gap-2">
                                                    @if ($canEdit && ! $member->trashed())
                                                        <a class="adm-product-name" href="{{ route('users.edit', $member->id) }}">{{ $member->name }}</a>
                                                    @else
                                                        <span class="adm-product-name">{{ $member->name }}</span>
                                                    @endif
                                                    @if ($isMe)
                                                        <span class="badge bg-secondary">You</span>
                                                    @endif
                                                </span>
                                                <span class="adm-product-meta text-break">{{ $member->email }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-nowrap">
                                        @foreach ($member->roles as $memberRole)
                                            <span @class(['badge', 'bg-success' => $memberRole->name === 'admin', 'bg-info' => $memberRole->name !== 'admin'])>{{ ucfirst($memberRole->name) }}</span>
                                        @endforeach
                                    </td>
                                    <td class="adm-hide-md text-nowrap">
                                        @if ($member->invited_at)
                                            <span class="adm-product-meta">Invited {{ $member->invited_at->diffForHumans() }}</span>
                                        @elseif ($member->last_login_at)
                                            <time datetime="{{ $member->last_login_at->toIso8601String() }}" title="{{ $member->last_login_at->format('j M Y, g:i a') }}">{{ $member->last_login_at->gt(now()->subMinute()) ? 'Just now' : $member->last_login_at->diffForHumans() }}</time>
                                        @else
                                            <span class="adm-product-meta">Not recorded yet</span>
                                        @endif
                                    </td>
                                    <td class="adm-hide-lg text-nowrap">
                                        <time datetime="{{ $member->created_at->toDateString() }}">{{ $member->created_at->format('j M Y') }}</time>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        @if ($member->trashed())
                                            @if ($canRestore)
                                                <form method="POST" action="{{ route('users.restore', $member->id) }}" class="d-inline">
                                                    @csrf
                                                    <button class="btn btn-sm btn-secondary" type="submit">Restore</button>
                                                </form>
                                            @endif
                                        @elseif (! $isMe)
                                            @if ($member->invited_at && $canInvite)
                                                <form method="POST" action="{{ route('users.invite', $member->id) }}" class="d-inline">
                                                    @csrf
                                                    <button class="btn btn-sm btn-secondary" type="submit">Resend invite</button>
                                                </form>
                                            @endif
                                            @if ($canEdit)
                                                <a class="btn btn-icon btn-primary" href="{{ route('users.edit', $member->id) }}" aria-label="Edit {{ $member->name }}" title="Edit">
                                                    <i class="bx bx-pencil" aria-hidden="true"></i>
                                                </a>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($tab === 'removed')
                    <p class="adm-panel-note mt-3 mb-0">Removed staff cannot sign in. Their past work, such as orders they updated, keeps their name.</p>
                @endif

                @if ($staff->hasPages())
                    <div class="adm-pager">{{ $staff->links() }}</div>
                @endif
            @elseif ($filtered)
                <div class="adm-empty">
                    <i class="bx bx-search-alt" aria-hidden="true"></i>
                    <p>No staff match your search.</p>
                    <a class="btn btn-secondary" href="{{ $tabUrl($tab) }}">Clear search</a>
                </div>
            @else
                <div class="adm-empty">
                    <i class="bx {{ $empty[$tab][0] }}" aria-hidden="true"></i>
                    <p>{{ $empty[$tab][1] }}</p>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
