<?php

namespace App\Station;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class LostFoundPhotoUploader
{
    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    public function store(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        if (!\in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            throw new FileException('Photo must be JPG, PNG, WebP, or GIF.');
        }
        if (!$this->isImageMime($file)) {
            throw new FileException('Photo must be JPG, PNG, WebP, or GIF.');
        }

        $year = date('Y');
        $month = date('m');
        $directory = sprintf('%s/public/media/lost-found/%s/%s', $this->projectDir, $year, $month);

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new FileException('Could not create the lost and found upload folder.');
        }

        $filename = bin2hex(random_bytes(8)).'.'.$extension;
        $file->move($directory, $filename);

        return sprintf('media/lost-found/%s/%s/%s', $year, $month, $filename);
    }

    private function isImageMime(UploadedFile $file): bool
    {
        try {
            $mime = (string) $file->getMimeType();
        } catch (\LogicException) {
            return true;
        }

        return \in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true);
    }

    public function remove(?string $relativePath): void
    {
        if (null === $relativePath || '' === trim($relativePath)) {
            return;
        }

        $fullPath = $this->projectDir.'/public/'.ltrim($relativePath, '/');
        if (is_file($fullPath)) {
            unlink($fullPath);
        }
    }
}
