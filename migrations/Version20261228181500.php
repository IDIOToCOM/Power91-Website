<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261228181500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Make studio usernames case-sensitive.';
    }

    public function up(Schema $schema): void
    {
        if ($this->connection->getDatabasePlatform() instanceof SQLitePlatform) {
            return;
        }

        $this->addSql('ALTER TABLE station_user MODIFY username VARCHAR(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL');
    }

    public function down(Schema $schema): void
    {
        if ($this->connection->getDatabasePlatform() instanceof SQLitePlatform) {
            return;
        }

        $this->addSql('ALTER TABLE station_user MODIFY username VARCHAR(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL');
    }
}
