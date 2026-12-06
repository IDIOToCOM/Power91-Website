<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261206170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove stored custom station logo setting (logo is a fixed asset).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("DELETE FROM board_setting WHERE setting_key = 'station_logo_path'");
    }

    public function down(Schema $schema): void
    {
        // Custom logo uploads are no longer supported.
    }
}