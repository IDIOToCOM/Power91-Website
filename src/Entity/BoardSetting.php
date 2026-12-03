<?php

namespace App\Entity;

use App\Repository\BoardSettingRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BoardSettingRepository::class)]
#[ORM\Table(name: 'board_setting')]
class BoardSetting
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(length: 64)]
        private string $settingKey,
        #[ORM\Column(type: Types::TEXT)]
        private string $value = '',
    ) {
    }

    public function getSettingKey(): string
    {
        return $this->settingKey;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function setValue(string $value): void
    {
        $this->value = $value;
    }
}