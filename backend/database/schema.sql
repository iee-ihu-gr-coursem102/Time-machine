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

-- Προσπάθειες σύνδεσης και εγγραφής, για το όριο του RateLimiter
CREATE TABLE IF NOT EXISTS rate_limits (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    limit_key VARCHAR(100) NOT NULL,             -- π.χ. "login:127.0.0.1"
    created_at TIMESTAMP NOT NULL,
    PRIMARY KEY (id),
    KEY rate_limits_key_index (limit_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------- Κατηγορίες  ----------------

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

-- ---------------- Φωτογραφίες  ----------------
-- μουσεία και αρχεία (φορείς). trust: trusted, neutral ή blocked
CREATE TABLE IF NOT EXISTS providers (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    trust VARCHAR(10) NOT NULL DEFAULT 'neutral',
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY providers_name_unique (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS photos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    europeana_id VARCHAR(255) NOT NULL, -- π.χ. "/2021672/resource_document_mauritshuis_670"
    title VARCHAR(500) NOT NULL,
    year SMALLINT UNSIGNED NOT NULL,
    decade SMALLINT UNSIGNED NOT NULL, -- π.χ. 1950 (για να διαλέγουμε γρήγορα ανά δεκαετία)
    country VARCHAR(80) NULL DEFAULT NULL,
    provider_id BIGINT UNSIGNED NULL DEFAULT NULL,
    rights VARCHAR(255) NULL DEFAULT NULL, -- η άδεια χρήσης
    europeana_url VARCHAR(500) NOT NULL,
    image_source_url VARCHAR(1000) NOT NULL, -- από πού κατεβαίνει η εικόνα
    image_path VARCHAR(255) NULL DEFAULT NULL, -- πού την κρατάμε εμείς (μέσα στο storage/)
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    status VARCHAR(10) NOT NULL DEFAULT 'active', -- active, excluded (από αναφορές) ή broken (δεν κατεβαίνει)
    report_count INT UNSIGNED NOT NULL DEFAULT 0,
    times_played INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY photos_europeana_id_unique (europeana_id),
    KEY photos_status_decade_index (status, decade),
    CONSTRAINT photos_provider_id_foreign 
        FOREIGN KEY (provider_id) REFERENCES providers (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- σε ποιες κατηγορίες ανήκει κάθε φωτογραφία (σχέση πολλά-προς-πολλά)
CREATE TABLE IF NOT EXISTS photo_category (
    photo_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NOT NULL,
    relevance_score TINYINT UNSIGNED NOT NULL, -- οι πόντοι του RelevanceScorer
    PRIMARY KEY (photo_id, category_id),
    CONSTRAINT photo_category_category_id_foreign 
        FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE CASCADE,
    CONSTRAINT photo_category_photo_id_foreign 
        FOREIGN KEY (photo_id) REFERENCES photos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- ---------------- Παιχνίδια  ----------------
CREATE TABLE IF NOT EXISTS packs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(80) NOT NULL,
    description VARCHAR(500) NOT NULL DEFAULT '',
    is_public TINYINT(1) NOT NULL DEFAULT 0,
    times_played INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT packs_user_id_foreign 
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pack_photo (
    pack_id BIGINT UNSIGNED NOT NULL,
    photo_id BIGINT UNSIGNED NOT NULL,
    position SMALLINT UNSIGNED NOT NULL, -- η σειρά της φωτογραφίας μέσα στο πακέτο
    PRIMARY KEY (pack_id, photo_id),
    CONSTRAINT pack_photo_pack_id_foreign 
        FOREIGN KEY (pack_id) REFERENCES packs (id) ON DELETE CASCADE,
    CONSTRAINT pack_photo_photo_id_foreign 
        FOREIGN KEY (photo_id) REFERENCES photos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS games (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code CHAR(6) NOT NULL, -- ο κωδικός του lobby, π.χ. K7P2QX
    host_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(15) NOT NULL DEFAULT 'waiting', -- waiting, round_active, reveal, finished, abandoned
    current_round TINYINT UNSIGNED NOT NULL DEFAULT 0,
    phase_ends_at TIMESTAMP NULL DEFAULT NULL, -- πότε λήγει η τωρινή φάση (null = δεν λήγει)
    version INT UNSIGNED NOT NULL DEFAULT 1, -- αυξάνεται σε κάθε αλλαγή
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    total_rounds TINYINT UNSIGNED NOT NULL DEFAULT 10,
    round_seconds SMALLINT UNSIGNED NOT NULL DEFAULT 45,
    reveal_seconds SMALLINT UNSIGNED NOT NULL DEFAULT 15,
    max_players TINYINT UNSIGNED NOT NULL DEFAULT 8,
    source VARCHAR(10) NOT NULL DEFAULT 'random', -- random, category ή pack
    mode VARCHAR(10) NOT NULL DEFAULT 'multi', -- solo (μόνος) ή multi (εναντίον άλλων)
    category_id BIGINT UNSIGNED NULL DEFAULT NULL,
    pack_id BIGINT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY games_code_unique (code),
    KEY games_status_updated_at_index (status, updated_at),
    CONSTRAINT games_category_id_foreign 
        FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE SET NULL,
    CONSTRAINT games_host_id_foreign 
        FOREIGN KEY (host_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT games_pack_id_foreign 
        FOREIGN KEY (pack_id) REFERENCES packs (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS game_players (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    game_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    score INT UNSIGNED NOT NULL DEFAULT 0,
    final_rank TINYINT UNSIGNED NULL DEFAULT NULL, -- 1ος, 2ος... (μόνο στο τέλος)
    last_seen_at TIMESTAMP NULL DEFAULT NULL,
    left_at TIMESTAMP NULL DEFAULT NULL, -- αν έφυγε, πότε
    previous_best INT UNSIGNED NULL DEFAULT NULL, -- solo: το ρεκόρ του ΠΡΙΝ από αυτό το παιχνίδι
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY game_players_game_id_user_id_unique (game_id, user_id),
    CONSTRAINT game_players_game_id_foreign 
        FOREIGN KEY (game_id) REFERENCES games (id) ON DELETE CASCADE,
    CONSTRAINT game_players_user_id_foreign 
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rounds (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    game_id BIGINT UNSIGNED NOT NULL,
    number TINYINT UNSIGNED NOT NULL, -- 1, 2, 3...
    photo_id BIGINT UNSIGNED NOT NULL,
    started_at TIMESTAMP NULL DEFAULT NULL,
    revealed_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY rounds_game_id_number_unique (game_id, number),
    CONSTRAINT rounds_game_id_foreign 
        FOREIGN KEY (game_id) REFERENCES games (id) ON DELETE CASCADE,
    CONSTRAINT rounds_photo_id_foreign 
        FOREIGN KEY (photo_id) REFERENCES photos (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- μία απάντηση ανά παίκτη και γύρο (το UNIQUE το εξασφαλίζει και η βάση)
CREATE TABLE IF NOT EXISTS guesses (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    round_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    guessed_year SMALLINT UNSIGNED NULL DEFAULT NULL, -- null = δεν απάντησε στην ώρα του
    diff SMALLINT UNSIGNED NULL DEFAULT NULL,
    points SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY guesses_round_id_user_id_unique (round_id, user_id),
    CONSTRAINT guesses_round_id_foreign 
        FOREIGN KEY (round_id) REFERENCES rounds (id) ON DELETE CASCADE,
    CONSTRAINT guesses_user_id_foreign 
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------- Ρεκόρ και στατιστικά  ----------------
-- το καλύτερο σκορ στο solo: ένα για κάθε παίκτη και αριθμό γύρων (10 ή 20)
CREATE TABLE IF NOT EXISTS high_scores (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    total_rounds TINYINT UNSIGNED NOT NULL,
    best_score INT UNSIGNED NOT NULL,
    game_id BIGINT UNSIGNED NULL DEFAULT NULL, -- σε ποιο παιχνίδι έγινε το ρεκόρ
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY high_scores_user_id_total_rounds_unique (user_id, total_rounds),
    CONSTRAINT high_scores_game_id_foreign
        FOREIGN KEY (game_id) REFERENCES games (id) ON DELETE SET NULL,
    CONSTRAINT high_scores_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- αθροίσματα ανά παίκτη και δεκαετία, έτοιμα για τη σελίδα στατιστικών
CREATE TABLE IF NOT EXISTS user_decade_stats (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    decade SMALLINT UNSIGNED NOT NULL, -- π.χ. 1950
    rounds_played INT UNSIGNED NOT NULL DEFAULT 0,
    total_points INT UNSIGNED NOT NULL DEFAULT 0,
    sum_diff INT UNSIGNED NOT NULL DEFAULT 0, -- πόσα χρόνια έπεσε έξω συνολικά
    sum_signed_diff INT NOT NULL DEFAULT 0, -- με πρόσημο: θετικό = λέει πιο πρόσφατες χρονιές
    exact_hits INT UNSIGNED NOT NULL DEFAULT 0, -- πόσες φορές βρήκε ακριβώς τη χρονιά
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY user_decade_stats_user_id_decade_unique (user_id, decade),
    CONSTRAINT user_decade_stats_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------- Αγαπημένα  ----------------
-- οι φωτογραφίες που κράτησε κάθε παίκτης (το UNIQUE δεν αφήνει να μπει δύο φορές η ίδια)
CREATE TABLE IF NOT EXISTS favorites (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    photo_id BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY favorites_user_id_photo_id_unique (user_id, photo_id),
    CONSTRAINT favorites_photo_id_foreign
        FOREIGN KEY (photo_id) REFERENCES photos (id) ON DELETE CASCADE,
    CONSTRAINT favorites_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------- Αναφορές λάθους  ----------------

CREATE TABLE IF NOT EXISTS reports (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    photo_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    reason VARCHAR(20) NOT NULL,                 -- wrong_year, wrong_category, broken_image, inappropriate
    comment VARCHAR(300) NOT NULL DEFAULT '',
    status VARCHAR(10) NOT NULL DEFAULT 'open',
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY reports_photo_id_user_id_unique (photo_id, user_id),
    CONSTRAINT reports_photo_id_foreign FOREIGN KEY (photo_id) REFERENCES photos (id) ON DELETE CASCADE,
    CONSTRAINT reports_user_id_foreign FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;