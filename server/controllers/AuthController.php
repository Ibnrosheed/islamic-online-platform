<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Middleware\AuthenticationMiddleware;
use App\Services\AuthService;

class AuthController extends Controller
{
    private AuthService $authService;

    public function __construct(?AuthService $authService = null)
    {
        $this->authService = $authService ?? new AuthService();
    }

    /**
     * POST /api/v1/auth/register
     */
    public function register(Request $request): void
    {
        $validated = $this->validate($request, [
            'first_name' => 'required|string|min:2|max:80',
            'last_name' => 'required|string|min:2|max:80',
            'email' => 'required|email|max:191',
            'phone' => 'string|max:30',
            'password' => 'required|string|min:8|max:100',
            'password_confirmation' => 'required|same:password'
        ], [
            'password_confirmation.same' => 'Password confirmation does not match the password.'
        ]);

        $result = $this->authService->register(
            $validated,
            $request->getClientIp(),
            $request->getUserAgent()
        );

        $this->created('Registration successful. Welcome to the Islamic Online Learning Platform!', $result);
    }

    /**
     * POST /api/v1/auth/login
     */
    public function login(Request $request): void
    {
        $validated = $this->validate($request, [
            'email' => 'required|email',
            'password' => 'required|string'
        ]);

        $result = $this->authService->login(
            $validated['email'],
            $validated['password'],
            $request->getClientIp(),
            $request->getUserAgent()
        );

        $this->success('Login successful.', $result);
    }

    /**
     * POST /api/v1/auth/refresh
     */
    public function refresh(Request $request): void
    {
        $validated = $this->validate($request, [
            'refreshToken' => 'required|string'
        ]);

        $result = $this->authService->refresh(
            $validated['refreshToken'],
            $request->getClientIp(),
            $request->getUserAgent()
        );

        $this->success('Token refreshed successfully.', $result);
    }

    /**
     * POST /api/v1/auth/logout
     */
    public function logout(Request $request): void
    {
        $refreshToken = $request->input('refreshToken');
        if ($refreshToken && is_string($refreshToken)) {
            $this->authService->logout($refreshToken);
        }

        $this->success('Successfully logged out.');
    }

    /**
     * GET /api/v1/auth/me
     * Protected by AuthenticationMiddleware
     */
    public function me(Request $request): void
    {
        $userId = $request->param('auth_user_id') ?? AuthenticationMiddleware::getUserId();
        $user = $this->authService->getMe($userId);

        $this->success('Current user profile retrieved.', ['user' => $user]);
    }

    /**
     * POST /api/v1/auth/change-password
     * Protected by AuthenticationMiddleware
     */
    public function changePassword(Request $request): void
    {
        $userId = $request->param('auth_user_id') ?? AuthenticationMiddleware::getUserId();

        $validated = $this->validate($request, [
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|max:100',
            'new_password_confirmation' => 'required|same:new_password'
        ], [
            'new_password_confirmation.same' => 'New password confirmation does not match.'
        ]);

        $this->authService->changePassword(
            $userId,
            $validated['current_password'],
            $validated['new_password']
        );

        $this->success('Password updated successfully. Please log in again with your new password.');
    }

    /**
     * POST /api/v1/auth/forgot-password
     */
    public function forgotPassword(Request $request): void
    {
        $validated = $this->validate($request, [
            'email' => 'required|email'
        ]);

        $result = $this->authService->forgotPassword(
            $validated['email'],
            $request->getClientIp()
        );

        $this->success($result['message'], $result);
    }

    /**
     * POST /api/v1/auth/reset-password
     */
    public function resetPassword(Request $request): void
    {
        $validated = $this->validate($request, [
            'token' => 'required|string',
            'password' => 'required|string|min:8|max:100',
            'password_confirmation' => 'required|same:password'
        ], [
            'password_confirmation.same' => 'Password confirmation does not match.'
        ]);

        $this->authService->resetPassword(
            $validated['token'],
            $validated['password']
        );

        $this->success('Your password has been successfully reset. You can now log in.');
    }

    /**
     * POST /api/v1/auth/verify-email
     */
    public function verifyEmail(Request $request): void
    {
        $validated = $this->validate($request, [
            'token' => 'required|string'
        ]);

        $this->authService->verifyEmail($validated['token']);

        $this->success('Email address verified successfully. Your account is fully active.');
    }

    /**
     * POST /api/v1/auth/resend-verification
     */
    public function resendVerification(Request $request): void
    {
        $validated = $this->validate($request, [
            'email' => 'required|email'
        ]);

        $result = $this->authService->resendVerification(
            $validated['email'],
            $request->getClientIp()
        );

        $this->success($result['message'], $result);
    }
}
