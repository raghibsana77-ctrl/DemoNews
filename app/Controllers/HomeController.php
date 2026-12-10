<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Category;
use App\Models\Post;

final class HomeController extends BaseController
{
    public function index(): void
    {
        $breaking = Post::breaking(6);
        $featured = Post::featured(4);
        $latest = Post::latest(14);
        $videos = Post::latest(4, 'video');
        $audio = Post::latest(3, 'audio');
        $epaper = Post::latest(3, 'pdf');
        $photos = Post::latest(3, 'photo');
        $trending = Post::trending(5);

        $heroPool = [];
        foreach (array_merge($featured, $latest) as $post) {
            $heroPool[(int) $post['id']] = $post;
            if (count($heroPool) >= 7) {
                break;
            }
        }
        $hero = array_slice(array_values($heroPool), 0, 3);
        $heroIds = array_map(static fn ($p) => (int) $p['id'], $hero);

        $rest = array_values(array_filter($heroPool, static fn ($p) => !in_array((int) $p['id'], $heroIds, true)));
        $topStories = array_slice($rest, 0, 6);
        $rail = array_slice($latest, 0, 5);

        $categories = Category::menu();
        $categoryBlocks = [];
        foreach (array_slice($categories, 0, 3) as $category) {
            $posts = Post::latest(3, null, (int) $category['id']);
            if ($posts) {
                $categoryBlocks[] = ['category' => $category, 'posts' => $posts];
            }
        }

        $this->view('home', [
            'pageTitle' => site_name() . ' — ' . site_tagline(),
            'metaDescription' => setting('description'),
            'bodyClass' => 'home',
            'breaking' => $breaking,
            'hero' => $hero,
            'topStories' => $topStories,
            'rail' => $rail,
            'videos' => $videos,
            'audio' => $audio,
            'epaper' => $epaper,
            'photos' => $photos,
            'trending' => $trending,
            'categories' => $categories,
            'categoryBlocks' => $categoryBlocks,
        ]);
    }
}
