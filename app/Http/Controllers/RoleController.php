<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function index(Request $req)
    {
        $isSuper = systemControl()->isSuperAdmin(Auth::user());
        $modules = Permissions::$modules;
        if (! $isSuper) {
            unset($modules['superadmin_management']);
        }

        // Ensure all declared module & action permissions exist in DB so checkboxes always work.
        foreach ($modules as $moduleKey => $actions) {
            $modName = str_replace(' ', '_', strtolower($moduleKey));
            Permission::firstOrCreate(['name' => $modName, 'guard_name' => 'web']);
            foreach ($actions as $action) {
                Permission::firstOrCreate(['name' => "{$action}_{$modName}", 'guard_name' => 'web']);
            }
        }

        $roles = ($isSuper ? Role::query() : Role::where('name', '!=', 'superadmin'))
            ->with(['users:id,name,email', 'permissions:id,name'])
            ->orderBy('name')
            ->paginate(20)->withQueryString();

        $permissions = $isSuper
            ? Permission::all()
            : Permission::where('name', 'not like', '%superadmin%')->get();

        return view('roles.index', compact('roles', 'permissions', 'modules', 'isSuper'));
    }

    public function store(Request $req)
    {
        $validated = $req->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $name = trim($validated['name']);
        if (strtolower($name) === 'superadmin') {
            return redirect()->route('roles.index')->with('danger', 'The superadmin role is reserved.');
        }

        $existingRole = Role::whereRaw('LOWER(name) = ?', [strtolower($name)])
            ->where('guard_name', 'web')
            ->first();

        if ($existingRole) {
            return redirect()->route('roles.index')->with('danger', 'The role already exists!');
        }

        $role = Role::create(['name' => $name, 'guard_name' => 'web']);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'created',
            'description' => "Role '{$role->name}' has been created.",
            'model' => 'Role',
            'model_id' => $role->id,
        ]);

        return redirect()->route('roles.index')->with('success', "Role '{$role->name}' created successfully!");
    }

    public function updatePermissions(Request $request, $roleId)
    {
        $role = Role::findOrFail($roleId);
        $actor = Auth::user();
        $isSuper = systemControl()->isSuperAdmin($actor);

        if ($role->name === 'superadmin' && ! $isSuper) {
            abort(403, 'You cannot modify Super Admin permissions.');
        }

        if ($role->name === 'admin' && ! $isSuper && ! $actor->hasRole('admin')) {
            abort(403, 'Only an admin or Super Admin can modify admin permissions.');
        }

        if ($actor->hasRole($role->name) && ! ($isSuper && $role->name !== 'superadmin')) {
            return redirect()->route('roles.index')->with('warning', 'You cannot modify permissions for your own role.');
        }

        // Build allow-list of valid permission names from Permissions::$modules.
        $allowedModules = Permissions::$modules;
        if (! $isSuper) {
            unset($allowedModules['superadmin_management']);
        }

        $validMap = []; // permName => parentModuleName
        foreach ($allowedModules as $moduleKey => $actions) {
            $modName = str_replace(' ', '_', strtolower($moduleKey));
            $validMap[$modName] = $modName;
            foreach ($actions as $action) {
                $validMap["{$action}_{$modName}"] = $modName;
            }
        }

        $requestedNames = array_map('strval', (array) $request->input('permission_names', []));
        $resolvedNames = [];

        foreach ($requestedNames as $name) {
            if (! $isSuper && str_contains($name, 'superadmin')) {
                continue;
            }
            if (array_key_exists($name, $validMap)) {
                $resolvedNames[$name] = true;
                // Automatically grant parent module permission when any child action is granted.
                $resolvedNames[$validMap[$name]] = true;
            }
        }

        $permissionModels = [];
        foreach (array_keys($resolvedNames) as $permName) {
            $permissionModels[] = Permission::firstOrCreate([
                'name' => $permName,
                'guard_name' => 'web',
            ]);
        }

        $role->syncPermissions($permissionModels);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'updated',
            'description' => "Updated permissions for role '{$role->name}' (" . count($permissionModels) . ' permissions).',
            'model' => 'Role',
            'model_id' => $role->id,
        ]);

        return redirect()->route('roles.index')->with('success', "Permissions updated for {$role->name} (" . count($permissionModels) . ' active).');
    }
}
