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
    <x-admin-toasts />

    <div class="ad-page">
        <header class="ad-page-head">
            <div>
                <h1 class="ad-page-title">Staff</h1>
                <p class="ad-page-sub">People who can sign in to this admin panel. Customers are under Customers.</p>
            </div>
            <div class="ad-page-actions">
                <a class="btn btn-secondary" href="{{ route('users.export', request()->query()) }}">
                    <i class="bx bx-download me-1" aria-hidden="true"></i>Export CSV
                </a>
                @if ($canInvite)
                    <a class="btn btn-primary" href="{{ route('users.create') }}"><i class="bx bx-user-plus me-1" aria-hidden="true"></i>Invite staff</a>
                @endif
            </div>
        </header>

        <nav class="ad-tabs" aria-label="Staff status">
            @foreach (\App\Http\Controllers\UserController::TABS as $key => $label)
                @continue(in_array($key, ['invited', 'suspended', 'removed'], true) && $tabCounts[$key] === 0 && $tab !== $key)
                <a href="{{ $tabUrl($key) }}" @class(['is-active' => $tab === $key]) @if ($tab === $key) aria-current="page" @endif>
                    {{ $label }} <span class="ad-tab-count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        <section class="card ad-panel" aria-label="{{ \App\Http\Controllers\UserController::TABS[$tab] }} staff">
            <form class="ad-toolbar" method="GET" action="{{ route('users.index') }}" role="search">
                @if ($tab !== 'active')
                    <input type="hidden" name="tab" value="{{ $tab }}">
                @endif
                <div class="ad-search">
                    <label class="visually-hidden" for="staffSearch">Search staff</label>
                    <i class="bx bx-search" aria-hidden="true"></i>
                    <input class="form-control" type="search" id="staffSearch" name="search" value="{{ $search }}" placeholder="Search by name or email">
                </div>
                @if ($roles->count() > 1)
                    <div class="ad-filter">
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
                    <a class="btn btn-link ad-clear" href="{{ $tabUrl($tab) }}">Clear</a>
                @endif
            </form>

            @if ($staff->isNotEmpty())
                <div class="table-responsive">
                    <table class="table ad-table ad-table-fit align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Name</th>
                                <th scope="col">Role</th>
                                <th scope="col" class="ad-hide-md">Last signed in</th>
                                <th scope="col" class="ad-hide-lg">Added</th>
                                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($staff as $member)
                                @php $isMe = $member->is($me); @endphp
                                <tr>
                                    <td>
                                        <div class="ad-product">
                                            <x-admin-avatar :user="$member" />
                                            <div class="ad-product-info">
                                                <span class="d-flex flex-wrap align-items-center gap-2">
                                                    @if ($canEdit && ! $member->trashed())
                                                        <a class="ad-product-name" href="{{ route('users.edit', $member->id) }}">{{ $member->name }}</a>
                                                    @else
                                                        <span class="ad-product-name">{{ $member->name }}</span>
                                                    @endif
                                                    @if ($isMe)
                                                        <span class="badge bg-secondary">You</span>
                                                    @endif
                                                </span>
                                                <span class="ad-product-meta text-break">{{ $member->email }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-nowrap">
                                        @foreach ($member->roles as $memberRole)
                                            <span @class(['badge', 'bg-success' => $memberRole->name === 'admin', 'bg-info' => $memberRole->name !== 'admin'])>{{ ucfirst($memberRole->name) }}</span>
                                        @endforeach
                                    </td>
                                    <td class="ad-hide-md text-nowrap">
                                        @if ($member->invited_at)
                                            <span class="ad-product-meta">Invited {{ $member->invited_at->diffForHumans() }}</span>
                                        @elseif ($member->last_login_at)
                                            <time datetime="{{ $member->last_login_at->toIso8601String() }}" title="{{ $member->last_login_at->format('j M Y, g:i a') }}">{{ $member->last_login_at->gt(now()->subMinute()) ? 'Just now' : $member->last_login_at->diffForHumans() }}</time>
                                        @else
                                            <span class="ad-product-meta">Not recorded yet</span>
                                        @endif
                                    </td>
                                    <td class="ad-hide-lg text-nowrap">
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
                    <p class="ad-panel-note mt-3 mb-0">Removed staff cannot sign in. Their past work, such as orders they updated, keeps their name.</p>
                @endif

                @if ($staff->hasPages())
                    <div class="ad-pager">{{ $staff->links() }}</div>
                @endif
            @elseif ($filtered)
                <div class="ad-empty">
                    <i class="bx bx-search-alt" aria-hidden="true"></i>
                    <p>No staff match your search.</p>
                    <a class="btn btn-secondary" href="{{ $tabUrl($tab) }}">Clear search</a>
                </div>
            @else
                <div class="ad-empty">
                    <i class="bx {{ $empty[$tab][0] }}" aria-hidden="true"></i>
                    <p>{{ $empty[$tab][1] }}</p>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
