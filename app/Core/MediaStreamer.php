<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\Media;

final class MediaStreamer
{
    public static function serve(int $id): never
    {
        $media = Media::find($id);
        if (!$media) {
            http_response_code(404);
            exit;
        }
        $path = Media::absolutePath($media);
        if ($path === null || !is_file($path)) {
            http_response_code(404);
            exit;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $size = (int) filesize($path);
        $start = 0;
        $end = $size - 1;
        $rangeRequested = isset($_SERVER['HTTP_RANGE']);
        $isRange = false;

        if ($rangeRequested) {
            $range = (string) $_SERVER['HTTP_RANGE'];
            if (preg_match('/^bytes=(\d*)-(\d*)$/', $range, $m)) {
                if ($m[1] === '' && $m[2] === '') {
                    http_response_code(416);
                    header('Content-Range: bytes */' . $size);
                    exit;
                }
                if ($m[1] === '') {
                    $suffix = (int) $m[2];
                    $start = max(0, $size - $suffix);
                    $end = $size - 1;
                } else {
                    $start = (int) $m[1];
                    $end = $m[2] === '' ? $size - 1 : min((int) $m[2], $size - 1);
                }
                if ($start > $end || $start >= $size) {
                    http_response_code(416);
                    header('Content-Range: bytes */' . $size);
                    exit;
                }
                $isRange = true;
            }
        }

        $mime = (string) $media['mime_type'];
        $inline = in_array($media['kind'], ['image', 'video', 'audio', 'pdf'], true);
        $filename = str_replace(['"', "\r", "\n"], '', (string) $media['original_name']) ?: ('media.' . $media['extension']);

        http_response_code($isRange ? 206 : 200);
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . ($end - $start + 1));
        header('Accept-Ranges: bytes');
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $filename . '"');
        header('Cache-Control: public, max-age=2592000, immutable');
        header('X-Content-Type-Options: nosniff');
        header('Content-Security-Policy: sandbox');
        if ($isRange) {
            header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
        }

        $fp = fopen($path, 'rb');
        if (!$fp) {
            http_response_code(500);
            exit;
        }
        fseek($fp, $start);
        $remaining = $end - $start + 1;
        while ($remaining > 0 && !feof($fp)) {
            $chunk = fread($fp, min(65536, $remaining));
            if ($chunk === false) {
                break;
            }
            echo $chunk;
            $remaining -= strlen($chunk);
            flush();
        }
        fclose($fp);
        exit;
    }
}
