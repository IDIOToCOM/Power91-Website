<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261224064811 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Record when a station news story was pinned.';
    }

    public function up(Schema $schema): void
    {
        if ($this->connection->getDatabasePlatform() instanceof SQLitePlatform) {
            $this->addSql('ALTER TABLE station_news ADD COLUMN pinned_at DATETIME DEFAULT NULL');
        } else {
            $this->addSql('ALTER TABLE station_news ADD pinned_at DATETIME DEFAULT NULL');
        }

        $this->addSql('UPDATE station_news SET pinned_at = published_at WHERE is_featured = 1 AND pinned_at IS NULL');
    }

    public function down(Schema $schema): void
    {
        if ($this->connection->getDatabasePlatform() instanceof SQLitePlatform) {
            $this->addSql('ALTER TABLE station_news DROP COLUMN pinned_at');

            return;
        }

        $this->addSql('ALTER TABLE station_news DROP pinned_at');
    }
}
