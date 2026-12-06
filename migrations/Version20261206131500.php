<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261206131500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Widen air_host.initials for longer call signs.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE air_host CHANGE initials initials VARCHAR(80) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE air_host CHANGE initials initials VARCHAR(4) NOT NULL');
    }
}