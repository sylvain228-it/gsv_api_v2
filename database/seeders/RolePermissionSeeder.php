<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Client;
use App\Models\Famille;
use App\Models\Supplyer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminGuard = 'web';

        // 1. Définir toutes les permissions
        $permissions = [
            'users' => ['view', 'create', 'edit', 'delete'],
            'clients' => ['view', 'create', 'edit', 'delete', 'export'],
            'supplyers' => ['view', 'create', 'edit', 'delete'],
            'familles' => ['view', 'create', 'edit', 'delete'],
            'categories' => ['view', 'create', 'edit', 'delete'],
            'products' => ['view', 'create', 'edit', 'delete', 'import', 'export'],
            'orders' => ['view', 'create', 'edit', 'cancel', 'complete', 'export'],
            'mouvements' => ['view', 'create', 'export', 'ajust'],
            'invoices' => ['view', 'create', 'edit', 'print', 'proforma.create', 'proforma.edit', 'proforma.delete', 'export', 'delete', 'empty'],
            'inventory' => ['view', 'create', 'edit', 'close', 'report', 'delete', 'export'],
            'inventory_details' => ['view', 'edit', 'ajust', 'export'],
            'roles' => ['view', 'edit'],
            'permissions' => ['view'],
            'data' => ['export', 'import', 'delete'],
        ];

        // 2. Créer toutes les permissions
        foreach ($permissions as $group => $actions) {
            foreach ($actions as $action) {
                $name = "$group.$action";
                // $name = $group === 'inventory_details' ? "$action inventory" : "$action $group";
                Permission::firstOrCreate(
                    ['name' => $name],
                    [
                        'guard_name' => $adminGuard,
                        'saved_code' => uniqid('perm_')
                    ]
                );
            }
        }

        // 3. Créer les rôles
        $roles = [
            'super-admin' => 'ALL', // toutes les permissions
            'staff' => [
                'clients.view',
                'clients.create',
                'clients.edit',
                'clients.delete',
                'clients.export',
                'familles.view',
                'categories.view',
                'products.view',
                'orders.view',
                'orders.create',
                'orders.edit',
                'orders.cancel',
                'invoices.view',
                'invoices.create',
                'invoices.print',
                'invoices.proforma.create',
                'invoices.proforma.edit',
                'invoices.proforma.delete',
            ],
            'cashier' => [
                'clients.view',
                'clients.create',
                'clients.edit',
                'clients.delete',
                'familles.view',
                'categories.view',
                'products.view',
                'orders.view',
                'orders.create',
                'orders.complete',
                'orders.edit',
                'orders.cancel',
                'invoices.view',
                'invoices.create',
                'invoices.print',
                'invoices.proforma.create',
                'invoices.proforma.edit',
                'invoices.proforma.delete',
            ],
        ];

        $allPermissions = Permission::where('guard_name', $adminGuard)->pluck('name')->toArray();

        foreach ($roles as $roleName => $perms) {
            $role = Role::firstOrCreate([
                'name' => $roleName
            ], [
                'guard_name' => $adminGuard,
                'saved_code' => uniqid('rol_')
            ]);

            $permissionsToAssign = $perms === 'ALL' ? $allPermissions : $perms;
            $role->syncPermissions($permissionsToAssign);
        }

        // 4. Créer un administrateur par défaut avec tous les rôles
        $admin = User::firstOrCreate(
            ['email' => 'admin@gmail.com', 'phone' => '93571279'],
            [
                'name' => 'Admin',
                'saved_code' => rand(1111, 9999) . now(),
                'status' => 'active',
                'password' => password_hash("adminadmin", PASSWORD_BCRYPT),
            ]
        );
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@gmail.com', 'phone' => '90071230'],
            [
                'name' => 'Batisseur',
                'saved_code' => rand(1111, 9999) . now(),
                'status' => 'active',
                'password' => password_hash("Meilleur123", PASSWORD_BCRYPT),
            ]
        );
        Supplyer::firstOrCreate(
            ['name' => 'Fournisseur par défaut'],
            [
                'phone' => '00000000',
                'saved_code' => rand(1111, 9999) . now(),
                'adresse' => 'Default Address',
            ]
        );
        Famille::firstOrCreate(
            ['name' => 'Famille par défaut'],
            ['saved_code' => rand(1111, 9999) . now()],
        );
        Category::firstOrCreate(
            ['name' => 'Catégorie par défaut'],
            ['saved_code' => rand(1111, 9999) . now(), 'user_id' => $superAdmin->id]
        );
        // default client
        Client::firstOrCreate(
            ['id' => 1],
            [
                'name' => "INVITE",
                'phone' => '00000000',
                'email' => 'invite@gmail.com',
                'saved_code' => rand(1111, 9999) . now(),
                'adresse' => 'Default Address',
            ]
        );

        $admin->syncRoles(array_keys($roles)); // assigne tous les rôles définis
        $superAdmin->syncRoles(array_keys($roles)); // assigne tous les rôles définis
    }
}
