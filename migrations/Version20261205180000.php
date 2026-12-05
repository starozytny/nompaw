<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261205180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Suggestions: jeton de partage public';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ra_suggestion ADD share_token VARCHAR(64) DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_SUGGESTION_SHARE_TOKEN ON ra_suggestion (share_token)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_SUGGESTION_SHARE_TOKEN ON ra_suggestion');
        $this->addSql('ALTER TABLE ra_suggestion DROP share_token');
    }
}
