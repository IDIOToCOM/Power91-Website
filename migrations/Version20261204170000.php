<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261204170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Drop lost-and-found internal notes and manual publish flag; visibility uses status only.';
    }

    public function up(Schema $schema): void
    {
        if ($this->connection->getDatabasePlatform() instanceof SQLitePlatform) {
            $this->addSql('ALTER TABLE lost_found_item DROP COLUMN internal_notes');
            $this->addSql('ALTER TABLE lost_found_item DROP COLUMN published');

            return;
        }

        $this->addSql('ALTER TABLE lost_found_item DROP internal_notes, DROP published');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE lost_found_item ADD published TINYINT(1) NOT NULL DEFAULT 1');
        $this->addSql('ALTER TABLE lost_found_item ADD internal_notes LONGTEXT NOT NULL');
    }
}