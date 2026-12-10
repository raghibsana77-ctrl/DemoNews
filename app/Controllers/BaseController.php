<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Models\Comment;
use App\Models\Contact;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;

abstract class BaseController
{
    protected function view(string $template, array $data = [], string $layout = 'public'): void
    {
        $data['navCategories'] = $data['navCategories'] ?? Category::menu();
        $data['footerPages'] = $data['footerPages'] ?? Page::footerPages();
        $data['breakingTicker'] = $data['breakingTicker'] ?? Post::breaking(5);
        $data['pageTitle'] = $data['pageTitle'] ?? site_name();
        $data['metaDescription'] = $data['metaDescription'] ?? setting('description');
        $data['canonical'] = $data['canonical'] ?? url(ltrim(\App\Core\Router::currentPath(), '/'));
        $data['bodyClass'] = $data['bodyClass'] ?? '';
        View::render($template, $data, $layout);
    }

    protected function adminView(string $template, array $data = []): void
    {
        $data['adminUser'] = $data['adminUser'] ?? \App\Core\Auth::user();
        $data['pendingCommentCount'] = Comment::counts()['pending'];
        $data['newMessageCount'] = Contact::newCount();
        $data['adminPath'] = \App\Core\Router::currentPath();
        View::render($template, $data, 'admin');
    }

    protected function notFound(string $message = 'That page could not be found.'): never
    {
        http_response_code(404);
        View::renderError(404, 'Page not found', $message);
    }
}
