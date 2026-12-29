<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Spatie\Permission\Models\Role;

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
        ])->validate();

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
        ]);

        $this->provisionWorkspaceAccess($user);

        return $user;
    }

    /**
     * Assign the default Spatie role and attach a default workspace team.
     */
    private function provisionWorkspaceAccess(User $user): void
    {
        $defaultRole = Role::query()->where('name', 'member')->first();

        if ($defaultRole !== null) {
            $user->assignRole($defaultRole);
        }

        $defaultTeam = Team::query()->orderBy('id')->first();

        if ($defaultTeam !== null) {
            $user->teams()->syncWithoutDetaching([$defaultTeam->getKey()]);
        }
    }
}
