<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261204151000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add lost and found listings managed from the studio board.';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('lost_found_item');
        $table->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $table->addColumn('kind', Types::STRING, ['length' => 16]);
        $table->addColumn('category', Types::STRING, ['length' => 32]);
        $table->addColumn('title_en', Types::STRING, ['length' => 180]);
        $table->addColumn('title_local', Types::STRING, ['length' => 180]);
        $table->addColumn('description_en', Types::TEXT);
        $table->addColumn('description_local', Types::TEXT);
        $table->addColumn('area_en', Types::STRING, ['length' => 180]);
        $table->addColumn('area_local', Types::STRING, ['length' => 180]);
        $table->addColumn('image_path', Types::STRING, ['length' => 255, 'notnull' => false]);
        $table->addColumn('status', Types::STRING, ['length' => 16]);
        $table->addColumn('published', Types::BOOLEAN);
        $table->addColumn('internal_notes', Types::TEXT);
        $table->addColumn('reported_at', Types::DATETIME_IMMUTABLE);
        $table->setPrimaryKey(['id']);
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('lost_found_item');
    }
}
