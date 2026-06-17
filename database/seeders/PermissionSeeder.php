<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class PermissionSeeder extends Seeder
{
    public function run()
    {
        $permissions = [
            'bookings.view',
            'bookings.own',
            'orders.view',

            'lab.users.manage',
            'lab.bookings.manage',
            'lab.services.manage',
            'lab.orders.manage',

            'labs.view',
            'labs.create',
            'labs.edit',
            'labs.delete',

            'rfid.scan',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        // Roles
        $superAdmin = Role::firstOrCreate(['name' => 'super_admin']);
        $labAdmin   = Role::firstOrCreate(['name' => 'lab_admin']);
        $user       = Role::firstOrCreate(['name' => 'user']);

        // Assign permissions
        $superAdmin->givePermissionTo(Permission::all());

$labAdmin->givePermissionTo([
    'labs.view',
    'lab.users.manage',
    'lab.bookings.manage',
    'lab.services.manage',
    'lab.orders.manage',
    'rfid.scan',
]);

$user->givePermissionTo([
    'bookings.view',
    'bookings.own',
    'orders.view',
]);
    }
}
