<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20241009120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create currency tables and seed default currencies.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE currencies (
            id SERIAL NOT NULL,
            code VARCHAR(3) NOT NULL,
            name VARCHAR(255) DEFAULT NULL,
            PRIMARY KEY(id),
            CONSTRAINT uniq_currencies_code UNIQUE (code)
        )');

        $this->addSql('CREATE TABLE currency_rates (
            id SERIAL NOT NULL,
            base_currency VARCHAR(3) NOT NULL,
            currency VARCHAR(3) NOT NULL,
            rate NUMERIC(18, 8) NOT NULL,
            fetched_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
            PRIMARY KEY(id),
            CONSTRAINT uniq_currency_rates_currency UNIQUE (currency)
        )');

        $this->addSql("INSERT INTO currencies (code, name) VALUES
            ('USD', 'United States Dollar'),
            ('EUR', 'Euro'),
            ('RUB', 'Russian Ruble')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE currency_rates');
        $this->addSql('DROP TABLE currencies');
    }
}
