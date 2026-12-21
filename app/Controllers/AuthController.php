<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Agents\CommunicationAgent;
use App\Helpers\Auth;
use App\Helpers\Database;
use App\Helpers\DateHelper;
use App\Helpers\View;
use PDO;

class AuthController
{
    public function loginForm(): void
    {
        if (Auth::check()) {
            redirect('/dashboard');
        }
        View::render('auth.login', ['title' => 'Sign In'], 'auth');
    }

    public function login(): void
    {
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        $res = Auth::attempt($email, $password);
        if (!$res['success']) {
            View::flash('danger', $res['message']);
            redirect('/login');
        }

        View::flash('success', 'Welcome back, ' . $res['user']['name'] . '!');
        redirect('/dashboard');
    }

    public function logout(): void
    {
        Auth::logout(false);
        View::flash('info', 'You have been signed out securely.');
        redirect('/login');
    }

    public function forgotForm(): void
    {
        View::render('auth.forgot', ['title' => 'Forgot Password'], 'auth');
    }

    public function sendReset(): void
    {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id, name, email FROM users WHERE email = ? AND status = "active" LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $expires = gmdate('Y-m-d H:i:s', time() + 3600);
            $pdo->prepare('UPDATE users SET reset_token_hash = ?, reset_token_expires_at = ? WHERE id = ?')
                ->execute([$tokenHash, $expires, $user['id']]);

            $resetUrl = base_url('reset-password?token=' . urlencode($token) . '&email=' . urlencode($email));
            $smtp = $pdo->query('SELECT * FROM smtp_settings WHERE is_active = 1 LIMIT 1')->fetch(PDO::FETCH_ASSOC);
            if ($smtp) {
                (new CommunicationAgent())->sendViaSmtp(
                    $smtp,
                    $user['email'],
                    $user['name'],
                    'InvoiceFlow AI Password Reset',
                    "Hello {$user['name']},\n\nReset your password using this link (valid for 1 hour):\n{$resetUrl}\n"
                );
            }
        }

        View::flash('info', 'If an active account matches that email, password reset instructions have been sent.');
        redirect('/login');
    }

    public function resetForm(): void
    {
        $token = (string)($_GET['token'] ?? '');
        $email = (string)($_GET['email'] ?? '');
        View::render('auth.reset', ['title' => 'Reset Password', 'token' => $token, 'email' => $email], 'auth');
    }

    public function resetPassword(): void
    {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $token = (string)($_POST['token'] ?? '');
        $password = (string)($_POST['password'] ?? '');

        if (strlen($password) < 8) {
            View::flash('danger', 'Password must be at least 8 characters.');
            redirect('/reset-password?token=' . urlencode($token) . '&email=' . urlencode($email));
        }

        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id, reset_token_hash, reset_token_expires_at FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            !$user ||
            empty($user['reset_token_hash']) ||
            strtotime((string)$user['reset_token_expires_at']) < time() ||
            !hash_equals((string)$user['reset_token_hash'], hash('sha256', $token))
        ) {
            View::flash('danger', 'Invalid or expired reset token.');
            redirect('/login');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE users SET password_hash = ?, reset_token_hash = NULL, reset_token_expires_at = NULL, failed_attempts = 0, locked_until = NULL, updated_at = ? WHERE id = ?')
            ->execute([$hash, DateHelper::nowUtc(), $user['id']]);

        View::flash('success', 'Password updated successfully. You may now sign in.');
        redirect('/login');
    }
}
