<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260607091233 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add date (DATE) column and fix currency to VARCHAR(3)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE invoice ALTER COLUMN currency TYPE VARCHAR(3)');
        $this->addSql('ALTER TABLE invoice ADD date DATE NOT NULL DEFAULT CURRENT_DATE');
        $this->addSql('ALTER TABLE invoice ALTER COLUMN date DROP DEFAULT');
        $this->addSql("COMMENT ON COLUMN invoice.date IS '(DC2Type:date_immutable)'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE invoice DROP COLUMN date');
        $this->addSql('ALTER TABLE invoice ALTER COLUMN currency TYPE VARCHAR(255)');
    }
}
