<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Database;
use App\Models\Comment;
use App\Models\Post;

final class CommentController extends BaseController
{
    public function store(): void
    {
        Csrf::require();
        $postId = (int) input('post_id');

        if (input('website') !== '') {
            flash('success', 'Thanks — your comment was received.');
            redirect('/');
        }

        $stmt = Database::pdo()->prepare(
            "SELECT * FROM posts WHERE id = ? AND status IN ('published','scheduled') AND published_at <= ? LIMIT 1"
        );
        $stmt->execute([$postId, now()]);
        $post = $stmt->fetch();
        if (!$post || (int) $post['allow_comments'] !== 1 || setting('comments_enabled', '1') !== '1') {
            flash('error', 'Comments are closed for this story.');
            redirect('/');
        }

        $name = input('name');
        $email = input('email');
        $body = input('body');
        $parentId = (int) input('parent_id') ?: null;
        $errors = [];
        if (mb_strlen($name) < 2) {
            $errors[] = 'Please enter your name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (mb_strlen($body) < 3) {
            $errors[] = 'Please write a comment.';
        }
        if (mb_strlen($body) > 3000) {
            $errors[] = 'Comments are limited to 3,000 characters.';
        }

        $recent = Database::pdo()->prepare('SELECT COUNT(*) FROM comments WHERE ip_hash = ? AND created_at >= ?');
        $recent->execute([\App\Core\Security::hashIp(), gmdate('Y-m-d H:i:s', time() - 3600)]);
        if ((int) $recent->fetchColumn() >= 5) {
            $errors[] = 'Too many comments from this connection. Please try again later.';
        }

        if ($errors) {
            flash('error', implode(' ', $errors));
            redirect('story/' . $post['slug'] . '#comments');
        }

        Comment::create($postId, $parentId, $name, $email, $body);
        flash('success', 'Your comment is awaiting moderation. Thank you for joining the conversation.');
        redirect('story/' . $post['slug'] . '#comments');
    }
}
