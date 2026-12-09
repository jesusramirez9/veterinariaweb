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

        $modulos = collect(config('clinica.menu'))->flatten(1)->pluck('id');
        $modulos->each(fn ($id) => Permission::findOrCreate('ver-'.$id));

        foreach (config('clinica.roles') as $rol => $permitidos) {
            Role::findOrCreate($rol)->syncPermissions(collect($permitidos)->map(fn ($id) => 'ver-'.$id));
        }
    }
}
