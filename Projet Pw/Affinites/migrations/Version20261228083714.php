<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261228083714 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE coeur DROP FOREIGN KEY FK_D9AA89BD79E92E8C');
        $this->addSql('ALTER TABLE coeur DROP FOREIGN KEY FK_D9AA89BDA4F84F6E');
        $this->addSql('ALTER TABLE coeur ADD CONSTRAINT FK_D9AA89BD79E92E8C FOREIGN KEY (emetteur_id) REFERENCES profil (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE coeur ADD CONSTRAINT FK_D9AA89BDA4F84F6E FOREIGN KEY (destinataire_id) REFERENCES profil (id) ON DELETE CASCADE');
        $this->addSql('CREATE UNIQUE INDEX coeur_unique ON coeur (emetteur_id, destinataire_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE coeur DROP FOREIGN KEY FK_D9AA89BD79E92E8C');
        $this->addSql('ALTER TABLE coeur DROP FOREIGN KEY FK_D9AA89BDA4F84F6E');
        $this->addSql('DROP INDEX coeur_unique ON coeur');
        $this->addSql('ALTER TABLE coeur ADD CONSTRAINT FK_D9AA89BD79E92E8C FOREIGN KEY (emetteur_id) REFERENCES profil (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE coeur ADD CONSTRAINT FK_D9AA89BDA4F84F6E FOREIGN KEY (destinataire_id) REFERENCES profil (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
    }
}
