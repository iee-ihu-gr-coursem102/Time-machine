-- =====================================================================
-- schema.sql
--
-- Όλοι οι πίνακες της βάσης της Χρονομηχανής.
-- Το περνάμε στη βάση με το phpMyAdmin: βάση timemachine → καρτέλα Import.
--
-- "CREATE TABLE IF NOT EXISTS": αν ο πίνακας υπάρχει ήδη, δεν τον πειράζει,
-- άρα μπορεί να τρέξει όσες φορές θέλουμε χωρίς να σβηστούν δεδομένα.
-- =====================================================================

-- ---------------- Λογαριασμοί ----------------

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(40) NOT NULL,
    email VARCHAR(255) NOT NULL,
    password VARCHAR(255) NOT NULL,              -- ΠΟΤΕ ο κωδικός όπως είναι, μόνο το password_hash του
    role VARCHAR(10) NOT NULL DEFAULT 'player',  -- player ή admin
    color VARCHAR(7) NOT NULL DEFAULT '#e8a33d', -- το χρώμα του παίκτη στο παιχνίδι
    is_banned TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY users_email_unique (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Προσπάθειες σύνδεσης και εγγραφής, για το όριο του RateLimiter (μάθημα 8)
CREATE TABLE IF NOT EXISTS rate_limits (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    limit_key VARCHAR(100) NOT NULL,             -- π.χ. "login:127.0.0.1"
    created_at TIMESTAMP NOT NULL,
    PRIMARY KEY (id),
    KEY rate_limits_key_index (limit_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
