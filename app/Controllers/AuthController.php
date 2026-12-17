<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\Session;
use App\Models\User;

/**
 * Sign-in, registration, sign-out and password change (UR-1, FR-1.1 to FR-1.7).
 * Owner: Ahmed Mohamed Moheb.
 */
final class AuthController extends Controller
{
    public function home(): void
    {
        $this->redirect(Auth::check() ? '/dashboard' : '/login');
    }

    public function showLogin(): void
    {
        $this->render('auth/login', ['title' => 'Sign in'], 'layouts/auth');
    }

    public function login(): void
    {
        $data = $this->request->all();
        // FR-1.4: a valid email and a non-empty password are required
        $this->validate($data, ['email' => 'required|email', 'password' => 'required'], '/login');

        $result = $this->app->authService()->attempt((string) $data['email'], (string) $data['password'], $this->request->ip());
        if (!$result->succeeded()) {
            Session::set('_old_input', ['email' => trim((string) $data['email'])]);
            Flash::set('error', $result->message());
            $this->redirect('/login');
        }

        Auth::login($result->user);
        Flash::set('success', 'Welcome back, ' . $result->user->firstName() . '!');
        $this->redirect($this->intendedPath());
    }

    public function showRegister(): void
    {
        $this->render('auth/register', [
            'title'          => 'Create account',
            'roles'          => User::PUBLIC_ROLES,
            'registrationOn' => $this->registrationAllowed(),
            'brandTitle'     => "Join your team's bug tracking workspace.",
            'brandText'      => 'Create an account as a developer, tester or project manager. Administrators are assigned by an existing admin.',
        ], 'layouts/auth');
    }

    public function register(): void
    {
        // FR-1.3: the server refuses too, not only the disabled form
        if (!$this->registrationAllowed()) {
            Flash::set('error', 'Public registration is disabled. Please ask an administrator for an account.');
            $this->redirect('/register');
        }

        // Table 7 (registration form validation)
        $data = $this->validate($this->request->all(), [
            'name'                  => 'required|min:3|max:60',
            'email'                 => 'required|email|max:190|unique:users,email',
            'role'                  => 'required|in:' . implode(',', User::PUBLIC_ROLES),
            'password'              => 'required|password',
            'password_confirmation' => 'required|matches:password',
        ], '/register', ['name' => 'Full name', 'password_confirmation' => 'Password confirmation']);

        $user = $this->app->authService()->register($data);
        Auth::login($user);
        Flash::set('success', 'Your account was created. Welcome to ' . $this->app->settings()->all()['app_name'] . '!');
        $this->redirect('/dashboard'); // FR-1.5
    }

    public function logout(): void
    {
        Auth::logout();     // destroys the session and its cookie (FR-1.6)
        Session::start(0);  // fresh session just to carry the goodbye message
        Flash::set('success', 'You have been signed out.');
        $this->redirect('/login');
    }

    public function changePassword(): void
    {
        $data = $this->validate($this->request->all(), [
            'current_password'          => 'required',
            'new_password'              => 'required|password',
            'new_password_confirmation' => 'required|matches:new_password',
        ], '/settings#security', ['new_password_confirmation' => 'Password confirmation']);

        $error = $this->app->authService()->changePassword($this->user(), $data['current_password'], $data['new_password']);
        if ($error !== null) {
            $this->failValidation(['current_password' => $error], [], '/settings#security', $error);
        }
        Session::regenerate();
        Flash::set('success', 'Your password was changed.');
        $this->redirect('/settings#security');
    }

    private function registrationAllowed(): bool
    {
        return $this->app->settings()->all()['allow_registration'] === '1';
    }

    /**
     * Where to go after login: the page the user originally asked for, but ONLY if it is a
     * path inside this app (prevents open redirects such as "//evil.com").
     */
    private function intendedPath(): string
    {
        $path = (string) Session::pull('_intended', '/dashboard');
        $isInternal = str_starts_with($path, '/') && !str_starts_with($path, '//') && !str_contains($path, '\\');
        return $isInternal ? $path : '/dashboard';
    }
}
