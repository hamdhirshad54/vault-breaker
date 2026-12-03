-- Run this ONCE on an existing Vault Breaker database.
USE vault_breaker;
ALTER TABLE agents
    ADD COLUMN totp_secret VARCHAR(64) DEFAULT NULL,
    ADD COLUMN totp_enabled TINYINT(1) NOT NULL DEFAULT 0;
