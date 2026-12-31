<?php

namespace App\Http\Controllers;

use App\Http\Requests\StaffRequest;
use App\Mail\StaffInvitation;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\CsvExporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Spatie\Permission\Models\Role;

/**
 * Staff: every account with a role other than "user" (customers are under Customers).
 * New staff are invited by email and set their own password. Nobody can suspend, remove or demote
 * themselves, only admins can manage admins, and the last active admin always stays.
 */
class UserController extends Controller
{
    public const TABS = [
        'active' => 'Active',
        'invited' => 'Invited',
        'suspended' => 'Suspended',
        'removed' => 'Removed',
    ];

    public function index(Request $request)
    {
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';
        $search = $text('search');
        $tab = array_key_exists($text('tab'), self::TABS) ? $text('tab') : 'active';
        $role = $this->assignableRoles(withAdmin: true)->contains('name', $text('role')) ? $text('role') : '';

        $staff = $this->inTab(self::staff(), $tab)
            ->with('roles')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->when($role !== '', fn ($query) => $query->role($role))
            ->orderByDesc('last_login_at')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('user.index', [
            'staff' => $staff,
            'search' => $search,
            'tab' => $tab,
            'role' => $role,
            'roles' => $this->assignableRoles(withAdmin: true),
            'tabCounts' => collect(self::TABS)->map(fn ($label, $key) => $this->inTab(self::staff(), $key)->count()),
        ]);
    }

    public function export(Request $request)
    {
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';
        $search = $text('search');
        $tab = array_key_exists($text('tab'), self::TABS) ? $text('tab') : 'active';
        $role = $this->assignableRoles(withAdmin: true)->contains('name', $text('role')) ? $text('role') : '';

        $staff = $this->inTab(self::staff(), $tab)
            ->with('roles')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->when($role !== '', fn ($query) => $query->role($role))
            ->orderByDesc('last_login_at')
            ->orderBy('name')
            ->get();

        $rows = $staff->map(fn (User $member) => [
            $member->id,
            $member->name,
            $member->email,
            $member->roles->pluck('name')->implode(', '),
            ucfirst($tab),
            $member->last_login_at?->format('Y-m-d H:i') ?? 'Never',
            $member->created_at?->format('Y-m-d') ?? '',
        ]);

        return CsvExporter::download(
            'staff-' . $tab . '-' . now()->format('Y-m-d') . '.csv',
            ['ID', 'Name', 'Email', 'Roles', 'Status', 'Last Sign-in', 'Created'],
            $rows
        );
    }

    public function create()
    {
        return view('user.form', ['member' => new User(), 'roles' => $this->assignableRoles()]);
    }

    public function store(StaffRequest $request)
    {
        if ($quotaError = systemControl()->userQuotaError(Auth::user())) {
            return back()->withInput()->with('error', $quotaError);
        }

        $role = $this->roleFromRequest($request);

        $member = DB::transaction(function () use ($request, $role) {
            $member = User::forceCreate([
                'name' => $request->validated('name'),
                'email' => $request->validated('email'),
                'password' => null,
                'email_verified_at' => now(),
                'invited_at' => now(),
            ]);
            $member->assignRole($role);
            $this->log('invited', $member, "Invited {$member->email} as {$role->name}.");

            return $member;
        });

        $this->sendInvitation($member);

        return redirect()->route('users.index', ['tab' => 'invited'])
            ->with('success', "Invitation sent to {$member->email}.");
    }

    public function edit($id)
    {
        $member = self::staff()->withTrashed()->with('roles')->findOrFail($id);

        return view('user.form', [
            'member' => $member,
            'roles' => $this->assignableRoles(),
            'blocked' => $this->refusal($member),
        ]);
    }

    public function update(StaffRequest $request, $id)
    {
        $member = self::staff()->findOrFail($id);
        $role = $this->roleFromRequest($request);
        $changesRole = ! $member->hasRole($role->name);

        if ($changesRole && ($reason = $this->refusal($member, losesAdmin: ! $role->is($this->adminRole())))) {
            return back()->withInput()->with('error', $reason);
        }

        $member->forceFill(['name' => $request->validated('name')])->save();
        if ($changesRole) {
            $member->syncRoles([$role]);
            $this->log('updated', $member, "Changed {$member->email}'s role to {$role->name}.");
        }

        return redirect()->route('users.index')->with('success', "{$member->name} is saved.");
    }

    public function suspend($id)
    {
        $member = self::staff()->findOrFail($id);
        $suspending = ! $member->is_blocked;

        if ($suspending && ($reason = $this->refusal($member, losesAdmin: true))) {
            return back()->with('error', $reason);
        }
        if (! $suspending && ($reason = $this->refusal($member, losesAdmin: false))) {
            return back()->with('error', $reason);
        }

        $member->forceFill(['is_blocked' => $suspending])->save();
        $this->log($suspending ? 'suspended' : 'reactivated', $member, ($suspending ? 'Suspended ' : 'Reactivated ').$member->email.'.');

        return back()->with('success', $suspending
            ? "{$member->name} is suspended and has been signed out."
            : "{$member->name} can sign in again.");
    }

    public function resendInvitation($id)
    {
        $member = self::staff()->whereNotNull('invited_at')->findOrFail($id);
        if ($reason = $this->refusal($member, losesAdmin: false)) {
            return back()->with('error', $reason);
        }

        $member->forceFill(['invited_at' => now()])->save();
        $this->sendInvitation($member);

        return back()->with('success', "A new invitation was sent to {$member->email}.");
    }

    public function resetPassword(Request $request, $id)
    {
        $target = User::with('roles')->findOrFail($id);
        $actor = Auth::user();
        $actorIsSuper = systemControl()->isSuperAdmin($actor);

        if ($target->hasRole('superadmin') && ! $actorIsSuper) {
            abort(403, 'You cannot reset the password for a Super Admin account.');
        }

        if ($target->hasRole('admin') && ! $actorIsSuper && ! $actor->hasRole('admin')) {
            return back()->with('error', 'Only an admin can reset another admin\'s password.');
        }

        $validated = $request->validate([
            'password_mode' => ['required', 'in:manual,random'],
            'new_password' => ['required_if:password_mode,manual', 'nullable', 'string', 'min:8', 'max:128', 'confirmed'],
            'send_email' => ['nullable', 'boolean'],
            'must_change_password' => ['nullable', 'boolean'],
        ], [
            'new_password.required_if' => 'Enter a new password (at least 8 characters), or choose Generate random password.',
        ]);

        $isRandom = $validated['password_mode'] === 'random';
        $plainPassword = $isRandom
            ? \Illuminate\Support\Str::password(12, true, true, true, false)
            : (string) $validated['new_password'];
        $sendEmail = $request->boolean('send_email');
        $mustChange = $request->boolean('must_change_password');

        $target->forceFill([
            'password' => $plainPassword,
            'must_change_password' => $mustChange,
            'invited_at' => null,
        ])->save();

        if (! $target->is($actor)) {
            DB::table('sessions')->where('user_id', $target->id)->delete();
        }

        $emailSent = false;
        if ($sendEmail) {
            try {
                Mail::to($target->email, $target->name)->send(new \App\Mail\AdminPasswordResetMail($target, $plainPassword, $mustChange));
                $emailSent = true;
            } catch (\Throwable $e) {
                \Log::error("Admin password reset email failed for {$target->email}: " . $e->getMessage());
            }
        }

        $this->log(
            'password reset',
            $target,
            sprintf(
                'Reset password for %s (%s%s%s).',
                $target->email,
                $isRandom ? 'random' : 'manual',
                $mustChange ? ', require change on next login' : '',
                $emailSent ? ', emailed' : ''
            )
        );

        $msg = "Password updated for {$target->name}.";
        if ($sendEmail) {
            $msg .= $emailSent ? " Email sent to {$target->email}." : ' Email could not be sent — copy the password below.';
        }
        if ($mustChange) {
            $msg .= ' They will be asked to change it on next login.';
        }

        $redirect = back()->with('success', $msg);
        if ($isRandom && (! $sendEmail || ! $emailSent)) {
            $redirect->with('generated_password', $plainPassword);
        }

        return $redirect;
    }

    public function destroy($id)
    {
        $member = self::staff()->findOrFail($id);
        if ($reason = $this->refusal($member, losesAdmin: true)) {
            return back()->with('error', $reason);
        }

        $member->delete();
        DB::table('sessions')->where('user_id', $member->id)->delete();
        $this->log('deleted', $member, "Removed {$member->email}'s access.");

        return redirect()->route('users.index')->with('success', "{$member->name} no longer has access. You can restore them from Removed.");
    }

    public function restore($id)
    {
        $member = self::staff()->onlyTrashed()->findOrFail($id);
        if ($reason = $this->refusal($member, losesAdmin: false)) {
            return back()->with('error', $reason);
        }

        $member->restore();
        $this->log('restored', $member, "Restored {$member->email}'s access.");

        return redirect()->route('users.index')->with('success', "{$member->name} has access again.");
    }

    /**
     * Accounts with any role other than "user".
     * Super Admin accounts are completely hidden from regular admins and staff.
     */
    public static function staff(): Builder
    {
        $query = User::query()->whereHas('roles', fn ($query) => $query->where('name', '!=', 'user'));

        if (! systemControl()->isSuperAdmin(Auth::user())) {
            $query->whereDoesntHave('roles', fn ($query) => $query->where('name', 'superadmin'));
        }

        return $query;
    }

    private function inTab(Builder $query, string $tab): Builder
    {
        return match ($tab) {
            'removed' => $query->onlyTrashed(),
            'invited' => $query->whereNotNull('invited_at'),
            'suspended' => $query->where('is_blocked', true)->whereNull('invited_at'),
            default => $query->where('is_blocked', false)->whereNull('invited_at'),
        };
    }

    /**
     * Why the signed-in person may not change this account, or null when they may.
     * $losesAdmin: the change would leave the account without admin rights or unable to sign in.
     */
    private function refusal(User $member, bool $losesAdmin = true): ?string
    {
        if ($member->is(Auth::user())) {
            return 'You cannot change your own access. Ask another admin.';
        }

        $actorIsSuper = systemControl()->isSuperAdmin(Auth::user());

        if ($member->hasRole('superadmin')) {
            if (! $actorIsSuper) {
                return 'Only a Super Admin can manage Super Admin accounts.';
            }

            if ($losesAdmin && ! $member->is_blocked && ! $member->trashed()) {
                $otherSupers = User::role('superadmin')
                    ->where('is_blocked', false)
                    ->whereNull('invited_at')
                    ->whereKeyNot($member->id)
                    ->count();
                if ($otherSupers === 0) {
                    return 'The platform needs at least one active Super Admin.';
                }
            }

            return null;
        }

        $isAdmin = $member->hasRole('admin');
        if ($isAdmin && ! $actorIsSuper && ! Auth::user()->hasRole('admin')) {
            return 'Only an admin can change another admin.';
        }

        if ($isAdmin && $losesAdmin && ! $member->is_blocked && ! $member->trashed()) {
            $otherAdmins = User::role('admin')->where('is_blocked', false)->whereNull('invited_at')->whereKeyNot($member->id)->count();
            if ($otherAdmins === 0) {
                return 'The store needs at least one active admin.';
            }
        }

        return null;
    }

    private function roleFromRequest(StaffRequest $request): Role
    {
        return $this->assignableRoles()->firstWhere('name', $request->validated('role'));
    }

    /**
     * Roles staff can be given: never "user", "superadmin" only by a Super Admin, and "admin" only by an admin or Super Admin.
     */
    private function assignableRoles(bool $withAdmin = false)
    {
        $actorIsSuper = systemControl()->isSuperAdmin(Auth::user());
        $query = Role::where('name', '!=', 'user');

        if (! $actorIsSuper) {
            $query->where('name', '!=', 'superadmin');
        }

        $roles = $query->orderBy('name')->get();

        return $withAdmin || $actorIsSuper || Auth::user()?->hasRole('admin')
            ? $roles
            : $roles->where('name', '!=', 'admin')->values();
    }

    private function adminRole(): ?Role
    {
        return Role::where('name', 'admin')->first();
    }

    private function sendInvitation(User $member): void
    {
        $token = Password::broker('invites')->createToken($member);
        $url = route('password.reset', ['token' => $token, 'email' => $member->email, 'invite' => 1]);

        Mail::to($member->email)->send(new StaffInvitation(
            $member,
            $url,
            ucfirst($member->roles->first()?->name ?? $member->getRoleNames()->first() ?? 'staff'),
            Auth::user()?->name,
        ));
    }

    private function log(string $action, User $member, string $description): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'model' => 'User',
            'model_id' => $member->id,
            'description' => $description,
        ]);
    }
}
