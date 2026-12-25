<?php
/*
* PlayerRepository.php (Υποσύστημα Γ: lobby)
*
* Οι παίκτες κάθε παιχνιδιού (ο πίνακας game_players): ποιος είναι μέσα, ποιος έφυγε,
* τι σκορ έχει, ποια θέση πήρε στο τέλος.
* Ένας παίκτης που «έφυγε» δεν σβήνεται: απλώς γράφουμε πότε έφυγε (left_at).
*/
class PlayerRepository
{
    private Database $db;
    private Clock $clock;
    public function __construct(Database $db, Clock $clock)
    {
        $this->db = $db;
        $this->clock = $clock;
    }
    public function add(int $gameId, int $userId): void
    {
        $now = $this->clock->dateTime();
        $this->db->run(
            'INSERT INTO game_players (game_id, user_id, last_seen_at, created_at, updated_at) VALUES (?, ?, ?,
?, ?)',
            [$gameId, $userId, $now, $now, $now]
        );
    }
    /**
     * Αν ο χρήστης ήταν ήδη στο παιχνίδι (ή είχε φύγει και ξαναμπαίνει), τον ξαναβάζουμε μέσα
     * και επιστρέφουμε true. Αν δεν είχε μπει ποτέ, επιστρέφουμε false.
     */
    public function rejoin(Game $game, User $user): bool
    {
        $existing = $this->db->one('SELECT id FROM game_players WHERE game_id = ? AND user_id = ?', [$game->id(), $user->id()]);
        if ($existing === null) {
            return false;
        }
        $this->db->run('UPDATE game_players SET left_at = NULL WHERE id = ?', [$existing['id']]);
        return true;
    }
    public function markLeft(Game $game, User $user): void
    {
        $this->db->run(
            'UPDATE game_players SET left_at = ? WHERE game_id = ? AND user_id = ?',
            [$this->clock->dateTime(), $game->id(), $user->id()]
        );
    }
    /**
     * Πόσοι παίκτες είναι ακόμα μέσα (δεν έχουν φύγει).
     */
    public function countActive(Game $game): int
    {
        return (int) $this->db->value(
            'SELECT COUNT(*) FROM game_players WHERE game_id = ? AND left_at IS NULL',
            [$game->id()]
        );
    }
    /**
     * Τα id των χρηστών που είναι ακόμα μέσα, με τη σειρά που μπήκαν.
     */
    public function activeUserIds(Game $game): array
    {
        return $this->db->column(
            'SELECT user_id FROM game_players WHERE game_id = ? AND left_at IS NULL ORDER BY id',
            [$game->id()]
        );
    }
    /**
     * Αν ο χρήστης δεν είναι παίκτης σε αυτό το παιχνίδι (ή έχει φύγει), σταματάμε με 403.
     */
    public function checkIsPlayer(Game $game, User $user): void
    {
        $found = $this->db->value(
            'SELECT COUNT(*) FROM game_players WHERE game_id = ? AND user_id = ? AND left_at IS NULL',
            [$game->id(), $user->id()]
        );
        if ($found == 0) {
            throw new ApiError(403, 'Δεν είσαι παίκτης σε αυτό το παιχνίδι.');
        }
    }
    /**
     * Κρατάμε πότε φάνηκε τελευταία φορά ο παίκτης (σε κάθε poll).
     */
    public function touch(Game $game, User $user): void
    {
        $this->db->run(
            'UPDATE game_players SET last_seen_at = ? WHERE game_id = ? AND user_id = ?',
            [$this->clock->dateTime(), $game->id(), $user->id()]
        );
    }
    /**
     * Προσθέτει στο σκορ κάθε παίκτη τους πόντους της απάντησής του στον γύρο.
     */
    public function addRoundPoints(Game $game, Round $round): void
    {
        $this->db->run(
            'UPDATE game_players gp JOIN guesses g ON g.user_id = gp.user_id
SET gp.score = gp.score + g.points
WHERE gp.game_id = ? AND g.round_id = ?',
            [$game->id(), $round->id()]
        );
    }
    /**
     * Τελική κατάταξη (1ος, 2ος...) με βάση το σκορ.
     */
    public function rankByScore(Game $game): void
    {
        $playerIds = $this->db->column(
            'SELECT id FROM game_players WHERE game_id = ? ORDER BY score DESC, id',
            [$game->id()]
        );
        $rank = 1;
        foreach ($playerIds as $playerId) {
            $this->db->run('UPDATE game_players SET final_rank = ? WHERE id = ?', [$rank, $playerId]);
            $rank++;
        }
    }
    /**
     * Όλοι οι παίκτες (και όσοι έφυγαν) μαζί με το όνομα και το χρώμα τους.
     */
    public function allWithNames(Game $game): array
    {
        return $this->db->all(
            'SELECT gp.*, u.name, u.color FROM game_players gp
JOIN users u ON u.id = gp.user_id
WHERE gp.game_id = ? ORDER BY gp.id',
            [$game->id()]
        );
    }
}
