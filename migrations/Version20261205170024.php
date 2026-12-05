<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261205170024 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Invest: transactions (in_transaction) et ticker Yahoo sur in_line';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE in_transaction (id INT AUTO_INCREMENT NOT NULL, line_id INT NOT NULL, date DATE NOT NULL, side VARCHAR(4) NOT NULL, quantity NUMERIC(18, 8) NOT NULL, unit_price INT NOT NULL, fees INT NOT NULL, INDEX IDX_507AAE004D7B7542 (line_id), INDEX idx_in_transaction_line_date (line_id, date), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE in_transaction ADD CONSTRAINT FK_507AAE004D7B7542 FOREIGN KEY (line_id) REFERENCES in_line (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE in_line ADD ticker VARCHAR(20) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE in_transaction DROP FOREIGN KEY FK_507AAE004D7B7542');
        $this->addSql('DROP TABLE in_transaction');
        $this->addSql('ALTER TABLE in_line DROP ticker');
    }
}
