<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20240101000001CreateSlotsTable extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('
            CREATE TABLE slots (
                id INT AUTO_INCREMENT NOT NULL,
                capacity INT NOT NULL,
                remaining INT NOT NULL,
                PRIMARY KEY(id)
            ) ENGINE = InnoDB
        ');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE slots');
    }
}
