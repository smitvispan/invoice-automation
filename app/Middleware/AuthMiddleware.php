<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Auth;
use App\Helpers\View;

class AuthMiddleware
{
    public function handle(): void
    {
        if (!Auth::check() || Auth::user() === null) {
            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
                View::json(['success' => false, 'message' => 'Authentication required.'], 401);
            }
            View::flash('warning', 'Please sign in to continue.');
            redirect('/login');
        }
    }
}
