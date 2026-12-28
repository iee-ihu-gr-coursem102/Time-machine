<?php

/*
 * DecadeBalancedSource.php (Υποσύστημα Δ)
 *
 * Κοινός κώδικας για τις πηγές που διαλέγουν φωτογραφίες από όλο τον κατάλογο
 * (τυχαίες ή από κατηγορία). Είναι ABSTRACT κλάση: δεν φτιάχνουμε ποτέ αντικείμενο της ίδιας,
 * μόνο των «παιδιών» της (RandomPhotoSource, CategoryPhotoSource), που κληρονομούν (extends) όλο
 * τον κώδικα και γράφουν μόνο τη μέθοδο filter(): ποιες φωτογραφίες επιτρέπονται.
 *
 * Αν διαλέγαμε απλώς τυχαίες φωτογραφίες, θα έβγαιναν κυρίως από τις δεκαετίες που έχουν
 * τις περισσότερες (π.χ. τη δεκαετία του '70). Γι' αυτό κάθε φορά:
 * 1. διαλέγουμε πρώτα μια τυχαία ΔΕΚΑΕΤΙΑ
 * 2. και μετά μια τυχαία φωτογραφία από αυτή τη δεκαετία
 * Αποφεύγουμε επίσης φωτογραφίες που έχει ήδη δει κάποιος από τους παίκτες.
 */

abstract class DecadeBalancedSource implements PhotoSource
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Το WHERE που ισχύει για αυτή την πηγή (το γράφει κάθε «παιδί»).
     * Επιστρέφει [κομμάτι SQL, οι τιμές για τα ?].
     */
    abstract protected function filter(Game $game): array;

    public function pick(Game $game, int $count): array
    {
        $seenIds = $this->photosSeenByPlayers($game);
        $chosen = $this->pickByDecade($game, $count, $seenIds);
        if (count($chosen) < $count) {
            // δεν φτάνουν οι φωτογραφίες που δεν έχουν δει: συμπληρώνουμε και με όσες έχουν δει
            $more = $this->pickByDecade($game, $count - count($chosen), $this->idsOf($chosen));
            $chosen = array_merge($chosen, $more);
        }
        return $chosen;
    }

    /**
     * Διαλέγει έως $count φωτογραφίες, πρώτα τυχαία δεκαετία και μετά τυχαία φωτογραφία της.
     * Κάνουμε το πολύ $count * 3 προσπάθειες, για να μην κολλήσουμε αν δεν υπάρχουν αρκετές.
     */
    private function pickByDecade(Game $game, int $count, array $excludeIds): array
    {
        $decades = $this->availableDecades($game, $excludeIds);
        $chosen = [];
        for ($try = 0; $try < $count * 3 && count($chosen) < $count && count($decades) > 0; $try++) {
            // array_rand: ένα τυχαίο στοιχείο από τη λίστα
            $decade = $decades[array_rand($decades)];
            $skipIds = array_merge($excludeIds, $this->idsOf($chosen));
            $photo = $this->randomPhotoOfDecade($game, $decade, $skipIds);
            if ($photo !== null) {
                $chosen[] = $photo;
            }
        }
        return $chosen;
    }

    /**
     * Ποιες δεκαετίες έχουν φωτογραφίες που μπορούμε να χρησιμοποιήσουμε.
     */
    private function availableDecades(Game $game, array $excludeIds): array
    {
        $filter = $this->filter($game);
        $sql = 'SELECT DISTINCT p.decade FROM photos p WHERE ' . $filter[0] . $this->excludeSql($excludeIds);
        return $this->db->column($sql, array_merge($filter[1], $excludeIds));
    }

    /**
     * Μία τυχαία φωτογραφία της δεκαετίας (ORDER BY RAND() = με τυχαία σειρά), ή null.
     */
    private function randomPhotoOfDecade(Game $game, int $decade, array $skipIds): ?Photo
    {
        $filter = $this->filter($game);
        $sql = 'SELECT p.* FROM photos p WHERE ' . $filter[0] . ' AND p.decade = ?' . $this->excludeSql($skipIds)
            . ' ORDER BY RAND() LIMIT 1';
        $row = $this->db->one($sql, array_merge($filter[1], [$decade], $skipIds));
        return $row === null ? null : new Photo($row);
    }

    /**
     * Το κομμάτι «AND p.id NOT IN (?, ?, ...)» για φωτογραφίες που δεν θέλουμε.
     */
    private function excludeSql(array $ids): string
    {
        if (count($ids) === 0) {
            return '';
        }
        return ' AND p.id NOT IN (' . $this->db->questionMarks($ids) . ')';
    }

    /**
     * Οι φωτογραφίες που έχει ήδη παίξει κάποιος από τους παίκτες του παιχνιδιού.
     */
    private function photosSeenByPlayers(Game $game): array
    {
        return $this->db->column(
            'SELECT DISTINCT r.photo_id FROM rounds r
             JOIN guesses g ON g.round_id = r.id
             WHERE g.user_id IN (SELECT user_id FROM game_players WHERE game_id = ? AND left_at IS NULL)',
            [$game->id()]
        );
    }

    /**
     * Τα id μιας λίστας φωτογραφιών.
     */
    private function idsOf(array $photos): array
    {
        $ids = [];
        foreach ($photos as $photo) {
            $ids[] = $photo->id();
        }
        return $ids;
    }
}
