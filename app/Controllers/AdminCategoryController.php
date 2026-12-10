<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Models\Category;

final class AdminCategoryController extends BaseController
{
    public function index(): void
    {
        Auth::requirePermission('content');
        $this->adminView('admin/categories/index', [
            'pageTitle' => 'Sections',
            'items' => Category::all(true),
        ]);
    }

    public function save(): void
    {
        Auth::requirePermission('content');
        Csrf::require();
        $id = (int) input('id');
        try {
            $saved = Category::save([
                'name' => input('name'),
                'slug' => input('slug'),
                'description' => input('description'),
                'color' => input('color', '#9e1b32'),
                'sort_order' => (int) input('sort_order'),
            ], $id ?: null);
            Audit::log($id ? 'category.update' : 'category.create', 'category', $saved, ['name' => input('name')]);
            flash('success', $id ? 'Section updated.' : 'Section created.');
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('/admin/categories');
    }

    public function delete(int $id): void
    {
        Auth::requirePermission('content');
        Csrf::require();
        $category = Category::find($id);
        if (!$category) {
            $this->notFound();
        }
        $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM posts WHERE category_id = ?');
        $stmt->execute([$id]);
        if ((int) $stmt->fetchColumn() > 0) {
            flash('error', 'Move the stories in this section somewhere else before deleting it.');
            redirect('/admin/categories');
        }
        Category::delete($id);
        Audit::log('category.delete', 'category', $id, ['name' => $category['name']]);
        flash('success', 'Section deleted.');
        redirect('/admin/categories');
    }
}
