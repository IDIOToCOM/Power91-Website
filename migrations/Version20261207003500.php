<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207003500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the card number shown on public host cards.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE air_host ADD card_number SMALLINT DEFAULT NULL');
        $this->addSql('UPDATE air_host SET card_number = position + 1 WHERE card_number IS NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE air_host DROP card_number');
    }
}
