<?php

/*
 * HighScoreRepository.php (Υποσύστημα Δ)
 *
 * Το ρεκόρ (high score) στο solo, πίνακας high_scores. Κρατάμε ένα ρεκόρ για κάθε παίκτη και για
 * κάθε αριθμό γύρων (10 ή 20), γιατί σε 20 γύρους μαζεύεις φυσικά περισσότερους πόντους.
 *
 * Στο τέλος ενός solo παιχνιδιού:
 * 1. γράφουμε στο game_players.previous_best ποιο ήταν το ρεκόρ ΠΡΙΝ από αυτό το παιχνίδι
 *    (για να μπορεί η τελική οθόνη να πει «ξεπέρασες το 2195» ακόμα κι αν ανανεώσει τη σελίδα)
 * 2. αν το σκορ είναι μεγαλύτερο (ή δεν υπήρχε ρεκόρ), το γράφουμε στον πίνακα high_scores
 */

class HighScoreRepository
{
    private Database $db;
    private Clock $clock;

    public function __construct(Database $db, Clock $clock)
    {
        $this->db = $db;
        $this->clock = $clock;
    }

    /**
     * Το καλεί η GameEngine όταν τελειώνει ένα solo παιχνίδι.
     */
    public function recordSoloScore(Game $game): void
    {
        $player = $this->soloPlayer($game);
        $previous = $this->bestScore((int) $player['user_id'], $game->totalRounds());
        $this->db->run('UPDATE game_players SET previous_best = ? WHERE id = ?', [$previous, $player['id']]);
        if ($previous === null || $player['score'] > $previous) {
            $this->save((int) $player['user_id'], $game, (int) $player['score']);
        }
    }

    /**
     * Το ρεκόρ του παίκτη για παιχνίδια με τόσους γύρους (ή null αν δεν έχει παίξει ποτέ).
     */
    public function bestScore(int $userId, int $totalRounds): ?int
    {
        $best = $this->db->value(
            'SELECT best_score FROM high_scores WHERE user_id = ? AND total_rounds = ?',
            [$userId, $totalRounds]
        );
        return $best === null ? null : (int) $best;
    }

    /**
     * Τι δείχνει η τελική οθόνη ενός solo παιχνιδιού: το σκορ, το προηγούμενο ρεκόρ
     * και αν το ξεπέρασε. Αν δεν υπήρχε προηγούμενο ρεκόρ, το πρώτο παιχνίδι μετράει ως ρεκόρ.
     */
    public function soloResult(Game $game): array
    {
        $player = $this->soloPlayer($game);
        $score = (int) $player['score'];
        $previous = $player['previous_best'] === null ? null : (int) $player['previous_best'];
        return [
            'score' => $score,
            'previousBest' => $previous,
            'isNewRecord' => $previous === null || $score > $previous,
        ];
    }

    /**
     * Ο (μοναδικός) παίκτης ενός solo παιχνιδιού, σαν γραμμή του game_players.
     */
    private function soloPlayer(Game $game): array
    {
        return $this->db->one('SELECT * FROM game_players WHERE game_id = ? ORDER BY id LIMIT 1', [$game->id()]);
    }

    /**
     * Γράφει το νέο ρεκόρ. Αν υπάρχει ήδη γραμμή για (παίκτη, γύρους), το ON DUPLICATE KEY UPDATE
     * αλλάζει την παλιά αντί να φτιάξει δεύτερη.
     */
    private function save(int $userId, Game $game, int $score): void
    {
        $this->db->run(
            'INSERT INTO high_scores (user_id, total_rounds, best_score, game_id, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE best_score = VALUES(best_score), game_id = VALUES(game_id),
                 updated_at = VALUES(updated_at)',
            [$userId, $game->totalRounds(), $score, $game->id(), $this->clock->dateTime(), $this->clock->dateTime()]
        );
    }

    /**
     * Όλα τα ρεκόρ ενός παίκτη (για το προφίλ): για 10 και για 20 γύρους, με την ημερομηνία.
     */
    public function recordsOf(User $user): array
    {
        $rows = $this->db->all(
            'SELECT total_rounds, best_score, updated_at FROM high_scores WHERE user_id = ? ORDER BY total_rounds',
            [$user->id()]
        );
        $records = [];
        foreach ($rows as $row) {
            $records[] = [
                'totalRounds' => (int) $row['total_rounds'],
                'bestScore' => (int) $row['best_score'],
                // ημερομηνία ISO 8601, όπως και στα αγαπημένα
                'date' => gmdate('c', strtotime($row['updated_at'] . ' UTC')),
            ];
        }
        return $records;
    }
}
