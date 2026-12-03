<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261114220000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add a suspended flag to studio accounts.';
    }

    public function up(Schema $schema): void
    {
        $schema->getTable('station_user')->addColumn('suspended', 'boolean', ['default' => false]);
    }

    public function down(Schema $schema): void
    {
        $schema->getTable('station_user')->dropColumn('suspended');
    }
}
