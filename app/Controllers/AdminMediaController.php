<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Uploader;
use App\Models\Media;

final class AdminMediaController extends BaseController
{
    public function index(): void
    {
        Auth::requirePermission('media');
        $kind = (string) ($_GET['kind'] ?? 'all');
        $q = trim((string) ($_GET['q'] ?? ''));
        $result = Media::paginate($kind, $q, query_int('page'), 30);
        $this->adminView('admin/media/index', [
            'pageTitle' => 'Media library',
            'items' => $result['items'],
            'pager' => $result['pager'],
            'kind' => $kind,
            'q' => $q,
            'counts' => Media::counts(),
            'uploadMax' => Uploader::humanMax(),
            'chunkSize' => Uploader::chunkBytes(),
        ]);
    }

    public function picker(): void
    {
        Auth::requirePermission('media');
        $kind = (string) ($_GET['kind'] ?? 'all');
        $items = array_map(fn (array $media): array => $this->payload($media), Media::picker($kind));
        json_response(['ok' => true, 'items' => $items]);
    }

    public function upload(): void
    {
        $user = Auth::requirePermission('media');
        Csrf::require();
        try {
            if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
                throw new \RuntimeException('Choose a file to upload.');
            }
            $stored = Uploader::handleUploadedFile(
                $_FILES['file'],
                (int) $user['id'],
                input('alt_text'),
                input('caption')
            );
            $media = Media::create($stored);
            Audit::log('media.upload', 'media', (int) $media['id'], ['name' => $media['original_name'], 'kind' => $media['kind']]);
            if ($this->wantsJson()) {
                json_response(['ok' => true, 'media' => $this->payload($media)]);
            }
            flash('success', 'File uploaded.');
        } catch (\Throwable $e) {
            if ($this->wantsJson()) {
                json_response(['ok' => false, 'error' => $e->getMessage()], 422);
            }
            flash('error', $e->getMessage());
        }
        back('/admin/media');
    }

    public function chunkInit(): void
    {
        $user = Auth::requirePermission('media');
        Csrf::require();
        try {
            $name = input('file_name');
            $size = (int) input('file_size');
            $init = Uploader::initChunked($name, $size, (int) $user['id']);
            json_response(['ok' => true, ...$init]);
        } catch (\Throwable $e) {
            json_response(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function chunk(): void
    {
        $user = Auth::requirePermission('media');
        Csrf::require();
        try {
            if (!isset($_FILES['chunk']) || !is_array($_FILES['chunk'])) {
                throw new \RuntimeException('No chunk received.');
            }
            $result = Uploader::saveChunk(
                input('upload_id'),
                (int) input('index'),
                $_FILES['chunk'],
                (int) $user['id']
            );
            json_response(['ok' => true, ...$result]);
        } catch (\Throwable $e) {
            json_response(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function chunkComplete(): void
    {
        $user = Auth::requirePermission('media');
        Csrf::require();
        try {
            $stored = Uploader::completeChunked(
                input('upload_id'),
                (int) input('total'),
                (int) $user['id'],
                input('alt_text'),
                input('caption')
            );
            $media = Media::create($stored);
            Audit::log('media.upload', 'media', (int) $media['id'], ['name' => $media['original_name'], 'kind' => $media['kind']]);
            json_response(['ok' => true, 'media' => $this->payload($media)]);
        } catch (\Throwable $e) {
            json_response(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function update(int $id): void
    {
        Auth::requirePermission('media');
        Csrf::require();
        $media = Media::find($id);
        if (!$media) {
            $this->notFound();
        }
        Media::update($id, input('alt_text'), input('caption'));
        Audit::log('media.update', 'media', $id);
        flash('success', 'Media details updated.');
        back('/admin/media');
    }

    public function delete(int $id): void
    {
        Auth::requirePermission('media');
        Csrf::require();
        $media = Media::find($id);
        if (!$media) {
            $this->notFound();
        }
        $pdo = Database::pdo();
        $pdo->prepare('UPDATE posts SET featured_media_id = NULL WHERE featured_media_id = ?')->execute([$id]);
        $pdo->prepare('UPDATE posts SET attachment_media_id = NULL WHERE attachment_media_id = ?')->execute([$id]);
        $pdo->prepare('UPDATE users SET avatar_media_id = NULL WHERE avatar_media_id = ?')->execute([$id]);
        Media::delete($id);
        Audit::log('media.delete', 'media', $id, ['name' => $media['original_name']]);
        flash('success', 'Media deleted.');
        back('/admin/media');
    }

    private function payload(array $media): array
    {
        return [
            'id' => (int) $media['id'],
            'url' => media_url((int) $media['id'], $media['original_name']),
            'kind' => $media['kind'],
            'mime' => $media['mime_type'],
            'name' => $media['original_name'],
            'alt' => $media['alt_text'],
            'caption' => $media['caption'],
            'size' => human_size((int) $media['size_bytes']),
            'width' => $media['width'],
            'height' => $media['height'],
            'created' => format_date($media['created_at'], 'd M Y'),
        ];
    }

    private function wantsJson(): bool
    {
        return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
            || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
    }
}
