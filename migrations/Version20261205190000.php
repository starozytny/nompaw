<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261205190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Suggestions: points de vue (JSON)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ra_suggestion ADD viewpoints JSON NOT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql("UPDATE ra_suggestion SET viewpoints = '[]'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ra_suggestion DROP viewpoints');
    }
}
