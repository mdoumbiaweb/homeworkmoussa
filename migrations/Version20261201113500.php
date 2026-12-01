<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\Migrations\AbstractMigration;

final class Version20261201113500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Activer les clés étrangères des articles avec InnoDB.';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            !$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform,
            'Cette migration nécessite MySQL.'
        );

        $this->addSql('ALTER TABLE categorie ENGINE = InnoDB');
        $this->addSql('ALTER TABLE utilisateur ENGINE = InnoDB');
        $this->addSql('ALTER TABLE article ENGINE = InnoDB');
        $this->addSql('ALTER TABLE article ADD CONSTRAINT FK_23A0E66BCF5E72D FOREIGN KEY (categorie_id) REFERENCES categorie (id)');
        $this->addSql('ALTER TABLE article ADD CONSTRAINT FK_23A0E6660BB6FE6 FOREIGN KEY (auteur_id) REFERENCES utilisateur (id)');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('La migration ne rétablit pas le moteur précédent des tables.');
    }
}
