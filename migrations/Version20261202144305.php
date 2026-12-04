<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202144305 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Activer la clé étrangère des commentaires avec InnoDB.';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            !$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform,
            'Cette migration nécessite MySQL.'
        );

        $this->addSql('ALTER TABLE commentaire ENGINE = InnoDB');
        if (!$schema->getTable('commentaire')->hasForeignKey('FK_67F068BCDC7FEBBE')) {
            $this->addSql('ALTER TABLE commentaire ADD CONSTRAINT FK_67F068BCDC7FEBBE FOREIGN KEY (aticle_id) REFERENCES article (id)');
        }
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('La migration ne rétablit pas le moteur précédent de la table.');
    }
}
