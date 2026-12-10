<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Sanitizer;
use App\Models\Page;

final class AdminPageController extends BaseController
{
    public function index(): void
    {
        Auth::requirePermission('pages');
        $this->adminView('admin/pages/index', [
            'pageTitle' => 'Pages',
            'items' => Page::all(),
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission('pages');
        $this->form(null);
    }

    public function edit(int $id): void
    {
        Auth::requirePermission('pages');
        $page = Page::find($id);
        if (!$page) {
            $this->notFound('That page does not exist.');
        }
        $this->form($page);
    }

    private function form(?array $page): void
    {
        $this->adminView('admin/pages/form', [
            'pageTitle' => $page ? 'Edit page' : 'New page',
            'item' => $page,
        ]);
    }

    public function save(): void
    {
        Auth::requirePermission('pages');
        Csrf::require();
        $id = (int) input('id');
        try {
            $pageId = Page::save([
                'title' => input('title'),
                'slug' => input('slug'),
                'content' => Sanitizer::clean((string) ($_POST['content'] ?? '')),
                'status' => input('status', 'published'),
                'meta_description' => input('meta_description'),
            ], $id ?: null);
            Audit::log($id ? 'page.update' : 'page.create', 'page', $pageId, ['title' => input('title')]);
            flash('success', $id ? 'Page updated.' : 'Page created.');
            redirect('/admin/pages/' . $pageId . '/edit');
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
            redirect($id ? '/admin/pages/' . $id . '/edit' : '/admin/pages/create');
        }
    }

    public function delete(int $id): void
    {
        Auth::requirePermission('pages');
        Csrf::require();
        $page = Page::find($id);
        if (!$page) {
            $this->notFound();
        }
        Page::delete($id);
        Audit::log('page.delete', 'page', $id, ['title' => $page['title']]);
        flash('success', 'Page deleted.');
        redirect('/admin/pages');
    }
}
