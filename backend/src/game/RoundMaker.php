<?php

/*
 * RoundMaker.php (Υποσύστημα Δ)
 *
 * Φτιάχνει ΟΛΟΥΣ τους γύρους μαζί, τη στιγμή που ο host πατάει «Έναρξη».
 * Έτσι κατά τη διάρκεια του παιχνιδιού δεν χρειάζεται να κατεβάσουμε τίποτα
 * (το poll κάθε δευτερόλεπτο πρέπει να είναι γρήγορο).
 */

class RoundMaker
{
    // παίρνουμε μερικές φωτογραφίες παραπάνω, γιατί κάποιες εικόνες μπορεί να μην κατεβαίνουν
    private const SPARE_PHOTOS = 5;

    private RoundRepository $rounds;
    private PhotoRepository $photos;
    private ImageStore $images;
    // οι πηγές φωτογραφιών, π.χ. ['random' => RandomPhotoSource, 'category' => ..., 'pack' => ...]
    private array $sources;

    public function __construct(RoundRepository $rounds, PhotoRepository $photos, ImageStore $images, array $sources)
    {
        $this->rounds = $rounds;
        $this->photos = $photos;
        $this->images = $images;
        $this->sources = $sources;
    }

    /**
     * Γράφει τους γύρους στη βάση. Επιστρέφει πόσους γύρους έφτιαξε
     * (μπορεί να είναι λιγότεροι από όσους ζητήθηκαν, αν δεν βρέθηκαν αρκετές φωτογραφίες).
     */
    public function prepare(Game $game): int
    {
        // η πηγή που διάλεξε ο χρήστης. Δεν ξέρουμε (ούτε μας νοιάζει) ποια κλάση είναι:
        // ξέρουμε μόνο ότι είναι PhotoSource, άρα έχει τη μέθοδο pick().
        $source = $this->sources[$game->source()];
        $candidates = $source->pick($game, $game->totalRounds() + self::SPARE_PHOTOS);
        $photos = $this->keepDownloadable($candidates, $game->totalRounds());
        $number = 1;
        foreach ($photos as $photo) {
            $this->rounds->create($game, $number, $photo);
            $this->photos->countPlayed($photo);
            $number++;
        }
        return count($photos);
    }

    /**
     * Κρατάει μόνο τις φωτογραφίες που η εικόνα τους κατεβαίνει κανονικά (έως $count).
     * Το ensure() την κατεβάζει τώρα, ώστε στο παιχνίδι να φορτώνει αμέσως.
     */
    private function keepDownloadable(array $candidates, int $count): array
    {
        $good = [];
        foreach ($candidates as $photo) {
            if (count($good) < $count && $this->images->ensure($photo)) {
                $good[] = $photo;
            }
        }
        return $good;
    }
}
