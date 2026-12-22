<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261114234451 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create check_result for the marked result of each control';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE check_result (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, status VARCHAR(16) NOT NULL, symptoms CLOB NOT NULL, note VARCHAR(500) NOT NULL, updated_at DATETIME NOT NULL, device VARCHAR(64) NOT NULL, control_id VARCHAR(64) NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX uniq_check_result_device_control ON check_result (device, control_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE check_result');
    }
}
