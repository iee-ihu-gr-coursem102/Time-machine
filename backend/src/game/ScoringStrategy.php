<?php

/*
 * ScoringStrategy.php (Υποσύστημα Δ: βαθμολογία)
 *
 * Interface για τον τρόπο που μοιράζονται οι πόντοι ενός γύρου («Strategy» pattern).
 * Η GuessService δεν ξέρει τον τύπο: ζητάει απλώς από «μια ScoringStrategy» τους πόντους.
 * Αν θέλουμε κάποτε άλλον τύπο (π.χ. γραμμικό), φτιάχνουμε μια νέα κλάση που υλοποιεί
 * αυτό το interface και την αλλάζουμε σε ένα μόνο σημείο (Services.php), χωρίς να πειράξουμε τίποτα άλλο.
 */

interface ScoringStrategy
{
    /**
     * @param int $diff πόσα χρόνια έπεσε έξω ο παίκτης (μπορεί να είναι και αρνητικό)
     */
    public function points(int $diff): int;
}
