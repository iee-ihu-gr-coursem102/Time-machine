<?php
/*
* ProviderRepository.php (Υποσύστημα Β)
*
* Οι φορείς (μουσεία, αρχεία) που δίνουν τις φωτογραφίες στην Europeana, πίνακας providers.
* Κάθε φορέας έχει «βαθμό εμπιστοσύνης» (trust):
* trusted = τον εμπιστευόμαστε (παίρνει +1 πόντο σχετικότητας)
* neutral = κανονικός
* blocked = δεν θέλουμε ποτέ φωτογραφίες του (π.χ. φωτογραφίες μόδας χωρίς σωστές χρονιές)
*/
class ProviderRepository
{
    public const TRUSTED = 'trusted';
    public const NEUTRAL = 'neutral';
    public const BLOCKED = 'blocked';
    private Database $db;
    private Clock $clock;
    public function __construct(Database $db, Clock $clock)
    {
        $this->db = $db;
        $this->clock = $clock;
    }
    /**
     * Ο φορέας με αυτό το όνομα, σαν ['id' => ..., 'trust' => ...].
     * Αν δεν υπάρχει, τον προσθέτουμε σαν neutral.
     */
    public function findOrCreate(string $name): array
    {
        $name = mb_substr($name, 0, 255);
        $provider = $this->db->one('SELECT id, trust FROM providers WHERE name = ?', [$name]);
        if ($provider === null) {
            $this->db->run(
                'INSERT INTO providers (name, trust, created_at, updated_at) VALUES (?, ?, ?, ?)',
                [$name, self::NEUTRAL, $this->clock->dateTime(), $this->clock->dateTime()]
            );
            $provider = $this->db->one('SELECT id, trust FROM providers WHERE name = ?', [$name]);
        }
        return $provider;
    }
    /**
     * Τα ονόματα των μπλοκαρισμένων φορέων (για να τους αποκλείσουμε από την αναζήτηση).

     *public function blockedNames(): array
     *{
     *return $this->db->column('SELECT name FROM providers WHERE trust = ?', [self::BLOCKED]);
     *}
     */
    /**
     * Μπλοκάρει έναν φορέα (τον φτιάχνει αν δεν υπάρχει).
     */
    public function block(string $name): void
    {
        $this->db->run(
            'INSERT INTO providers (name, trust, created_at, updated_at) VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE trust = VALUES(trust)',
            [$name, self::BLOCKED, $this->clock->dateTime(), $this->clock->dateTime()]
        );
    }
}
