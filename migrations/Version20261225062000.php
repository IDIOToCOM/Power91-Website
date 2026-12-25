<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261225062000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store contact page inquiries for the studio board.';
    }

    public function up(Schema $schema): void
    {
        if ($this->connection->getDatabasePlatform() instanceof SQLitePlatform) {
            $this->addSql('CREATE TABLE contact_inquiry (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(80) NOT NULL, email VARCHAR(180) NOT NULL, message CLOB NOT NULL, created_at DATETIME NOT NULL)');

            return;
        }

        $this->addSql('CREATE TABLE contact_inquiry (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(80) NOT NULL, email VARCHAR(180) NOT NULL, message LONGTEXT NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE contact_inquiry');
    }
}
