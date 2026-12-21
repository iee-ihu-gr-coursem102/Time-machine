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

-- ---------------- Κατηγορίες (μάθημα 9) ----------------

-- Θεματικές κατηγορίες (π.χ. «Πόλεις», «Μεταφορές»), με υποκατηγορίες μέσω του parent_id.
-- Τις γεμίζει το scripts/setup_database.php από το database/data/categories.json.
CREATE TABLE IF NOT EXISTS categories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    parent_id BIGINT UNSIGNED NULL DEFAULT NULL,
    slug VARCHAR(40) NOT NULL,                     -- σύντομο όνομα για τον κώδικα, π.χ. "transport"
    name VARCHAR(80) NOT NULL,                     -- το όνομα που βλέπει ο παίκτης
    keywords JSON NOT NULL,                        -- λέξεις-κλειδιά, π.χ. ["street", "οδός"]
    min_score TINYINT UNSIGNED NOT NULL DEFAULT 3, -- πόσο «σχετική» να είναι μια φωτογραφία
    require_photo TINYINT(1) NOT NULL DEFAULT 1,   -- μόνο φωτογραφίες (όχι π.χ. πίνακες ζωγραφικής)
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY categories_slug_unique (slug),
    CONSTRAINT categories_parent_id_foreign
        FOREIGN KEY (parent_id) REFERENCES categories (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Οι ετικέτες (concepts) της Europeana που ανήκουν σε κάθε κατηγορία
CREATE TABLE IF NOT EXISTS category_concepts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id BIGINT UNSIGNED NOT NULL,
    concept_id INT UNSIGNED NOT NULL,
    label_en VARCHAR(120) NOT NULL DEFAULT '',
    label_el VARCHAR(120) NOT NULL DEFAULT '',
    PRIMARY KEY (id),
    UNIQUE KEY category_concepts_unique (category_id, concept_id),
    CONSTRAINT category_concepts_category_id_foreign
        FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
