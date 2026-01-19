<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260119000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create articles table';
    }

    public function up(Schema $schema): void
    {
        // Detect database platform
        $platform = $this->connection->getDatabasePlatform();
        $isSQLite = $platform instanceof \Doctrine\DBAL\Platforms\SQLitePlatform;

        if ($isSQLite) {
            // SQLite-compatible syntax
            $this->addSql('
                CREATE TABLE articles (
                    id VARCHAR(36) NOT NULL,
                    external_id VARCHAR(255) NOT NULL,
                    title VARCHAR(500) NOT NULL,
                    description TEXT NOT NULL,
                    content TEXT NOT NULL,
                    source_name VARCHAR(255) NOT NULL,
                    url VARCHAR(1000) NOT NULL,
                    image_url VARCHAR(1000) DEFAULT NULL,
                    language VARCHAR(10) NOT NULL,
                    published_at DATETIME NOT NULL,
                    created_at DATETIME NOT NULL,
                    updated_at DATETIME NOT NULL,
                    PRIMARY KEY(id)
                )
            ');
        } else {
            // PostgreSQL syntax
            $this->addSql('
                CREATE TABLE articles (
                    id VARCHAR(36) NOT NULL,
                    external_id VARCHAR(255) NOT NULL,
                    title VARCHAR(500) NOT NULL,
                    description TEXT NOT NULL,
                    content TEXT NOT NULL,
                    source_name VARCHAR(255) NOT NULL,
                    url VARCHAR(1000) NOT NULL,
                    image_url VARCHAR(1000) DEFAULT NULL,
                    language VARCHAR(10) NOT NULL,
                    published_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                    created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                    updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                    PRIMARY KEY(id)
                )
            ');
        }

        $this->addSql('CREATE UNIQUE INDEX uniq_external_id ON articles (external_id)');
        $this->addSql('CREATE INDEX idx_external_id ON articles (external_id)');
        $this->addSql('CREATE INDEX idx_language ON articles (language)');
        $this->addSql('CREATE INDEX idx_published_at ON articles (published_at)');

        if (!$isSQLite) {
            $this->addSql('COMMENT ON COLUMN articles.published_at IS \'(DC2Type:datetime_immutable)\'');
            $this->addSql('COMMENT ON COLUMN articles.created_at IS \'(DC2Type:datetime_immutable)\'');
            $this->addSql('COMMENT ON COLUMN articles.updated_at IS \'(DC2Type:datetime_immutable)\'');
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE articles');
    }
}
