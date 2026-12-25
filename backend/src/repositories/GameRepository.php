<?php
/*
* GameRepository.php (Υποσυστήματα Γ και Δ)
*
* Διαβάζει και γράφει τον πίνακα games. Επιστρέφει αντικείμενα Game.
*
* Κάθε αλλαγή στο παιχνίδι αυξάνει το version του κατά 1. Έτσι το frontend καταλαβαίνει
* εύκολα ότι κάτι άλλαξε.
*/
class GameRepository
{
    private Database $db;
    private Clock $clock;
    public function __construct(Database $db, Clock $clock)
    {
        $this->db = $db;
        $this->clock = $clock;
    }
    /**
     * Το παιχνίδι με αυτόν τον κωδικό. Αν δεν υπάρχει: σφάλμα 404.
     */
    public function findByCode(string $code): Game
    {
        $row = $this->db->one('SELECT * FROM games WHERE code = ?', [$code]);
        if ($row === null) {
            throw ApiError::notFound();
        }
        return new Game($row);
    }
    /**
     * Το παιχνίδι με αυτό το id (το ξαναδιαβάζουμε μετά από αλλαγές).
     */
    public function find(int $id): Game
    {
        return new Game($this->db->one('SELECT * FROM games WHERE id = ?', [$id]));
    }
    /**
     * Διαβάζει το παιχνίδι ΚΑΙ το «κλειδώνει» (FOR UPDATE) μέχρι το commit.
     * Αν έρθουν δύο αιτήματα μαζί, το δεύτερο περιμένει να τελειώσει το πρώτο.
     * Έτσι δεν μπορεί π.χ. να αλλάξει γύρος δύο φορές. Πρέπει να καλείται μετά από $db->begin().
     */
    public function lock(int $id): Game
    {
        return new Game($this->db->one('SELECT * FROM games WHERE id = ? FOR UPDATE', [$id]));
    }
    public function codeExists(string $code): bool
    {
        return $this->db->value('SELECT COUNT(*) FROM games WHERE code = ?', [$code]) > 0;
    }
    /**
     * Νέο παιχνίδι σε φάση waiting. Επιστρέφει το id του.
     */
    public function create(string $code, User $host, GameSettings $settings): int
    {
        $values = array_merge([$code, $host->id(), Game::WAITING], $settings->values());
        $values[] = $this->clock->dateTime();
        $values[] = $this->clock->dateTime();
        return $this->db->insert(
            'INSERT INTO games (code, host_id, status, mode, total_rounds, round_seconds, max_players,
source, category_id, pack_id, created_at, updated_at)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            $values
        );
    }
    /**
     * Ανοίγει τον γύρο $number: φάση round_active, με το χρονόμετρο να λήγει σε $roundSeconds.
     */
    public function openRound(Game $game, int $number): void
    {
        $endsAt = $this->clock->dateTime($this->clock->now() + $game->roundSeconds());
        $this->db->run(
            'UPDATE games SET status = ?, current_round = ?, phase_ends_at = ?, version = version + 1,
updated_at = ?
WHERE id = ?',
            [Game::ROUND_ACTIVE, $number, $endsAt, $this->clock->dateTime(), $game->id()]
        );
    }
    /**
     * Αλλάζει τη φάση του παιχνιδιού και πότε λήγει (σε δευτερόλεπτα από τώρα, null = δεν λήγει).
     */
    public function setStatus(Game $game, string $status, ?int $secondsFromNow): void
    {
        $endsAt = $secondsFromNow === null ? null : $this->clock->dateTime($this->clock->now() +
            $secondsFromNow);
        $this->db->run(
            'UPDATE games SET status = ?, phase_ends_at = ?, version = version + 1, updated_at = ? WHERE id =
?',
            [$status, $endsAt, $this->clock->dateTime(), $game->id()]
        );
    }
    /**
     * Μπορεί να βρέθηκαν λιγότερες φωτογραφίες από όσους γύρους ζήτησε ο host.
     */
    public function setTotalRounds(Game $game, int $totalRounds): void
    {
        $this->db->run('UPDATE games SET total_rounds = ? WHERE id = ?', [$totalRounds, $game->id()]);
    }
    public function setHost(Game $game, int $userId): void
    {
        $this->db->run('UPDATE games SET host_id = ? WHERE id = ?', [$userId, $game->id()]);
    }
    /**
     * Κάτι άλλαξε (μπήκε ή έφυγε παίκτης): αυξάνουμε το version για να το δει το frontend.
     */
    public function bumpVersion(int $gameId): void
    {
        $this->db->run('UPDATE games SET version = version + 1 WHERE id = ?', [$gameId]);
    }
}
