<?php

namespace App\Http\Controllers\AdminController;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use App\Http\Controllers\Controller;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::all();
        return view('admin.roles.index', compact('roles'));
    }

    public function create()
    {
        $permissions = Permission::all()->groupBy('module');
        return view('admin.roles.create', compact('permissions'));
    }

    public function store(Request $request)
    {
        // Validate input
        $request->validate([
            'name' => 'required|string|unique:roles,name',
            'permissions' => 'array|nullable',
        ]);

        DB::beginTransaction();
        try {
            // Create role
            $role = Role::create(['name' => $request->name]);

            // Assign permissions to role
            if ($request->has('permissions')) {
                $role->givePermissionTo($request->permissions);
            }

            DB::commit();
            return redirect()->route('admin.role.index')->with('success', 'Role created successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('admin.role.index')->with('error', 'Failed to create role: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        try {
            $role = Role::findOrFail($id);
            $permissions = Permission::all()->groupBy('module'); // Get all permissions grouped by module
            $rolePermissions = $role->permissions->pluck('id')->toArray(); // Get permissions already assigned to role
            return view('admin.roles.create', compact('role', 'permissions', 'rolePermissions'));
        } catch (\Exception $e) {
            return redirect()->route('admin.role.index')->with('error', 'Failed to load role: ' . $e->getMessage());
        }
    }

    public function update(Request $request)
    {
        // Validate input
        $request->validate([
            'name' => 'required|string|unique:roles,name,' . $request->id,
            'permissions' => 'array|nullable',
        ]);

        DB::beginTransaction();
        try {
            // Update role
            $role = Role::findOrFail($request->id);
            $role->name = $request->name;
            $role->save();

            // Sync permissions
            if ($request->has('permissions')) {
                $role->syncPermissions($request->permissions);
            }
            DB::commit();
            return redirect()->route('admin.role.index')->with('success', 'Role updated successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('admin.role.index')->with('error', 'Failed to update role: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $role = Role::findOrFail($id);
            $role->delete();
            return redirect()->route('admin.role.index')->with('success', 'Role deleted successfully!');
        } catch (\Exception $e) {
            return redirect()->route('admin.role.index')->with('error', 'Failed to delete role: ' . $e->getMessage());
        }
    }
}
