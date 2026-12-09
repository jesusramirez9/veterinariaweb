<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user (cliente del portal).
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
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

        // La contraseña se hashea con el cast 'hashed' del modelo.
        return User::create([
            'name' => $input['name'],
            'document' => $input['document'],
            'phone' => $input['phone'],
            'email' => $input['email'],
            'marketing_opt_in' => (bool) ($input['marketing'] ?? false),
            'password' => $input['password'],
        ]);
    }
}
