<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'course'=>'nullable|string|max:120',
            'year_level'=>'nullable|string|max:20',
            'section'=>'nullable|string|max:30',
            'terms'=>'sometimes|accepted',
            'profile_picture'=>'nullable|image|max:2048',
        ])->validate();

        $picture = isset($input['profile_picture']) && $input['profile_picture'] instanceof \Illuminate\Http\UploadedFile
            ? $input['profile_picture']->store('avatars','public') : null;

        return DB::transaction(function () use ($input, $picture) {
            return User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
                'course' => $input['course'] ?? null,
                'year_level' => $input['year_level'] ?? null,
                'section' => $input['section'] ?? null,
                'profile_picture' => $picture,
            ]);
        });
    }
}
