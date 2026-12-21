<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\Database;
use App\Helpers\DateHelper;
use App\Helpers\View;
use PDO;

class UserController
{
    public function index(): void
    {
        $pdo = Database::getInstance();
        $users = $pdo->query('SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id ORDER BY u.id ASC')->fetchAll(PDO::FETCH_ASSOC);
        $roles = $pdo->query('SELECT * FROM roles ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
        View::render('users.index', ['title' => 'User Management', 'users' => $users, 'roles' => $roles]);
    }

    public function store(): void
    {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $roleId = (int)($_POST['role_id'] ?? 3);

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            View::flash('danger', 'Provide valid name, email, and password (min 8 chars).');
            redirect('/users');
        }

        $pdo = Database::getInstance();
        $now = DateHelper::nowUtc();
        $pdo->prepare('INSERT INTO users (role_id, name, email, password_hash, status, created_at, updated_at) VALUES (?, ?, ?, ?, "active", ?, ?)')
            ->execute([$roleId, $name, $email, password_hash($password, PASSWORD_DEFAULT), $now, $now]);

        Auth::audit('user.create', 'users', (int)$pdo->lastInsertId());
        View::flash('success', 'User created successfully.');
        redirect('/users');
    }

    public function toggle(string $id): void
    {
        $userId = (int)$id;
        if ($userId === Auth::id()) {
            View::flash('warning', 'You cannot deactivate your own account.');
            redirect('/users');
        }
        Database::getInstance()->prepare('UPDATE users SET status = IF(status = "active", "inactive", "active"), updated_at = ? WHERE id = ?')
            ->execute([DateHelper::nowUtc(), $userId]);
        redirect('/users');
    }
}
