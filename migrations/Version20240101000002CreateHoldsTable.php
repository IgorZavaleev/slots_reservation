<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20240101000002CreateHoldsTable extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('
            CREATE TABLE holds (
                id INT AUTO_INCREMENT NOT NULL,
                slot_id INT NOT NULL,
                status VARCHAR(20) NOT NULL,
                idempotency_key VARCHAR(36) NOT NULL, # тут дожлен быть binary, varchar для простоты
                UNIQUE INDEX UNIQ_6C65F993D1A4B3B3 (idempotency_key),
                INDEX IDX_6C65F99359E5119C (slot_id),
                PRIMARY KEY(id)
            ) ENGINE = InnoDB
        ');

        $this->addSql('
            ALTER TABLE holds
            ADD CONSTRAINT FK_6C65F99359E5119C
            FOREIGN KEY (slot_id)
            REFERENCES slots (id)
        ');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE holds');
    }
}
