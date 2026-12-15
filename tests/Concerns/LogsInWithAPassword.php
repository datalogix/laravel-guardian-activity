<?php

namespace Datalogix\GuardianActivity\Tests\Concerns;

use Datalogix\Guardian\Actions\Login;
use Datalogix\Guardian\Testing\Fixtures\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

trait LogsInWithAPassword
{
    /**
     * A new user whose password is `secret123`, after a login with the given password.
     */
    protected function login(string $password = 'secret123'): User
    {
        $user = $this->createUser(['password' => Hash::make('secret123')]);

        try {
            app(Login::class)(['identifier' => $user->email, 'password' => $password]);
        } catch (ValidationException) {
            // A wrong password is what some tests are about.
        }

        return $user;
    }
}
