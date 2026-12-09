<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * Validate and update the given user's profile information.
     *
     * @param  array<string, string|null>  $input
     *
     * @throws ValidationException
     */
    public function update(User $user, array $input): void
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
        ])->validateWithBag('updateProfileInformation');

        $data = collect($input)->only(['name', 'email', 'phone', 'address'])->all();

        // User implementa MustVerifyEmail: un correo nuevo debe verificarse otra vez.
        if ($input['email'] !== $user->email) {
            $this->updateVerifiedUser($user, $data);

            return;
        }

        $user->forceFill($data)->save();
    }

    /**
     * Update the given verified user's profile information.
     *
     * @param  array<string, string|null>  $data
     */
    protected function updateVerifiedUser(User $user, array $data): void
    {
        $user->forceFill([...$data, 'email_verified_at' => null])->save();

        $user->sendEmailVerificationNotification();
    }
}
