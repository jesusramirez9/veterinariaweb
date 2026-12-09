<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        /** @var array<string, list<array{id: string, label: string, page?: string}>> $menu */
        $menu = config()->array('clinica.menu');

        foreach (collect($menu)->flatten(1)->pluck('id') as $id) {
            Permission::findOrCreate('ver-'.$id);
        }

        /** @var array<string, list<string>> $roles */
        $roles = config()->array('clinica.roles');

        foreach ($roles as $rol => $permitidos) {
            Role::findOrCreate($rol)->syncPermissions(array_map(fn (string $id) => 'ver-'.$id, $permitidos));
        }
    }
}
