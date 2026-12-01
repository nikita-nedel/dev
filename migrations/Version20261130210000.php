<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261130210000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Attach images to categories, shops and customer profiles';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE category ADD image_id UUID DEFAULT NULL');
        $this->addSql('CREATE INDEX idx_category_image ON category (image_id)');
        $this->addSql('ALTER TABLE category ADD CONSTRAINT fk_category_image
            FOREIGN KEY (image_id) REFERENCES media_asset (id) ON DELETE SET NULL');

        $this->addSql('ALTER TABLE shop ADD logo_id UUID DEFAULT NULL');
        $this->addSql('CREATE INDEX idx_shop_logo ON shop (logo_id)');
        $this->addSql('ALTER TABLE shop ADD CONSTRAINT fk_shop_logo
            FOREIGN KEY (logo_id) REFERENCES media_asset (id) ON DELETE SET NULL');

        $this->addSql('ALTER TABLE customer_profile ADD avatar_id UUID DEFAULT NULL');
        $this->addSql('CREATE INDEX idx_customer_profile_avatar ON customer_profile (avatar_id)');
        $this->addSql('ALTER TABLE customer_profile ADD CONSTRAINT fk_customer_profile_avatar
            FOREIGN KEY (avatar_id) REFERENCES media_asset (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE customer_profile DROP CONSTRAINT fk_customer_profile_avatar');
        $this->addSql('DROP INDEX idx_customer_profile_avatar');
        $this->addSql('ALTER TABLE customer_profile DROP COLUMN avatar_id');

        $this->addSql('ALTER TABLE shop DROP CONSTRAINT fk_shop_logo');
        $this->addSql('DROP INDEX idx_shop_logo');
        $this->addSql('ALTER TABLE shop DROP COLUMN logo_id');

        $this->addSql('ALTER TABLE category DROP CONSTRAINT fk_category_image');
        $this->addSql('DROP INDEX idx_category_image');
        $this->addSql('ALTER TABLE category DROP COLUMN image_id');
    }
}
