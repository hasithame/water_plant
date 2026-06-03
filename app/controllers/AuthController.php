<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Middleware\GuestMiddleware;

class AuthController extends Controller
{
    public function showLogin(): void
    {
        (new GuestMiddleware())->handle();
        $this->view->render('auth/login', [
            'title' => 'Login',
        ], 'layouts/auth');
    }

    public function login(): void
    {
        (new GuestMiddleware())->handle();

        if (!$this->validateCsrf()) {
            flash('error', 'Invalid request. Please try again.');
            $this->redirect('/login');
        }

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            set_old_input(['email' => $email]);
            flash('error', 'Email and password are required.');
            $this->redirect('/login');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_old_input(['email' => $email]);
            flash('error', 'Please enter a valid email address.');
            $this->redirect('/login');
        }

        if (Auth::attempt($email, $password)) {
            $this->audit->log('auth', 'login', 'user', Auth::id(), null, ['email' => $email]);
            flash('success', 'Welcome back!');
            $this->redirect('/dashboard');
        }

        set_old_input(['email' => $email]);
        flash('error', 'Invalid email or password.');
        $this->redirect('/login');
    }

    public function logout(): void
    {
        if (Auth::check()) {
            $this->audit->log('auth', 'logout', 'user', Auth::id());
        }
        Auth::logout();
        flash('success', 'You have been logged out.');
        $this->redirect('/login');
    }
}
