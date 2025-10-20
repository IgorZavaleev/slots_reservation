<?php
// migrations/Version20240101000005InsertInitialSlotsData.php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20240101000005InsertInitialSlotsData extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Insert initial test slots data';
    }

    public function up(Schema $schema): void
    {
        // Добавляем тестовые слоты
        $this->addSql("
            INSERT INTO slots (capacity, remaining) VALUES
            (2, 2),
            (10, 10)
        ");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DELETE FROM slots WHERE capacity IN (10, 5, 8, 15, 3)');
    }
}
