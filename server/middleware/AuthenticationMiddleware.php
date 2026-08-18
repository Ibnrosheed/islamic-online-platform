<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Jwt;
use App\Core\Request;
use App\Exceptions\ForbiddenException;
use App\Exceptions\UnauthorizedException;
use App\Repositories\UserRepository;

class AuthenticationMiddleware implements MiddlewareInterface
{
    private static ?array $authenticatedUser = null;
    private UserRepository $userRepo;

    public function __construct(?UserRepository $userRepo = null)
    {
        $this->userRepo = $userRepo ?? new UserRepository();
    }

    public function process(Request $request): void
    {
        $token = $request->getBearerToken();

        if (!$token) {
            throw new UnauthorizedException('Authentication token required. Please provide a Bearer token in the Authorization header.');
        }

        // Verify JWT signature and expiration
        $payload = Jwt::verify($token);

        $userId = $payload['sub'] ?? null;
        if (!$userId) {
            throw new UnauthorizedException('Invalid token subject.');
        }

        // Resolve user record from database
        $user = $this->userRepo->findByIdWithRole($userId);
        if (!$user) {
            throw new UnauthorizedException('Authenticated user account no longer exists.');
        }

        if ($user['status'] === 'SUSPENDED') {
            throw new ForbiddenException('Your account has been suspended.');
        }

        if ($user['status'] === 'INACTIVE') {
            throw new ForbiddenException('Your account is currently inactive.');
        }

        self::$authenticatedUser = $user;
        $request->setRouteParams(array_merge($request->getRouteParams(), [
            'auth_user_id' => $user['id'],
            'auth_user' => $user,
            'auth_role' => $user['role_name']
        ]));
    }

    public static function getUser(): ?array
    {
        return self::$authenticatedUser;
    }

    public static function getUserId(): ?int
    {
        return self::$authenticatedUser ? (int) self::$authenticatedUser['id'] : null;
    }

    public static function getRole(): ?string
    {
        return self::$authenticatedUser ? (string) self::$authenticatedUser['role_name'] : null;
    }
}
