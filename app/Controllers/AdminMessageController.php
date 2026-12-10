<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Csrf;
use App\Models\Contact;

final class AdminMessageController extends BaseController
{
    public function index(): void
    {
        Auth::requirePermission('messages');
        $result = Contact::paginate(query_int('page'), 25);
        $this->adminView('admin/messages/index', [
            'pageTitle' => 'Inbox',
            'items' => $result['items'],
            'pager' => $result['pager'],
            'newCount' => Contact::newCount(),
        ]);
    }

    public function status(int $id): void
    {
        Auth::requirePermission('messages');
        Csrf::require();
        $status = input('status');
        Contact::setStatus($id, $status);
        Audit::log('message.status', 'contact', $id, ['status' => $status]);
        flash('success', 'Message updated.');
        back('/admin/messages');
    }

    public function delete(int $id): void
    {
        Auth::requirePermission('messages');
        Csrf::require();
        Contact::delete($id);
        Audit::log('message.delete', 'contact', $id);
        flash('success', 'Message deleted.');
        redirect('/admin/messages');
    }
}
