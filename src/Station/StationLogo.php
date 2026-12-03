<?php

namespace App\Station;

use App\Entity\BoardSetting;
use App\Repository\BoardSettingRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class StationLogo
{
    public const KEY = 'station_logo_path';
    public const DEFAULT_PATH = 'images/power91-logo.webp';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly BoardSettingRepository $settings,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    public function path(): string
    {
        if (!$this->storageReady()) {
            return self::DEFAULT_PATH;
        }

        $stored = trim((string) $this->settings->getValue(self::KEY));

        return '' !== $stored ? $stored : self::DEFAULT_PATH;
    }

    public function isCustom(): bool
    {
        return self::DEFAULT_PATH !== $this->path();
    }

    public function store(UploadedFile $file): void
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: 'png');
        if (!\in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            throw new FileException('Logo must be JPG, PNG, WebP, or GIF.');
        }

        $directory = $this->projectDir.'/public/media/brand';
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new FileException('Could not create the logo folder.');
        }

        $filename = 'logo-'.bin2hex(random_bytes(6)).'.'.$extension;
        $file->move($directory, $filename);
        $relative = 'media/brand/'.$filename;

        $previous = $this->isCustom() ? $this->path() : null;
        $this->savePath($relative);
        $this->deleteFile($previous);
    }

    public function reset(): void
    {
        if ($this->isCustom()) {
            $this->deleteFile($this->path());
        }
        $this->savePath('');
    }

    private function savePath(string $path): void
    {
        if (!$this->storageReady()) {
            throw new \RuntimeException('Studio settings storage is not ready. Run doctrine:migrations:migrate.');
        }

        $row = $this->settings->find(self::KEY);
        if (!$row instanceof BoardSetting) {
            $row = new BoardSetting(self::KEY);
            $this->entityManager->persist($row);
        }
        $row->setValue($path);
        $this->entityManager->flush();
    }

    private function deleteFile(?string $relativePath): void
    {
        if (null === $relativePath || !str_starts_with($relativePath, 'media/brand/')) {
            return;
        }

        $fullPath = $this->projectDir.'/public/'.$relativePath;
        if (is_file($fullPath)) {
            unlink($fullPath);
        }
    }

    private function storageReady(): bool
    {
        try {
            return $this->entityManager->getConnection()->createSchemaManager()->tablesExist(['board_setting']);
        } catch (\Throwable) {
            return false;
        }
    }
}
