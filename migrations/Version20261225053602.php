<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261225053602 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add an optional name to lost and found listings.';
    }

    public function up(Schema $schema): void
    {
        if ($this->connection->getDatabasePlatform() instanceof SQLitePlatform) {
            $this->addSql('ALTER TABLE lost_found_item ADD COLUMN name VARCHAR(180) DEFAULT NULL');

            return;
        }

        $this->addSql('ALTER TABLE lost_found_item ADD name VARCHAR(180) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        if ($this->connection->getDatabasePlatform() instanceof SQLitePlatform) {
            $this->addSql('ALTER TABLE lost_found_item DROP COLUMN name');

            return;
        }

        $this->addSql('ALTER TABLE lost_found_item DROP name');
    }
}
