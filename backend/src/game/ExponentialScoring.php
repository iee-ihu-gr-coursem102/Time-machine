<?php

/*
 * ExponentialScoring.php (Υποσύστημα Δ: βαθμολογία)
 *
 * Ο τύπος που χρησιμοποιούμε (υλοποιεί το interface ScoringStrategy):
 *
 *   πόντοι = 1000 · e^(-διαφορά / 12)
 *
 * όπου διαφορά = πόσα χρόνια έπεσε έξω ο παίκτης. Μερικά παραδείγματα:
 *   διαφορά 0 -> 1000      διαφορά 5 -> 659      διαφορά 12 -> 368
 *   διαφορά 25 -> 125      διαφορά 50 -> 16
 * Δηλαδή όσο πιο κοντά, τόσο περισσότεροι πόντοι, και πέφτουν γρήγορα όσο απομακρύνεσαι.
 */

class ExponentialScoring implements ScoringStrategy
{
    public const MAX_POINTS = 1000;
    private const DECAY_YEARS = 12;

    public function points(int $diff): int
    {
        // exp(x) = e^x, abs = απόλυτη τιμή (το -5 γίνεται 5)
        $points = self::MAX_POINTS * exp(-abs($diff) / self::DECAY_YEARS);
        return (int) round($points);
    }
}
