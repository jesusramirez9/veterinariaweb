<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:120'],
            'document' => ['required', 'digits_between:8,12', Rule::unique(User::class)],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => $this->passwordRules(),
            'terms' => ['accepted'],
        ], [
            'terms.accepted' => 'Debes aceptar los términos y condiciones.',
        ])->validate();

        return User::create([
            'name' => $input['name'],
            'document' => $input['document'],
            'phone' => $input['phone'],
            'email' => $input['email'],
            'marketing_opt_in' => (bool) ($input['marketing'] ?? false),
            'password' => Hash::make($input['password']),
        ]);
    }
}
