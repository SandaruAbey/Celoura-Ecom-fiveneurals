@push('title')
    Roles & Permissions
@endpush

@php
    $actor = auth()->user();
    $isSuper = $isSuper ?? systemControl()->isSuperAdmin($actor);
    $canUpdateRoles = $actor->can('update_role_management');
    $canCreateRoles = $actor->can('create_role_management');
    $avatarTints = ['#FDE2CF', '#E0E7FF', '#DCFCE7', '#FEF3C7', '#F3E8FF', '#E0F2FE'];
@endphp

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <h1 class="adm-page-title">Roles &amp; Permissions</h1>
                <p class="adm-page-sub">Manage roles and fine-grained module permissions across your team.</p>
            </div>
            @if ($canCreateRoles)
                <div class="adm-page-actions">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addRoleModal">
                        <i class="bx bx-plus me-1" aria-hidden="true"></i>Add role
                    </button>
                </div>
            @endif
        </header>

        @can('view_role_management')
            <section class="adm-roles-grid" aria-label="System roles">
                @foreach ($roles as $role)
                    @php
                        $assignedNames = $role->permissions->pluck('name')->flip();
                        $permCount = $assignedNames->count();
                        $isOwnRole = $actor->hasRole($role->name) && ! ($isSuper && $role->name !== 'superadmin');
                        $lockedAdmin = $role->name === 'admin' && ! $isSuper && ! $actor->hasRole('admin');
                        $lockedSuper = $role->name === 'superadmin';
                        $canEditThisRole = $canUpdateRoles && ! $isOwnRole && ! $lockedAdmin && ! $lockedSuper;
                    @endphp

                    <article class="card adm-role-card">
                        <div class="adm-role-card-top">
                            <span class="adm-role-users-meta">
                                {{ number_format($role->users->count()) }} {{ Str::plural('member', $role->users->count()) }}
                            </span>
                            @if ($role->users->isNotEmpty())
                                <div class="adm-role-avatars" aria-hidden="true">
                                    @foreach ($role->users->take(5) as $member)
                                        @php
                                            $initial = mb_strtoupper(mb_substr(trim((string) $member->name), 0, 1)) ?: 'U';
                                            $tint = $avatarTints[$member->id % count($avatarTints)];
                                        @endphp
                                        <span class="adm-role-avatar" style="background-color: {{ $tint }};" title="{{ $member->name }}">
                                            {{ $initial }}
                                        </span>
                                    @endforeach
                                    @if ($role->users->count() > 5)
                                        <span class="adm-role-avatar is-more">+{{ $role->users->count() - 5 }}</span>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="adm-role-card-body">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <h2 class="adm-role-name">{{ ucfirst($role->name) }}</h2>
                                @if ($role->name === 'superadmin')
                                    <span class="badge bg-primary">Platform</span>
                                @elseif ($role->name === 'admin')
                                    <span class="badge bg-secondary">Store Admin</span>
                                @elseif ($role->name === 'user')
                                    <span class="badge bg-light text-dark">Customer</span>
                                @endif
                            </div>
                            <p class="adm-role-perm-summary">
                                {{ number_format($permCount) }} {{ Str::plural('permission', $permCount) }} enabled
                            </p>
                        </div>

                        <div class="adm-role-card-foot">
                            <button type="button" class="btn btn-secondary btn-sm w-100" data-bs-toggle="modal" data-bs-target="#viewRoleModal-{{ $role->id }}">
                                <i class="bx {{ $canEditThisRole ? 'bx-slider-alt' : 'bx-show' }} me-1" aria-hidden="true"></i>
                                {{ $canEditThisRole ? 'Manage permissions' : 'View permissions' }}
                            </button>
                        </div>
                    </article>

                    {{-- Role Permissions Modal --}}
                    <div class="modal fade" id="viewRoleModal-{{ $role->id }}" tabindex="-1" aria-labelledby="roleModalTitle-{{ $role->id }}" aria-hidden="true">
                        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                            <form class="modal-content" method="POST" action="{{ route('role.updatePermissions', $role->id) }}">
                                @csrf
                                <div class="modal-header">
                                    <div>
                                        <h2 class="modal-title h5 mb-0" id="roleModalTitle-{{ $role->id }}">{{ ucfirst($role->name) }} Permissions</h2>
                                        <p class="text-muted mb-0" style="font-size: 12.5px;">
                                            @if ($canEditThisRole)
                                                Toggle modules and actions for the {{ $role->name }} role.
                                            @elseif ($lockedSuper)
                                                Super Admin automatically has unrestricted access to all permissions.
                                            @else
                                                Read-only view (you cannot edit permissions for your own role).
                                            @endif
                                        </p>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>

                                <div class="modal-body">
                                    @if ($canEditThisRole)
                                        <div class="adm-perm-toolbar mb-3">
                                            <span class="text-muted" style="font-size: 12.5px;">
                                                <strong class="js-perm-count">{{ $permCount }}</strong> permissions selected
                                            </span>
                                            <div class="d-flex gap-2">
                                                <button type="button" class="btn btn-secondary btn-sm js-select-all">Select all</button>
                                                <button type="button" class="btn btn-secondary btn-sm js-clear-all">Clear all</button>
                                            </div>
                                        </div>
                                    @endif

                                    <div class="adm-perm-list">
                                        @foreach ($modules as $key => $actions)
                                            @php
                                                $modName = str_replace(' ', '_', strtolower($key));
                                                $modChecked = $assignedNames->has($modName);
                                            @endphp
                                            <div class="adm-perm-module" data-module="{{ $modName }}">
                                                <div class="adm-perm-module-head">
                                                    <label class="adm-perm-module-label" for="mod_{{ $role->id }}_{{ $modName }}">
                                                        {{ ucwords(str_replace('_', ' ', $key)) }}
                                                    </label>
                                                    <div class="form-check form-switch m-0">
                                                        <input
                                                            class="form-check-input js-parent-perm"
                                                            type="checkbox"
                                                            role="switch"
                                                            id="mod_{{ $role->id }}_{{ $modName }}"
                                                            name="permission_names[]"
                                                            value="{{ $modName }}"
                                                            @disabled(! $canEditThisRole)
                                                            @checked($modChecked)>
                                                    </div>
                                                </div>

                                                @if (! empty($actions))
                                                    <div class="adm-perm-actions">
                                                        @foreach ($actions as $action)
                                                            @php
                                                                $childName = $action . '_' . $modName;
                                                                $childChecked = $assignedNames->has($childName);
                                                            @endphp
                                                            <label class="adm-perm-pill" for="act_{{ $role->id }}_{{ $childName }}">
                                                                <input
                                                                    class="js-child-perm"
                                                                    type="checkbox"
                                                                    id="act_{{ $role->id }}_{{ $childName }}"
                                                                    name="permission_names[]"
                                                                    value="{{ $childName }}"
                                                                    @disabled(! $canEditThisRole)
                                                                    @checked($childChecked)>
                                                                <span>{{ ucwords(str_replace('_', ' ', $action)) }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    @if ($canEditThisRole)
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bx bx-save me-1" aria-hidden="true"></i>Save permissions
                                        </button>
                                    @endif
                                </div>
                            </form>
                        </div>
                    </div>
                @endforeach
            </section>
            {{ $roles->links('pagination::bootstrap-5') }}
        @endcan
    </div>

    {{-- Add New Role Modal --}}
    @if ($canCreateRoles)
        <div class="modal fade" id="addRoleModal" tabindex="-1" aria-labelledby="addRoleModalTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form id="addRoleForm" class="modal-content" action="{{ route('roles.store') }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h2 class="modal-title h5 mb-0" id="addRoleModalTitle">Add New Role</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label" for="newRoleName">Role Name <span class="starRequired">*</span></label>
                        <input type="text" id="newRoleName" name="name" class="form-control" required maxlength="100"
                            placeholder="e.g., Manager, Cashier, Warehouse">
                        <div class="form-text">After creating the role, click "Manage permissions" on its card to assign access.</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create role</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @push('scripts')
        <script>
            (function () {
                function updateModalCount(modal) {
                    const countEl = modal.querySelector('.js-perm-count');
                    if (!countEl) return;
                    countEl.textContent = modal.querySelectorAll('input[name="permission_names[]"]:checked').length;
                }

                document.querySelectorAll('.modal').forEach((modal) => {
                    // Parent switch toggles all child checkboxes in its module
                    modal.querySelectorAll('.js-parent-perm').forEach((parent) => {
                        parent.addEventListener('change', () => {
                            const mod = parent.closest('.adm-perm-module');
                            mod.querySelectorAll('.js-child-perm:not(:disabled)').forEach((child) => {
                                child.checked = parent.checked;
                            });
                            updateModalCount(modal);
                        });
                    });

                    // Checking any child checkbox automatically enables the parent module switch
                    modal.querySelectorAll('.js-child-perm').forEach((child) => {
                        child.addEventListener('change', () => {
                            const mod = child.closest('.adm-perm-module');
                            const parent = mod.querySelector('.js-parent-perm:not(:disabled)');
                            if (parent && child.checked) {
                                parent.checked = true;
                            }
                            updateModalCount(modal);
                        });
                    });

                    // Select all / Clear all buttons
                    modal.querySelector('.js-select-all')?.addEventListener('click', () => {
                        modal.querySelectorAll('input[name="permission_names[]"]:not(:disabled)').forEach((cb) => {
                            cb.checked = true;
                        });
                        updateModalCount(modal);
                    });

                    modal.querySelector('.js-clear-all')?.addEventListener('click', () => {
                        modal.querySelectorAll('input[name="permission_names[]"]:not(:disabled)').forEach((cb) => {
                            cb.checked = false;
                        });
                        updateModalCount(modal);
                    });
                });
            })();
        </script>
    @endpush
</x-app-layout>
