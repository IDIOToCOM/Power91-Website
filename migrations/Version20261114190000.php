<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261114190000 extends AbstractMigration
{
  public function getDescription(): string
  {
    return 'Add station news for homepage flashcards and detail pages.';
  }

  public function up(Schema $schema): void
  {
    $table = $schema->createTable('station_news');
    $table->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
    $table->addColumn('title', Types::STRING, ['length' => 180]);
    $table->addColumn('slug', Types::STRING, ['length' => 200]);
    $table->addColumn('teaser', Types::STRING, ['length' => 320]);
    $table->addColumn('body', Types::TEXT);
    $table->addColumn('image_path', Types::STRING, ['length' => 255, 'notnull' => false]);
    $table->addColumn('tags', Types::JSON);
    $table->addColumn('is_published', Types::BOOLEAN);
    $table->addColumn('is_featured', Types::BOOLEAN);
    $table->addColumn('homepage_hide_days', Types::INTEGER);
    $table->addColumn('published_at', Types::DATETIME_IMMUTABLE);
    $table->setPrimaryKey(['id']);
    $table->addUniqueIndex(['slug'], 'uniq_station_news_slug');
  }

  public function down(Schema $schema): void
  {
    $schema->dropTable('station_news');
  }
}