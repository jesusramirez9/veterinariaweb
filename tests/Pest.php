<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Los tests de Pest en Feature usan la base en memoria con los datos demo
| (DatabaseSeeder: roles, usuarios, mascotas y operación del día).
*/
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(fn () => $this->seed(DatabaseSeeder::class))
    ->in('Feature/Pest');

function usuario(string $email): User
{
    return User::where('email', $email)->firstOrFail();
}
