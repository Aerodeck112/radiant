<?php
/**
 * Migrația inițială v1.0.0 — schema completă.
 * Fiecare migrație returnează o funcție care primește Db. Migrațiile rulează o singură dată
 * și sunt înregistrate în tabelul {p}migrations.
 */
defined('RADIANT') || exit;

return static function (Radiant\Db $db): void {
    $o = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $sql = [
        "CREATE TABLE IF NOT EXISTS {p}settings (
            name VARCHAR(100) NOT NULL PRIMARY KEY,
            value MEDIUMTEXT NULL,
            updated_at DATETIME NOT NULL
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(190) NOT NULL UNIQUE,
            name VARCHAR(120) NOT NULL,
            role VARCHAR(20) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            must_change_password TINYINT(1) NOT NULL DEFAULT 0,
            totp_secret_enc TEXT NULL,
            totp_enabled TINYINT(1) NOT NULL DEFAULT 0,
            totp_last_step BIGINT NOT NULL DEFAULT 0,
            recovery_codes TEXT NULL,
            active TINYINT(1) NOT NULL DEFAULT 1,
            failed_count INT NOT NULL DEFAULT 0,
            locked_until DATETIME NULL,
            last_login_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}password_resets (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            token_hash CHAR(64) NOT NULL UNIQUE,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            KEY (user_id)
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}rate_limits (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            rl_key CHAR(64) NOT NULL,
            created_at DATETIME NOT NULL,
            KEY rl (rl_key, created_at)
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}audit_log (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NULL,
            action VARCHAR(60) NOT NULL,
            entity VARCHAR(40) NOT NULL DEFAULT '',
            entity_id VARCHAR(40) NULL,
            details TEXT NULL,
            ip VARCHAR(45) NULL,
            created_at DATETIME NOT NULL,
            KEY (created_at), KEY (user_id)
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}pages (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            type VARCHAR(20) NOT NULL,
            system_key VARCHAR(40) NULL UNIQUE,
            slug VARCHAR(160) NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'draft',
            draft_json MEDIUMTEXT NOT NULL,
            published_json MEDIUMTEXT NULL,
            sort INT NOT NULL DEFAULT 0,
            noindex TINYINT(1) NOT NULL DEFAULT 0,
            validated TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            published_at DATETIME NULL,
            updated_by INT UNSIGNED NULL,
            UNIQUE KEY type_slug (type, slug)
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}page_revisions (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            page_id INT UNSIGNED NOT NULL,
            action VARCHAR(20) NOT NULL,
            data MEDIUMTEXT NOT NULL,
            user_id INT UNSIGNED NULL,
            created_at DATETIME NOT NULL,
            KEY (page_id)
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}media (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            file VARCHAR(190) NOT NULL,
            original_name VARCHAR(190) NOT NULL,
            mime VARCHAR(60) NOT NULL,
            size INT UNSIGNED NOT NULL,
            width INT UNSIGNED NULL,
            height INT UNSIGNED NULL,
            variants TEXT NULL,
            alt VARCHAR(255) NOT NULL DEFAULT '',
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}pipeline_stages (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(60) NOT NULL,
            sort INT NOT NULL DEFAULT 0,
            kind VARCHAR(10) NOT NULL DEFAULT 'open',
            active TINYINT(1) NOT NULL DEFAULT 1
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}contacts (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(190) NULL,
            email_norm VARCHAR(190) NULL UNIQUE,
            phone VARCHAR(40) NULL,
            name VARCHAR(160) NOT NULL DEFAULT '',
            company VARCHAR(160) NOT NULL DEFAULT '',
            job_title VARCHAR(120) NOT NULL DEFAULT '',
            industry VARCHAR(120) NOT NULL DEFAULT '',
            company_size VARCHAR(20) NOT NULL DEFAULT '',
            source VARCHAR(60) NOT NULL DEFAULT '',
            stage_id INT UNSIGNED NULL,
            owner_id INT UNSIGNED NULL,
            next_action VARCHAR(255) NOT NULL DEFAULT '',
            next_action_due DATE NULL,
            marketing_status VARCHAR(20) NOT NULL DEFAULT 'none',
            interests TEXT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            last_activity_at DATETIME NOT NULL,
            KEY (stage_id), KEY (owner_id), KEY (marketing_status), KEY (next_action_due), KEY (phone)
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}requests (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            contact_id INT UNSIGNED NOT NULL,
            type VARCHAR(30) NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'new',
            subject VARCHAR(190) NOT NULL DEFAULT '',
            message TEXT NULL,
            data TEXT NULL,
            diagnostic_result_id INT UNSIGNED NULL,
            source_page VARCHAR(190) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL,
            KEY (contact_id), KEY (type, created_at), KEY (status)
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}contact_notes (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            contact_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NULL,
            kind VARCHAR(20) NOT NULL DEFAULT 'note',
            body TEXT NOT NULL,
            created_at DATETIME NOT NULL,
            KEY (contact_id)
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}diagnostic_versions (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            version INT UNSIGNED NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'draft',
            definition MEDIUMTEXT NOT NULL,
            notes VARCHAR(255) NOT NULL DEFAULT '',
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL,
            published_at DATETIME NULL,
            KEY (status)
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}diagnostic_events (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            version_id INT UNSIGNED NULL,
            event VARCHAR(20) NOT NULL,
            first_choice VARCHAR(20) NULL,
            created_at DATETIME NOT NULL,
            KEY (event, created_at)
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}diagnostic_results (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            version_id INT UNSIGNED NOT NULL,
            contact_id INT UNSIGNED NULL,
            answers MEDIUMTEXT NOT NULL,
            result MEDIUMTEXT NOT NULL,
            created_at DATETIME NOT NULL,
            KEY (contact_id), KEY (created_at)
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}consent_texts (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            purpose VARCHAR(40) NOT NULL,
            version INT UNSIGNED NOT NULL,
            body TEXT NOT NULL,
            created_at DATETIME NOT NULL,
            UNIQUE KEY pv (purpose, version)
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}consents (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            contact_id INT UNSIGNED NOT NULL,
            purpose VARCHAR(40) NOT NULL,
            action VARCHAR(20) NOT NULL,
            text_id INT UNSIGNED NULL,
            source VARCHAR(120) NOT NULL DEFAULT '',
            ip VARCHAR(45) NULL,
            user_agent VARCHAR(255) NULL,
            created_at DATETIME NOT NULL,
            KEY (contact_id)
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}optin_tokens (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            contact_id INT UNSIGNED NOT NULL,
            token_hash CHAR(64) NOT NULL UNIQUE,
            text_id INT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL,
            expires_at DATETIME NOT NULL,
            confirmed_at DATETIME NULL,
            KEY (contact_id)
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}suppressions (
            email_hash CHAR(64) NOT NULL PRIMARY KEY,
            reason VARCHAR(40) NOT NULL,
            created_at DATETIME NOT NULL
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}lists (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            description VARCHAR(255) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}list_members (
            list_id INT UNSIGNED NOT NULL,
            contact_id INT UNSIGNED NOT NULL,
            added_at DATETIME NOT NULL,
            PRIMARY KEY (list_id, contact_id),
            KEY (contact_id)
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}segments (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            rules TEXT NOT NULL,
            created_at DATETIME NOT NULL
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}email_templates (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            subject VARCHAR(190) NOT NULL,
            preheader VARCHAR(190) NOT NULL DEFAULT '',
            body_html MEDIUMTEXT NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}campaigns (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(160) NOT NULL,
            subject VARCHAR(190) NOT NULL,
            preheader VARCHAR(190) NOT NULL DEFAULT '',
            body_html MEDIUMTEXT NOT NULL,
            audience TEXT NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'draft',
            scheduled_at DATETIME NULL,
            queued_at DATETIME NULL,
            completed_at DATETIME NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            KEY (status, scheduled_at)
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}email_queue (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            kind VARCHAR(20) NOT NULL,
            category VARCHAR(30) NOT NULL,
            campaign_id INT UNSIGNED NULL,
            contact_id INT UNSIGNED NULL,
            to_email VARCHAR(190) NOT NULL,
            to_name VARCHAR(160) NOT NULL DEFAULT '',
            subject VARCHAR(190) NOT NULL,
            template VARCHAR(40) NOT NULL DEFAULT '',
            ref_id BIGINT UNSIGNED NULL,
            body_html MEDIUMTEXT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'queued',
            attempts INT NOT NULL DEFAULT 0,
            next_attempt_at DATETIME NOT NULL,
            locked_at DATETIME NULL,
            last_error VARCHAR(255) NULL,
            message_id VARCHAR(190) NULL,
            smtp_response VARCHAR(255) NULL,
            delivery_status VARCHAR(30) NULL,
            delivered_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            sent_at DATETIME NULL,
            UNIQUE KEY camp_contact (campaign_id, contact_id),
            KEY q (status, next_attempt_at),
            KEY (message_id)
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}cron_runs (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            started_at DATETIME NOT NULL,
            finished_at DATETIME NULL,
            status VARCHAR(20) NOT NULL,
            summary VARCHAR(500) NOT NULL DEFAULT ''
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}update_history (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            from_version VARCHAR(20) NOT NULL,
            to_version VARCHAR(20) NOT NULL,
            status VARCHAR(20) NOT NULL,
            message TEXT NULL,
            backup_dir VARCHAR(190) NULL,
            user_id INT UNSIGNED NULL,
            created_at DATETIME NOT NULL,
            finished_at DATETIME NULL
        )$o",
        "CREATE TABLE IF NOT EXISTS {p}redirects (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            source VARCHAR(255) NOT NULL UNIQUE,
            target VARCHAR(255) NOT NULL,
            code SMALLINT NOT NULL DEFAULT 301,
            hits INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL
        )$o",
    ];
    foreach ($sql as $q) {
        $db->pdo->exec($db->sql($q));
    }
};
