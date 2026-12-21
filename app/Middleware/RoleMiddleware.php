<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Auth;
use App\Helpers\View;

class RoleMiddleware
{
    public function handle(string $permission): void
    {
        if (!Auth::hasPermission($permission)) {
            http_response_code(403);
            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
                View::json(['success' => false, 'message' => 'Forbidden: insufficient permissions.'], 403);
            }
            View::render('errors.403', ['title' => 'Access Denied'], 'app');
            exit;
        }
    }
}
