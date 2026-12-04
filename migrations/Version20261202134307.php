<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202134307 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        if (!$schema->getTable('commentaire')->hasForeignKey('FK_67F068BCDC7FEBBE')) {
            $this->addSql('ALTER TABLE commentaire ADD CONSTRAINT FK_67F068BCDC7FEBBE FOREIGN KEY (aticle_id) REFERENCES article (id)');
        }
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('La clé étrangère peut avoir été créée par la migration précédente.');
    }
}
