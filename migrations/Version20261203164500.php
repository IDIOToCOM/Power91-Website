<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261203164500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store studio settings such as the public Facebook watch link.';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('board_setting');
        $table->addColumn('setting_key', 'string', ['length' => 64]);
        $table->addColumn('value', 'text');
        $table->setPrimaryKey(['setting_key']);
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('board_setting');
    }
}