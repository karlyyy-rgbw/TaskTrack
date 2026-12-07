<?php

declare(strict_types=1);

namespace TaskTrack\Controllers;

use TaskTrack\Services\AuthService;
use TaskTrack\Services\RegistrationInput;
use TaskTrack\Support\LoginLimiter;
use TaskTrack\Support\Session;
use TaskTrack\Support\View;

final class AuthController
{
    public function __construct(private AuthService $auth, private LoginLimiter $limiter)
    {
    }

    public function loginForm(): void
    {
        $this->showLogin();
    }

    public function login(): void
    {
        $email = RegistrationInput::email($_POST['email'] ?? null);
        $retryAfter = $this->limiter->retryAfter($_SERVER['REMOTE_ADDR'] ?? 'local');
        if ($retryAfter > 0) {
            header('Retry-After: ' . $retryAfter);
            $this->showLogin($email, 'Too many login attempts. Try again in a few minutes.', 429);
            return;
        }

        $user = $this->auth->authenticate($email, $_POST['password'] ?? null);
        if ($user === null) {
            $this->showLogin($email, 'The email or password is incorrect.', 422);
            return;
        }

        Session::login($user);
        View::redirect('dashboard');
    }

    public function registrationForm(): void
    {
        $this->showRegistration(['name' => '', 'email' => ''], []);
    }

    public function register(): void
    {
        [$values, $errors] = RegistrationInput::validate($_POST);
        if ($errors === [] && !$this->auth->register($values, $_POST['password'])) {
            $errors['email'] = 'An account already uses this email address.';
        }
        if ($errors !== []) {
            $this->showRegistration($values, $errors, 422);
            return;
        }

        Session::flash('Your account is ready. Log in to get started.');
        View::redirect('login');
    }

    public function logout(): void
    {
        Session::logout();
        View::redirect('login');
    }

    private function showLogin(string $email = '', ?string $loginError = null, int $status = 200): void
    {
        View::render('auth/login', 'Log in', compact('email', 'loginError'), $status);
    }

    private function showRegistration(array $values, array $errors, int $status = 200): void
    {
        View::render('auth/register', 'Create an account', compact('values', 'errors'), $status);
    }
}
