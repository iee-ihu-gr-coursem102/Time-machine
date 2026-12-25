<?php
/*
* GuessRepository.php (Υποσύστημα Δ: gameplay)
*
* Οι απαντήσεις των παικτών (ο πίνακας guesses): μία απάντηση ανά παίκτη και γύρο.
* Όποιος δεν απάντησε παίρνει μια «κενή» απάντηση (guessed_year = NULL) με 0 πόντους.
*/
class GuessRepository
{
    private Database $db;
    private Clock $clock;
    public function __construct(Database $db, Clock $clock)
    {
        $this->db = $db;
        $this->clock = $clock;
    }
    /**
     * Γράφει μια απάντηση. Για «κενή» απάντηση το $year και το $diff είναι null και οι πόντοι 0.
     */
    public function add(Round $round, int $userId, ?int $year, ?int $diff, int $points): void
    {
        $now = $this->clock->dateTime();
        $this->db->run(
            'INSERT INTO guesses (round_id, user_id, guessed_year, diff, points, created_at, updated_at)
VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$round->id(), $userId, $year, $diff, $points, $now, $now]
        );
    }
    /**
     *Τα id των χρηστών που έχουν απαντήσει στον γύρο.
     */
    public function userIdsOf(Round $round): array
    {
        return $this->db->column('SELECT user_id FROM guesses WHERE round_id = ?', [$round->id()]);
    }
    /**
     * Η απάντηση του χρήστη σε έναν γύρο (σαν γραμμή του πίνακα), ή null αν δεν απάντησε ακόμα.
     */
    public function of(int $roundId, User $user): ?array
    {
        return $this->db->one('SELECT * FROM guesses WHERE round_id = ? AND user_id = ?', [$roundId, $user->id()]);
    }
    /**
     * Οι απαντήσεις όλων των παικτών στον γύρο, από τους περισσότερους πόντους στους λιγότερους.
     */
    public function resultsWithNames(Round $round): array
    {
        return $this->db->all(
            'SELECT g.*, u.name, u.color FROM guesses g
JOIN users u ON u.id = g.user_id
WHERE g.round_id = ? ORDER BY g.points DESC, g.id',
            [$round->id()]
        );
    }
    /**
     * Μόνο οι πραγματικές απαντήσεις (όχι οι «κενές»), για τα στατιστικά.
     */
    public function realAnswersOf(Round $round): array
    {
        return $this->db->all(
            'SELECT * FROM guesses WHERE round_id = ? AND guessed_year IS NOT NULL',
            [$round->id()]
        );
    }
}
