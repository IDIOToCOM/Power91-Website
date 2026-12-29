<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261229084000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Link schedule slots to on-air hosts.';
    }

    public function up(Schema $schema): void
    {
        if ($this->connection->getDatabasePlatform() instanceof SQLitePlatform) {
            $this->addSql('CREATE TABLE program_slot_host (program_slot_id INTEGER NOT NULL, air_host_id INTEGER NOT NULL, PRIMARY KEY(program_slot_id, air_host_id))');
            $this->addSql('CREATE INDEX IDX_SLOT_HOST_SLOT ON program_slot_host (program_slot_id)');
            $this->addSql('CREATE INDEX IDX_SLOT_HOST_HOST ON program_slot_host (air_host_id)');

            return;
        }

        $this->addSql('CREATE TABLE program_slot_host (program_slot_id INT NOT NULL, air_host_id INT NOT NULL, INDEX IDX_SLOT_HOST_SLOT (program_slot_id), INDEX IDX_SLOT_HOST_HOST (air_host_id), PRIMARY KEY(program_slot_id, air_host_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE program_slot_host ADD CONSTRAINT FK_SLOT_HOST_SLOT FOREIGN KEY (program_slot_id) REFERENCES program_slot (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE program_slot_host ADD CONSTRAINT FK_SLOT_HOST_HOST FOREIGN KEY (air_host_id) REFERENCES air_host (id) ON DELETE RESTRICT');
    }

    public function postUp(Schema $schema): void
    {
        $hosts = $this->connection->fetchAllAssociative('SELECT id, name FROM air_host');
        $slots = $this->connection->fetchAllAssociative('SELECT id, host_name FROM program_slot');

        foreach ($slots as $slot) {
            foreach ($this->matchingHostIds((string) $slot['host_name'], $hosts) as $hostId) {
                $this->connection->insert('program_slot_host', [
                    'program_slot_id' => $slot['id'],
                    'air_host_id' => $hostId,
                ]);
            }
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE program_slot_host');
    }

    /**
     * @param list<array{id: int|string, name: string}> $hosts
     *
     * @return list<int>
     */
    private function matchingHostIds(string $label, array $hosts): array
    {
        $normalizedLabel = mb_strtolower(trim($label));
        if ('' === $normalizedLabel) {
            return [];
        }

        foreach ($hosts as $host) {
            if (mb_strtolower(trim($host['name'])) === $normalizedLabel) {
                return [(int) $host['id']];
            }
        }

        $parts = preg_split('/\s*(?:&|,| and )\s*/i', $label) ?: [];
        $ids = [];
        foreach ($parts as $part) {
            $needle = mb_strtolower(trim($part));
            if ('' === $needle) {
                continue;
            }
            foreach ($hosts as $host) {
                if (mb_strtolower(trim($host['name'])) === $needle) {
                    $ids[] = (int) $host['id'];
                    break;
                }
            }
        }

        return array_values(array_unique($ids));
    }
}
