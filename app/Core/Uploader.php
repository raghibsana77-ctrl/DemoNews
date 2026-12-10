<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class Uploader
{
    /**
     * MIME allow-list. The extension is chosen by the server, never by the client,
     * and nothing here is executable by PHP or Apache.
     */
    private const TYPES = [
        'image/jpeg' => ['kind' => 'image', 'ext' => 'jpg', 'inline' => true],
        'image/png' => ['kind' => 'image', 'ext' => 'png', 'inline' => true],
        'image/webp' => ['kind' => 'image', 'ext' => 'webp', 'inline' => true],
        'image/gif' => ['kind' => 'image', 'ext' => 'gif', 'inline' => true],
        'video/mp4' => ['kind' => 'video', 'ext' => 'mp4', 'inline' => true],
        'video/webm' => ['kind' => 'video', 'ext' => 'webm', 'inline' => true],
        'video/ogg' => ['kind' => 'video', 'ext' => 'ogv', 'inline' => true],
        'video/quicktime' => ['kind' => 'video', 'ext' => 'mov', 'inline' => true],
        'audio/mpeg' => ['kind' => 'audio', 'ext' => 'mp3', 'inline' => true],
        'audio/mp4' => ['kind' => 'audio', 'ext' => 'm4a', 'inline' => true],
        'audio/x-m4a' => ['kind' => 'audio', 'ext' => 'm4a', 'inline' => true],
        'audio/wav' => ['kind' => 'audio', 'ext' => 'wav', 'inline' => true],
        'audio/x-wav' => ['kind' => 'audio', 'ext' => 'wav', 'inline' => true],
        'audio/ogg' => ['kind' => 'audio', 'ext' => 'ogg', 'inline' => true],
        'audio/webm' => ['kind' => 'audio', 'ext' => 'weba', 'inline' => true],
        'application/pdf' => ['kind' => 'pdf', 'ext' => 'pdf', 'inline' => true],
        'application/msword' => ['kind' => 'document', 'ext' => 'doc', 'inline' => false],
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => ['kind' => 'document', 'ext' => 'docx', 'inline' => false],
        'application/vnd.ms-excel' => ['kind' => 'document', 'ext' => 'xls', 'inline' => false],
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => ['kind' => 'document', 'ext' => 'xlsx', 'inline' => false],
        'application/vnd.ms-powerpoint' => ['kind' => 'document', 'ext' => 'ppt', 'inline' => false],
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => ['kind' => 'document', 'ext' => 'pptx', 'inline' => false],
        'text/plain' => ['kind' => 'document', 'ext' => 'txt', 'inline' => false],
        'application/zip' => ['kind' => 'document', 'ext' => 'zip', 'inline' => false],
        'application/x-zip-compressed' => ['kind' => 'document', 'ext' => 'zip', 'inline' => false],
    ];

    public static function maxBytes(): int
    {
        return max(1, Config::int('UPLOAD_MAX_MB', 300)) * 1024 * 1024;
    }

    public static function chunkBytes(): int
    {
        return max(1, Config::int('CHUNK_SIZE_MB', 2)) * 1024 * 1024;
    }

    public static function humanMax(): string
    {
        return Config::get('UPLOAD_MAX_MB', '300') . ' MB';
    }

    /** @param array{name:string,type:string,tmp_name:string,error:int,size:int} $file */
    public static function handleUploadedFile(array $file, int $userId, string $alt = '', string $caption = ''): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException(self::uploadError((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE)));
        }
        if (!is_uploaded_file($file['tmp_name'] ?? '')) {
            throw new RuntimeException('The upload could not be verified.');
        }
        if ((int) $file['size'] > self::maxBytes()) {
            throw new RuntimeException('File is larger than the ' . self::humanMax() . ' limit.');
        }
        return self::inspectAndStore($file['tmp_name'], (string) $file['name'], $userId, $alt, $caption, true);
    }

    /** @return array{uploadId:string,chunkSize:int,chunks:int} */
    public static function initChunked(string $originalName, int $size, int $userId): array
    {
        if ($size < 1) {
            throw new RuntimeException('The selected file is empty.');
        }
        if ($size > self::maxBytes()) {
            throw new RuntimeException('File is larger than the ' . self::humanMax() . ' limit.');
        }

        self::cleanupChunks();
        $id = bin2hex(random_bytes(18));
        $dir = self::chunkDir($id);
        if (!mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new RuntimeException('Could not prepare the upload.');
        }
        $meta = [
            'user_id' => $userId,
            'name' => self::safeOriginalName($originalName),
            'size' => $size,
            'created' => time(),
        ];
        file_put_contents($dir . '/meta.json', json_encode($meta, JSON_UNESCAPED_SLASHES), LOCK_EX);

        $chunk = self::chunkBytes();
        return [
            'uploadId' => $id,
            'chunkSize' => $chunk,
            'chunks' => (int) ceil($size / $chunk),
        ];
    }

    /** @param array{name:string,type:string,tmp_name:string,error:int,size:int} $file */
    public static function saveChunk(string $uploadId, int $index, array $file, int $userId): array
    {
        if (!preg_match('/^[a-f0-9]{36}$/', $uploadId)) {
            throw new RuntimeException('Invalid upload session.');
        }
        $dir = self::chunkDir($uploadId);
        $meta = self::readChunkMeta($dir);
        if (!$meta || (int) $meta['user_id'] !== $userId) {
            throw new RuntimeException('Upload session not found or expired.');
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
            throw new RuntimeException(self::uploadError((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE)));
        }
        $maxChunks = (int) ceil((int) $meta['size'] / self::chunkBytes());
        if ($index < 0 || $index >= $maxChunks) {
            throw new RuntimeException('Unexpected chunk number.');
        }
        if ((int) $file['size'] > self::chunkBytes() + 1024) {
            throw new RuntimeException('Chunk is too large.');
        }
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $index . '.part')) {
            throw new RuntimeException('Could not save the upload chunk.');
        }
        @chmod($dir . '/' . $index . '.part', 0640);
        return ['ok' => true, 'index' => $index];
    }

    public static function completeChunked(string $uploadId, int $totalChunks, int $userId, string $alt = '', string $caption = ''): array
    {
        if (!preg_match('/^[a-f0-9]{36}$/', $uploadId)) {
            throw new RuntimeException('Invalid upload session.');
        }
        $dir = self::chunkDir($uploadId);
        $meta = self::readChunkMeta($dir);
        if (!$meta || (int) $meta['user_id'] !== $userId) {
            throw new RuntimeException('Upload session not found or expired.');
        }

        $expected = (int) ceil((int) $meta['size'] / self::chunkBytes());
        if ($totalChunks !== $expected) {
            throw new RuntimeException('Upload is incomplete. Please retry.');
        }

        $assembled = $dir . '/assembled.tmp';
        $out = fopen($assembled, 'wb');
        if (!$out) {
            throw new RuntimeException('Could not assemble the upload.');
        }
        $written = 0;
        try {
            for ($i = 0; $i < $totalChunks; $i++) {
                $part = $dir . '/' . $i . '.part';
                if (!is_file($part)) {
                    throw new RuntimeException('A chunk is missing. Please retry the upload.');
                }
                $in = fopen($part, 'rb');
                if (!$in) {
                    throw new RuntimeException('Could not read an upload chunk.');
                }
                while (!feof($in)) {
                    $buffer = fread($in, 1048576);
                    if ($buffer === false) {
                        fclose($in);
                        throw new RuntimeException('Could not read an upload chunk.');
                    }
                    $written += strlen($buffer);
                    if ($written > (int) $meta['size'] || $written > self::maxBytes()) {
                        fclose($in);
                        throw new RuntimeException('Upload size did not match. Please try again.');
                    }
                    fwrite($out, $buffer);
                }
                fclose($in);
            }
        } catch (\Throwable $e) {
            fclose($out);
            @unlink($assembled);
            throw $e;
        }
        fclose($out);

        if ($written !== (int) $meta['size']) {
            @unlink($assembled);
            throw new RuntimeException('Upload size did not match. Please try again.');
        }

        try {
            $media = self::inspectAndStore($assembled, (string) $meta['name'], $userId, $alt, $caption, false);
        } finally {
            @unlink($assembled);
        }
        self::removeChunkDir($uploadId);
        return $media;
    }

    private static function inspectAndStore(
        string $tmpPath,
        string $originalName,
        int $userId,
        string $alt,
        string $caption,
        bool $uploaded
    ): array {
        if (!is_file($tmpPath) || filesize($tmpPath) === 0) {
            throw new RuntimeException('The uploaded file is empty.');
        }
        $size = (int) filesize($tmpPath);
        if ($size > self::maxBytes()) {
            throw new RuntimeException('File is larger than the ' . self::humanMax() . ' limit.');
        }

        if (!class_exists(\finfo::class)) {
            throw new RuntimeException('The PHP fileinfo extension is required for safe uploads.');
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = strtolower((string) $finfo->file($tmpPath));
        $type = self::TYPES[$mime] ?? null;
        if ($type === null) {
            throw new RuntimeException('This file type is not allowed. Use JPG, PNG, WebP, GIF, MP4, WebM, MP3, WAV, PDF, DOCX or ZIP.');
        }

        if ($type['kind'] === 'image') {
            $info = @getimagesize($tmpPath);
            if ($info === false) {
                throw new RuntimeException('The image file appears to be damaged.');
            }
            [$width, $height] = $info;
            if ($width < 1 || $height < 1 || $width > 16000 || $height > 16000) {
                throw new RuntimeException('Image dimensions are not supported.');
            }
        } else {
            $width = null;
            $height = null;
        }

        $originalName = self::safeOriginalName($originalName);
        $relativeDir = gmdate('Y/m');
        $filename = bin2hex(random_bytes(16)) . '.' . $type['ext'];
        $absoluteDir = Config::root('storage/uploads/' . $relativeDir);
        if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0750, true) && !is_dir($absoluteDir)) {
            throw new RuntimeException('Could not create the media directory.');
        }
        $destination = $absoluteDir . '/' . $filename;

        $moved = $uploaded
            ? move_uploaded_file($tmpPath, $destination)
            : rename($tmpPath, $destination);
        if (!$moved) {
            throw new RuntimeException('Could not save the uploaded file.');
        }
        @chmod($destination, 0640);

        return [
            'file_path' => $relativeDir . '/' . $filename,
            'original_name' => $originalName,
            'mime_type' => $mime,
            'extension' => $type['ext'],
            'kind' => $type['kind'],
            'size_bytes' => $size,
            'width' => $width,
            'height' => $height,
            'duration_seconds' => null,
            'alt_text' => mb_substr(trim($alt), 0, 400),
            'caption' => mb_substr(trim($caption), 0, 800),
            'checksum' => hash_file('sha256', $destination) ?: '',
            'uploaded_by' => $userId,
            'created_at' => now(),
        ];
    }

    public static function chunkDir(string $id): string
    {
        return Config::root('storage/chunks/' . $id);
    }

    private static function readChunkMeta(string $dir): ?array
    {
        $file = $dir . '/meta.json';
        if (!is_file($file)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($file), true);
        if (!is_array($data) || !isset($data['user_id'], $data['size'], $data['name'])) {
            return null;
        }
        if (time() - (int) ($data['created'] ?? 0) > 86400) {
            self::removeChunkDir(basename($dir));
            return null;
        }
        return $data;
    }

    public static function removeChunkDir(string $id): void
    {
        if (!preg_match('/^[a-f0-9]{36}$/', $id)) {
            return;
        }
        $dir = self::chunkDir($id);
        if (!is_dir($dir)) {
            return;
        }
        foreach (glob($dir . '/*') ?: [] as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        @rmdir($dir);
    }

    private static function cleanupChunks(): void
    {
        $root = Config::root('storage/chunks');
        if (!is_dir($root)) {
            return;
        }
        foreach (glob($root . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
            if (is_dir($dir) && filemtime($dir) < time() - 86400) {
                foreach (glob($dir . '/*') ?: [] as $file) {
                    if (is_file($file)) {
                        @unlink($file);
                    }
                }
                @rmdir($dir);
            }
        }
    }

    private static function safeOriginalName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F]+/u', '', $name) ?? 'file';
        $name = trim($name);
        if ($name === '' || $name === '.' || $name === '..') {
            $name = 'file';
        }
        return mb_substr($name, 0, 200);
    }

    private static function uploadError(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The file is larger than the server upload limit. Try the chunked uploader or raise upload_max_filesize.',
            UPLOAD_ERR_PARTIAL => 'The upload was interrupted. Please try again.',
            UPLOAD_ERR_NO_FILE => 'Choose a file to upload.',
            UPLOAD_ERR_NO_TMP_DIR => 'The server has no temporary upload directory.',
            UPLOAD_ERR_CANT_WRITE => 'The server could not write the file.',
            UPLOAD_ERR_EXTENSION => 'A server extension stopped the upload.',
            default => 'The upload failed. Please try again.',
        };
    }
}
