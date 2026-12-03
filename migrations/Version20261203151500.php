<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261203151500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store an optional photo for each on-air host.';
    }

    public function up(Schema $schema): void
    {
        $schema->getTable('air_host')->addColumn('image_path', 'string', [
            'length' => 255,
            'notnull' => false,
        ]);
    }

    public function down(Schema $schema): void
    {
        $schema->getTable('air_host')->dropColumn('image_path');
    }
}
