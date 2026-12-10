<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Database;
use App\Models\Contact;
use App\Models\Subscriber;

final class FormController extends BaseController
{
    public function contact(): void
    {
        $this->view('contact', [
            'pageTitle' => 'Contact the newsroom — ' . site_name(),
            'metaDescription' => 'Send a news tip, correction or feedback to ' . site_name() . '.',
            'canonical' => url('contact'),
            'bodyClass' => 'contact-page',
        ]);
    }

    public function sendContact(): void
    {
        Csrf::require();
        if (input('website') !== '') {
            redirect('/contact?sent=1');
        }
        $name = input('name');
        $email = input('email');
        $subject = input('subject');
        $message = input('message');
        $errors = [];
        if (mb_strlen($name) < 2) {
            $errors[] = 'Please enter your name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email.';
        }
        if (mb_strlen($subject) < 3) {
            $errors[] = 'Please add a subject.';
        }
        if (mb_strlen($message) < 10) {
            $errors[] = 'Please write a message (at least 10 characters).';
        }

        $recent = Database::pdo()->prepare('SELECT COUNT(*) FROM contact_messages WHERE ip_hash = ? AND created_at >= ?');
        $recent->execute([\App\Core\Security::hashIp(), gmdate('Y-m-d H:i:s', time() - 1800)]);
        if ((int) $recent->fetchColumn() >= 3) {
            $errors[] = 'You have sent several messages recently. Please try again later.';
        }

        if ($errors) {
            remember_old(['name' => $name, 'email' => $email, 'subject' => $subject, 'message' => $message]);
            flash('error', implode(' ', $errors));
            redirect('/contact');
        }

        Contact::create($name, $email, $subject, $message);
        clear_old();
        flash('success', 'Thank you — your message has reached the newsroom.');
        redirect('/contact?sent=1');
    }

    public function subscribe(): void
    {
        Csrf::require();
        $email = input('email');
        $name = input('name');
        if (input('website') !== '') {
            flash('success', 'You are subscribed.');
            back('/');
        }
        try {
            $result = Subscriber::subscribe($email, $name);
            flash('success', 'You are on the list. You can unsubscribe at any time.');
            if (!empty($result['token'])) {
                $_SESSION['_subscriber_token'] = $result['token'];
            }
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        back('/');
    }

    public function unsubscribe(): void
    {
        $token = (string) ($_GET['token'] ?? '');
        $ok = Subscriber::unsubscribe($token);
        $this->view('message', [
            'pageTitle' => 'Newsletter — ' . site_name(),
            'canonical' => url('unsubscribe'),
            'bodyClass' => 'message-page',
            'heading' => $ok ? 'You are unsubscribed' : 'This link is not valid',
            'message' => $ok
                ? 'You will no longer receive the newsletter. Changed your mind? You can subscribe again from the footer.'
                : 'The unsubscribe link may have expired or already been used.',
        ]);
    }
}
