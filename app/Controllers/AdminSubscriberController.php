<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Models\Subscriber;

final class AdminSubscriberController extends BaseController
{
    public function index(): void
    {
        Auth::requirePermission('subscribers');
        $result = Subscriber::paginate(query_int('page'), 30);
        $this->adminView('admin/subscribers/index', [
            'pageTitle' => 'Newsletter',
            'items' => $result['items'],
            'pager' => $result['pager'],
            'counts' => Subscriber::counts(),
        ]);
    }

    public function export(): void
    {
        Auth::requirePermission('subscribers');
        $rows = Subscriber::allForExport();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="bharatpulse-subscribers-' . gmdate('Y-m-d') . '.csv"');
        header('X-Content-Type-Options: nosniff');
        $out = fopen('php://output', 'wb');
        fputcsv($out, ['email', 'name', 'status', 'subscribed_at']);
        // Neutralise spreadsheet formula injection in subscriber-supplied values.
        $safe = static function (mixed $value): string {
            $cell = (string) $value;
            return $cell !== '' && in_array($cell[0], ['=', '+', '-', '@', "\t", "\r"], true)
                ? "'" . $cell
                : $cell;
        };
        foreach ($rows as $row) {
            fputcsv($out, [$safe($row['email']), $safe($row['name']), $safe($row['status']), $safe($row['created_at'])]);
        }
        fclose($out);
        exit;
    }

    public function toggle(int $id): void
    {
        Auth::requirePermission('subscribers');
        Csrf::require();
        $stmt = Database::pdo()->prepare('SELECT * FROM subscribers WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $subscriber = $stmt->fetch();
        if (!$subscriber) {
            $this->notFound();
        }
        $status = $subscriber['status'] === 'active' ? 'unsubscribed' : 'active';
        Database::pdo()->prepare('UPDATE subscribers SET status = ? WHERE id = ?')->execute([$status, $id]);
        Audit::log('subscriber.status', 'subscriber', $id, ['status' => $status]);
        flash('success', 'Subscriber marked as ' . $status . '.');
        redirect('/admin/subscribers');
    }

    public function delete(int $id): void
    {
        Auth::requirePermission('subscribers');
        Csrf::require();
        Subscriber::delete($id);
        Audit::log('subscriber.delete', 'subscriber', $id);
        flash('success', 'Subscriber removed.');
        redirect('/admin/subscribers');
    }
}
