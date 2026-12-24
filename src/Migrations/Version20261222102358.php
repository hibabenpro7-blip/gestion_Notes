<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261222102358 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE module ADD prof_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE module ADD CONSTRAINT FK_C242628ABC1F7FE FOREIGN KEY (prof_id) REFERENCES user (id)');
        $this->addSql('CREATE INDEX IDX_C242628ABC1F7FE ON module (prof_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE module DROP FOREIGN KEY FK_C242628ABC1F7FE');
        $this->addSql('DROP INDEX IDX_C242628ABC1F7FE ON module');
        $this->addSql('ALTER TABLE module DROP prof_id');
    }
}
