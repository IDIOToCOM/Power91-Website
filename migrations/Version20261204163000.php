<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261204163000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Use single title, description, and area fields on lost and found listings.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE lost_found_item ADD title VARCHAR(180) NOT NULL DEFAULT \'\'');
        $this->addSql('ALTER TABLE lost_found_item ADD description LONGTEXT NOT NULL');
        $this->addSql('ALTER TABLE lost_found_item ADD area VARCHAR(180) NOT NULL DEFAULT \'\'');

        if ($this->connection->getDatabasePlatform() instanceof SQLitePlatform) {
            $merge = <<<'SQL'
                UPDATE lost_found_item SET
                    title = trim(
                        CASE
                            WHEN title_en != '' AND title_local != '' THEN title_en || ' / ' || title_local
                            WHEN title_en != '' THEN title_en
                            ELSE title_local
                        END
                    ),
                    description = trim(
                        CASE
                            WHEN description_en != '' AND description_local != '' THEN description_en || ' / ' || description_local
                            WHEN description_en != '' THEN description_en
                            ELSE description_local
                        END
                    ),
                    area = trim(
                        CASE
                            WHEN area_en != '' AND area_local != '' THEN area_en || ' / ' || area_local
                            WHEN area_en != '' THEN area_en
                            ELSE area_local
                        END
                    )
                SQL;
            $this->addSql($merge);

            foreach (['title_local', 'title_en', 'description_local', 'description_en', 'area_local', 'area_en'] as $column) {
                $this->addSql(sprintf('ALTER TABLE lost_found_item DROP COLUMN %s', $column));
            }

            return;
        }

        $this->addSql(<<<'SQL'
            UPDATE lost_found_item SET
                title = TRIM(BOTH ' / ' FROM CONCAT_WS(' / ', NULLIF(title_en, ''), NULLIF(title_local, ''))),
                description = TRIM(BOTH ' / ' FROM CONCAT_WS(' / ', NULLIF(description_en, ''), NULLIF(description_local, ''))),
                area = TRIM(BOTH ' / ' FROM CONCAT_WS(' / ', NULLIF(area_en, ''), NULLIF(area_local, '')))
            SQL);

        $this->addSql('ALTER TABLE lost_found_item DROP title_en, DROP title_local, DROP description_en, DROP description_local, DROP area_en, DROP area_local');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE lost_found_item ADD title_en VARCHAR(180) NOT NULL DEFAULT \'\'');
        $this->addSql('ALTER TABLE lost_found_item ADD title_local VARCHAR(180) NOT NULL DEFAULT \'\'');
        $this->addSql('ALTER TABLE lost_found_item ADD description_en LONGTEXT NOT NULL');
        $this->addSql('ALTER TABLE lost_found_item ADD description_local LONGTEXT NOT NULL');
        $this->addSql('ALTER TABLE lost_found_item ADD area_en VARCHAR(180) NOT NULL DEFAULT \'\'');
        $this->addSql('ALTER TABLE lost_found_item ADD area_local VARCHAR(180) NOT NULL DEFAULT \'\'');

        $this->addSql('UPDATE lost_found_item SET title_en = title');

        if ($this->connection->getDatabasePlatform() instanceof SQLitePlatform) {
            foreach (['title', 'description', 'area'] as $column) {
                $this->addSql(sprintf('ALTER TABLE lost_found_item DROP COLUMN %s', $column));
            }

            return;
        }

        $this->addSql('ALTER TABLE lost_found_item DROP title, DROP description, DROP area'); // MySQL only
    }
}