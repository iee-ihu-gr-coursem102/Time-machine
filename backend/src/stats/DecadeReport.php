<?php

/*
 * DecadeReport.php (Υποσύστημα ΣΤ: στατιστικά, FR-29)
 *
 * Παίρνει τις γραμμές του user_decade_stats ενός παίκτη και υπολογίζει ό,τι δείχνει η σελίδα /stats:
 *   - για κάθε δεκαετία: γύροι, μέση απόκλιση, μέσοι πόντοι, τάση (πριν ή μετά)
 *   - τα συνολικά (όλες οι δεκαετίες μαζί)
 *   - «πού πέφτεις έξω»: η χειρότερη δεκαετία, η καλύτερη, και η μεγαλύτερη τάση
 *
 * Δεν διαβάζει τη βάση: τα δεδομένα του τα δίνει το StatsController (από το DecadeStatsRepository).
 */

class DecadeReport
{
    // μια δεκαετία μετράει στο «πού πέφτεις έξω» μόνο αν έχει τουλάχιστον τόσους γύρους
    // (με 1 γύρο ο μέσος όρος είναι τύχη, όχι συμπέρασμα)
    public const MIN_ROUNDS = 3;

    // οι δεκαετίες, μία γραμμή η καθεμία (βλ. decadeData)
    private array $decades = [];

    /**
     * @param array $rows        οι γραμμές του user_decade_stats του παίκτη
     * @param array $allAverages δεκαετία => μέση απόκλιση όλων των παικτών
     */
    public function __construct(array $rows, array $allAverages)
    {
        foreach ($rows as $row) {
            $this->decades[] = $this->decadeData($row, $allAverages[(int) $row['decade']] ?? null);
        }
    }

    /**
     * Όλα όσα χρειάζεται η σελίδα, σε έναν πίνακα.
     */
    public function toArray(): array
    {
        return [
            'decades' => $this->decades,
            'worst' => $this->pick('worst'),
            'best' => $this->pick('best'),
            'biggestBias' => $this->pick('bias'),
        ];
    }

    /**
     * Τα συνολικά: πόσους γύρους, μέσοι πόντοι, μέση απόκλιση, ακριβείς απαντήσεις.
     * Τα βγάζουμε αθροίζοντας τις δεκαετίες.
     */
    public function totals(): array
    {
        $rounds = array_sum(array_column($this->decades, 'rounds'));
        $points = array_sum(array_column($this->decades, 'totalPoints'));
        $diff = array_sum(array_column($this->decades, 'sumDiff'));
        return [
            'rounds' => $rounds,
            'avgPoints' => $rounds === 0 ? 0 : (int) round($points / $rounds),
            'avgDiff' => $rounds === 0 ? 0 : round($diff / $rounds, 1),
            'exactHits' => array_sum(array_column($this->decades, 'exactHits')),
        ];
    }

    /**
     * Μία δεκαετία. Η «τάση» (bias) είναι η μέση διαφορά ΜΕ πρόσημο:
     * +5 σημαίνει ότι κατά μέσο όρο λέει 5 χρόνια αργότερα από την πραγματικότητα, -5 νωρίτερα.
     */
    private function decadeData(array $row, ?float $allAverage): array
    {
        $rounds = (int) $row['rounds_played'];
        return [
            'decade' => (int) $row['decade'],
            'rounds' => $rounds,
            'avgDiff' => round($row['sum_diff'] / $rounds, 1),
            'avgPoints' => (int) round($row['total_points'] / $rounds),
            'bias' => (int) round($row['sum_signed_diff'] / $rounds),
            'allPlayersAvgDiff' => $allAverage,
            'exactHits' => (int) $row['exact_hits'],
            // τα αθροίσματα τα κρατάμε για τα συνολικά (totals)
            'totalPoints' => (int) $row['total_points'],
            'sumDiff' => (int) $row['sum_diff'],
        ];
    }

    /**
     * Διαλέγει μία δεκαετία από όσες έχουν αρκετούς γύρους:
     *   'worst' = με τη μεγαλύτερη απόκλιση, 'best' = με τη μικρότερη, 'bias' = με τη μεγαλύτερη τάση.
     * Επιστρέφει null αν καμία δεκαετία δεν έχει αρκετούς γύρους.
     */
    private function pick(string $what): ?array
    {
        $chosen = null;
        foreach ($this->decades as $decade) {
            if ($decade['rounds'] < self::MIN_ROUNDS) {
                continue;
            }
            if ($chosen === null || $this->isBetter($what, $decade, $chosen)) {
                $chosen = $decade;
            }
        }
        return $chosen;
    }

    /**
     * «Κερδίζει» η δεκαετία $a τη $b για αυτό που ψάχνουμε ($what, βλ. pick);
     */
    private function isBetter(string $what, array $a, array $b): bool
    {
        if ($what === 'worst') {
            return $a['avgDiff'] > $b['avgDiff'];
        }
        if ($what === 'best') {
            return $a['avgDiff'] < $b['avgDiff'];
        }
        // abs = απόλυτη τιμή: μετράει το «πόσο», όχι αν είναι νωρίτερα ή αργότερα
        return abs($a['bias']) > abs($b['bias']);
    }
}
