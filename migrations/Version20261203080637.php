<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261203080637 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            "INSERT INTO commentaire (hauteur, date, contenu, aticle_id)
             SELECT 'Auteur inconnu', NULL, commentaire, id
             FROM article
             WHERE commentaire IS NOT NULL"
        );
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Les commentaires transférés ne peuvent pas être identifiés de façon fiable.');
    }
}
