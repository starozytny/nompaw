<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261205164505 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Budget: règles de catégorisation automatique (bu_rule)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE bu_rule (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, category_id INT NOT NULL, keywords JSON NOT NULL COMMENT \'(DC2Type:json)\', match_all TINYINT(1) NOT NULL, INDEX IDX_775350AA76ED395 (user_id), INDEX IDX_775350A12469DE2 (category_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE bu_rule ADD CONSTRAINT FK_775350AA76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE bu_rule ADD CONSTRAINT FK_775350A12469DE2 FOREIGN KEY (category_id) REFERENCES bu_category (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE bu_rule DROP FOREIGN KEY FK_775350AA76ED395');
        $this->addSql('ALTER TABLE bu_rule DROP FOREIGN KEY FK_775350A12469DE2');
        $this->addSql('DROP TABLE bu_rule');
    }
}
