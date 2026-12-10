<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Csrf;
use App\Models\Comment;

final class AdminCommentController extends BaseController
{
    public function index(): void
    {
        Auth::requirePermission('comments');
        $status = (string) ($_GET['status'] ?? 'all');
        $result = Comment::adminPaginate($status, query_int('page'), 25);
        $this->adminView('admin/comments/index', [
            'pageTitle' => 'Comments',
            'items' => $result['items'],
            'pager' => $result['pager'],
            'status' => $status,
            'counts' => Comment::counts(),
        ]);
    }

    public function status(int $id): void
    {
        Auth::requirePermission('comments');
        Csrf::require();
        $status = input('status');
        if (!in_array($status, ['approved', 'pending', 'spam'], true)) {
            flash('error', 'Unknown comment status.');
            redirect('/admin/comments');
        }
        Comment::setStatus($id, $status);
        Audit::log('comment.moderate', 'comment', $id, ['status' => $status]);
        flash('success', 'Comment marked as ' . $status . '.');
        back('/admin/comments');
    }

    public function delete(int $id): void
    {
        Auth::requirePermission('comments');
        Csrf::require();
        Comment::delete($id);
        Audit::log('comment.delete', 'comment', $id);
        flash('success', 'Comment deleted.');
        back('/admin/comments');
    }
}
