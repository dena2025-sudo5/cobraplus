<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * Update the given verified user's profile information.
     *
     * @param  array<string, mixed>  $input
     */
    public function update(User $user, array $input): void
    {
        // DEBUG: Log temporário para ver o que está chegando
        \Log::info('DEBUG PHOTO UPLOAD', [
            'input_keys' => array_keys($input),
            'photo_exists' => array_key_exists('photo', $input),
            'photo_isset' => isset($input['photo']),
            'photo_value' => $input['photo'] ?? 'NOT_SET',
            'photo_type' => isset($input['photo']) ? gettype($input['photo']) : 'NOT_SET',
            'photo_class' => isset($input['photo']) && is_object($input['photo']) ? get_class($input['photo']) : 'NOT_OBJECT'
        ]);

        // Limpar campo photo se for string vazia, 'undefined', ou null
        if (array_key_exists('photo', $input) && 
            (empty($input['photo']) || $input['photo'] === 'undefined' || $input['photo'] === null)) {
            unset($input['photo']);
        }

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'photo' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png',
                'max:1024'
            ],
        ])->validateWithBag('updateProfileInformation');

        if (isset($input['photo'])) {
            $user->updateProfilePhoto($input['photo']);
        }

        if ($input['email'] !== $user->email &&
            $user instanceof MustVerifyEmail) {
            $this->updateVerifiedUser($user, $input);
        } else {
            $user->forceFill([
                'name' => $input['name'],
                'email' => $input['email'],
            ])->save();
        }
    }

    /**
     * Update the given verified user's profile information.
     *
     * @param  array<string, string>  $input
     */
    protected function updateVerifiedUser(User $user, array $input): void
    {
        $user->forceFill([
            'name' => $input['name'],
            'email' => $input['email'],
            'email_verified_at' => null,
        ])->save();

        $user->sendEmailVerificationNotification();
    }
}
