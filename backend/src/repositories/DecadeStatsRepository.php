<?php

/*
 * DecadeStatsRepository.php (Υποσύστημα ΣΤ: στατιστικά)
 *
 * Στατιστικά κάθε παίκτη ανά δεκαετία (πίνακας user_decade_stats): πόσους γύρους έπαιξε,
 * πόσους πόντους πήρε, πόσο έπεσε έξω κατά μέσο όρο, και αν πέφτει «πιο πριν» ή «πιο μετά»
 * (sum_signed_diff). Ενημερώνονται σε κάθε αποκάλυψη γύρου (το καλεί η GameEngine).
 */

class DecadeStatsRepository
{
    /*
     * Το ερώτημα της ανακατασκευής (FR-30). Με ένα INSERT ... SELECT η MySQL φτιάχνει όλες τις γραμμές μαζί:
     * - παίρνει κάθε πραγματική απάντηση (όχι τις «κενές», όπου guessed_year IS NULL)
     * - μόνο από γύρους που έχουν αποκαλυφθεί (revealed_at), όπως και το recordRound
     * - τις ομαδοποιεί ανά (παίκτης, δεκαετία της φωτογραφίας) και αθροίζει
     * Η διαφορά με πρόσημο (guessed_year - year): θετική = είπε μεταγενέστερη χρονιά.
     */
    private const REBUILD_SQL = 'INSERT INTO user_decade_stats
            (user_id, decade, rounds_played, total_points, sum_diff, sum_signed_diff, exact_hits, created_at, updated_at)
        SELECT g.user_id, p.decade, COUNT(*), SUM(g.points), SUM(g.diff),
            SUM(CAST(g.guessed_year AS SIGNED) - CAST(p.year AS SIGNED)), SUM(g.diff = 0), ?, ?
        FROM guesses g
        JOIN rounds r ON r.id = g.round_id
        JOIN photos p ON p.id = r.photo_id
        WHERE g.guessed_year IS NOT NULL AND r.revealed_at IS NOT NULL
        GROUP BY g.user_id, p.decade';

    private Database $db;
    private Clock $clock;
    private GuessRepository $guesses;

    public function __construct(Database $db, Clock $clock, GuessRepository $guesses)
    {
        $this->db = $db;
        $this->clock = $clock;
        $this->guesses = $guesses;
    }

    /**
     * Προσθέτει στα στατιστικά τις απαντήσεις ενός γύρου.
     * Όσοι δεν απάντησαν (κενή απάντηση) δεν μετράνε.
     */
    public function recordRound(Round $round, Photo $photo): void
    {
        foreach ($this->guesses->realAnswersOf($round) as $guess) {
            $this->addGuess($guess, $photo);
        }
    }

    /**
     * Μία απάντηση. Το "ON DUPLICATE KEY UPDATE" της MySQL σημαίνει: αν δεν υπάρχει ακόμα γραμμή
     * για (παίκτης, δεκαετία) τη φτιάχνει, αλλιώς αυξάνει τους μετρητές.
     * Το VALUES(total_points) είναι η τιμή που πήγαμε να βάλουμε στο INSERT.
     */
    private function addGuess(array $guess, Photo $photo): void
    {
        // θετικό = είπε μεταγενέστερη χρονιά, αρνητικό = είπε παλαιότερη
        $signedDiff = (int) $guess['guessed_year'] - $photo->year();
        $exact = (int) $guess['diff'] === 0 ? 1 : 0;
        $now = $this->clock->dateTime();
        $this->db->run(
            'INSERT INTO user_decade_stats
                 (user_id, decade, rounds_played, total_points, sum_diff, sum_signed_diff, exact_hits, created_at, updated_at)
             VALUES (?, ?, 1, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE rounds_played = rounds_played + 1,
                 total_points = total_points + VALUES(total_points), sum_diff = sum_diff + VALUES(sum_diff),
                 sum_signed_diff = sum_signed_diff + VALUES(sum_signed_diff),
                 exact_hits = exact_hits + VALUES(exact_hits), updated_at = VALUES(updated_at)',
            [$guess['user_id'], $photo->decade(), $guess['points'], $guess['diff'], $signedDiff, $exact, $now, $now]
        );
    }

    /**
     * Τα στατιστικά ενός παίκτη, μία γραμμή για κάθε δεκαετία που έχει παίξει, από την παλαιότερη.
     */
    public function rowsOf(User $user): array
    {
        return $this->db->all(
            'SELECT decade, rounds_played, total_points, sum_diff, sum_signed_diff, exact_hits
             FROM user_decade_stats WHERE user_id = ? ORDER BY decade',
            [$user->id()]
        );
    }

    /**
     * Η μέση απόκλιση (σε χρόνια) ΟΛΩΝ των παικτών σε κάθε δεκαετία, για σύγκριση.
     * Επιστρέφει πίνακα δεκαετία => μέση απόκλιση, π.χ. [1950 => 6.2, 1960 => 5.8].
     * Διαιρούμε το άθροισμα των αποκλίσεων με το άθροισμα των γύρων (όχι μέσο όρο των μέσων όρων),
     * ώστε όποιος έπαιξε περισσότερους γύρους να μετράει περισσότερο.
     */
    public function averageDiffOfAll(): array
    {
        $rows = $this->db->all(
            'SELECT decade, SUM(sum_diff) / SUM(rounds_played) AS avg_diff
             FROM user_decade_stats WHERE rounds_played > 0 GROUP BY decade'
        );
        $averages = [];
        foreach ($rows as $row) {
            $averages[(int) $row['decade']] = round((float) $row['avg_diff'], 1);
        }
        return $averages;
    }

    /**
     * FR-30: ξαναϋπολογίζει ΟΛΑ τα στατιστικά από την αρχή, από τον πίνακα guesses
     * (που είναι η «αλήθεια»: εκεί είναι γραμμένη κάθε απάντηση). Το τρέχει το scripts/rebuild_stats.php.
     * Επιστρέφει πόσες γραμμές (παίκτης, δεκαετία) γράφτηκαν.
     */
    public function rebuildAll(): int
    {
        $this->db->begin();
        $this->db->run('DELETE FROM user_decade_stats');
        $this->db->run(self::REBUILD_SQL, [$this->clock->dateTime(), $this->clock->dateTime()]);
        $this->db->commit();
        return (int) $this->db->value('SELECT COUNT(*) FROM user_decade_stats');
    }
}
