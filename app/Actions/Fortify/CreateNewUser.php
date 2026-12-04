<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'school_level' => ['required', 'string', Rule::in(User::SCHOOL_LEVELS)],
            'school_name' => ['nullable', 'string', 'max:120'],
            'terms' => 'sometimes|accepted',
            'profile_picture' => 'nullable|image|max:2048',
        ])->validate();

        $picture = isset($input['profile_picture']) && $input['profile_picture'] instanceof \Illuminate\Http\UploadedFile
            ? $input['profile_picture']->store('avatars', 'public')
            : null;

        return DB::transaction(function () use ($input, $picture) {
            return User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
                'school_level' => $input['school_level'],
                'school_name' => filled($input['school_name'] ?? null) ? trim((string) $input['school_name']) : null,
                'profile_picture' => $picture,
            ]);
        });
    }
}
