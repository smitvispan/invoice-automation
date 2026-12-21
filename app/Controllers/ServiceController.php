<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Database;
use App\Helpers\DateHelper;
use App\Helpers\Money;
use App\Helpers\View;
use PDO;

class ServiceController
{
    public function index(): void
    {
        $pdo = Database::getInstance();
        $services = $pdo->query('SELECT * FROM services ORDER BY is_active DESC, name ASC')->fetchAll(PDO::FETCH_ASSOC);
        View::render('services.index', ['title' => 'Services Catalog', 'services' => $services]);
    }

    public function store(): void
    {
        $pdo = Database::getInstance();
        $now = DateHelper::nowUtc();
        $pdo->prepare('INSERT INTO services (name, description, hsn_sac_code, default_unit_price, default_gst_rate, unit, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?)')
            ->execute([
                trim((string)$_POST['name']),
                trim((string)($_POST['description'] ?? '')),
                trim((string)($_POST['hsn_sac_code'] ?? '')),
                Money::round((float)($_POST['default_unit_price'] ?? 0)),
                Money::round((float)($_POST['default_gst_rate'] ?? 18)),
                trim((string)($_POST['unit'] ?? 'Unit')),
                $now,
                $now,
            ]);
        View::flash('success', 'Service added.');
        redirect('/services');
    }

    public function update(string $id): void
    {
        $pdo = Database::getInstance();
        $pdo->prepare('UPDATE services SET name = ?, description = ?, hsn_sac_code = ?, default_unit_price = ?, default_gst_rate = ?, unit = ?, updated_at = ? WHERE id = ?')
            ->execute([
                trim((string)$_POST['name']),
                trim((string)($_POST['description'] ?? '')),
                trim((string)($_POST['hsn_sac_code'] ?? '')),
                Money::round((float)($_POST['default_unit_price'] ?? 0)),
                Money::round((float)($_POST['default_gst_rate'] ?? 18)),
                trim((string)($_POST['unit'] ?? 'Unit')),
                DateHelper::nowUtc(),
                (int)$id,
            ]);
        View::flash('success', 'Service updated.');
        redirect('/services');
    }

    public function toggle(string $id): void
    {
        $pdo = Database::getInstance();
        $pdo->prepare('UPDATE services SET is_active = 1 - is_active, updated_at = ? WHERE id = ?')->execute([DateHelper::nowUtc(), (int)$id]);
        redirect('/services');
    }
}
