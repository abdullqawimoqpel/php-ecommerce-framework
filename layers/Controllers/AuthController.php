<?php

namespace Layers\Controllers;

use Core\Request;
use Core\Response;
use Core\Auth\Auth;

/**
 * Class AuthController
 * Purpose: Handles user authentication endpoints (register, login, logout, profile).
 * Problem it solves: Provides secure API endpoints for user identity management.
 * Internal working explanation: Validates credentials, delegates to Auth service,
 * and manages session-based authentication state.
 */
class AuthController extends BaseController
{
    /**
     * Register a new user.
     */
    public function register(Request $request): Response
    {
        $errors = $this->validate($request, [
            'name' => 'required|string|min:2|max:100',
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:8|max:128',
        ]);

        if (!empty($errors)) {
            return $this->jsonError('Validation failed.', 422, $errors);
        }

        try {
            $user = $this->auth->register($request->allInput());
            return $this->jsonSuccess($user, 'Registration successful.', 201);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        } catch (\RuntimeException $e) {
            return $this->jsonError($e->getMessage(), 409);
        }
    }

    /**
     * Login a user.
     */
    public function login(Request $request): Response
    {
        $errors = $this->validate($request, [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (!empty($errors)) {
            return $this->jsonError('Validation failed.', 422, $errors);
        }

        $email = $request->input('email');
        $password = $request->input('password');

        if ($this->auth->attempt($email, $password)) {
            return $this->jsonSuccess([
                'user' => $this->auth->user(),
                'csrf_token' => $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32)),
            ], 'Login successful.');
        }

        return $this->jsonError('Invalid credentials.', 401);
    }

    /**
     * Logout the current user.
     */
    public function logout(Request $request): Response
    {
        $this->auth->logout();
        return $this->jsonSuccess(null, 'Logged out successfully.');
    }

    /**
     * Get current user profile.
     */
    public function profile(Request $request): Response
    {
        $user = $this->auth->user();

        if (!$user) {
            return $this->jsonError('Not authenticated.', 401);
        }

        return $this->jsonSuccess($user);
    }
}
