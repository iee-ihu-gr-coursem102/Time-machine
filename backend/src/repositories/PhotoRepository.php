<?php
/*
* PhotoRepository.php (Υποσύστημα Β: κατάλογος φωτογραφιών)
*
* Ο πίνακας photos: οι φωτογραφίες που έχουμε φέρει από την Europeana. Επιστρέφει αντικείμενα Photo.
*/

class PhotoRepository
{
    private Database $db;
    private Clock $clock;
    public function __construct(Database $db, Clock $clock)
    {
        $this->db = $db;
        $this->clock = $clock;
    }
    /**
     * Η φωτογραφία με αυτό το id, μαζί με το όνομα του φορέα της (ή null).
     * Το LEFT JOIN τη φέρνει ακόμα κι αν δεν έχει φορέα (τότε provider_name = NULL).
     */
    public function find(int $id): ?Photo
    {
        $row = $this->db->one(
            'SELECT p.*, pr.name AS provider_name FROM photos p LEFT JOIN providers pr ON pr.id = p.provider_id
                WHERE p.id = ?',
            [$id]
        );
        return $row === null ? null : new Photo($row);
    }
    /**
     * Το id έρχεται από τη διεύθυνση σαν κείμενο: πρέπει να έχει μόνο ψηφία (ctype_digit), αλλιώς 404.
     */
    public function findOrFail(string $id): Photo
    {
        $photo = ctype_digit($id) ? $this->find((int) $id) : null;
        if ($photo === null) {
            throw ApiError::notFound();
        }
        return $photo;
    }
    /**
     * Η φωτογραφία του γύρου $number ενός παιχνιδιού.
     */
    public function ofRound(Game $game, int $number): ?Photo
    {
        $row = $this->db->one(
            'SELECT p.* FROM rounds r JOIN photos p ON p.id = r.photo_id WHERE r.game_id = ? AND r.number = ?',
            [$game->id(), $number]
        );
        return $row === null ? null : new Photo($row);
    }


    /**
     * Πολλές γραμμές του πίνακα γίνονται λίστα από αντικείμενα Photo.
     */
    public function toPhotos(array $rows): array
    {
        $photos = [];
        foreach ($rows as $row) {
            $photos[] = new Photo($row);
        }
        return $photos;
    }
    public function countActive(): int
    {
        return (int) $this->db->value("SELECT COUNT(*) FROM photos WHERE status = 'active'");
    }
    /**
     * Τυχαίες ενεργές φωτογραφίες που δεν έχουμε κατεβάσει ακόμα την εικόνα τους.
     */
    public function randomWithoutImage(int $limit): array
    {
        return $this->toPhotos($this->db->all(
            "SELECT * FROM photos WHERE status = 'active' AND image_path IS NULL ORDER BY RAND() LIMIT " .
                $limit
        ));
    }
    /**
     * Η εικόνα δεν κατεβαίνει: η φωτογραφία δεν ξαναμπαίνει σε παιχνίδι.
     */
    public function markBroken(Photo $photo): void
    {
        $this->db->run("UPDATE photos SET status = 'broken' WHERE id = ?", [$photo->id()]);
    }
    /**
     * Πολλές αναφορές λάθους (FR-09): η φωτογραφία βγαίνει από τα παιχνίδια.
     * Όλα τα ερωτήματα που διαλέγουν φωτογραφίες για γύρους ζητούν status = 'active'.
     */
    public function exclude(Photo $photo): void
    {
        $this->db->run(
            "UPDATE photos SET status = 'excluded', updated_at = ? WHERE id = ?",
            [$this->clock->dateTime(), $photo->id()]
        );
    }
    /**
     * Η κατάσταση μιας φωτογραφίας: active, excluded (από αναφορές) ή broken (δεν κατεβαίνει).
     */
    public function statusOf(int $photoId): string
    {
        return (string) $this->db->value('SELECT status FROM photos WHERE id = ?', [$photoId]);
    }
    /**
     * Κρατάμε και στη γραμμή της φωτογραφίας πόσες αναφορές έχει (για τη λίστα του διαχειριστή).
     */
    public function setReportCount(Photo $photo, int $count): void
    {
        $this->db->run('UPDATE photos SET report_count = ? WHERE id = ?', [$count, $photo->id()]);
    }
    public function saveImagePath(Photo $photo, string $path): void
    {
        $this->db->run('UPDATE photos SET image_path = ? WHERE id = ?', [$path, $photo->id()]);
        $photo->setImagePath($path);
    }
    public function countPlayed(Photo $photo): void
    {
        $this->db->run('UPDATE photos SET times_played = times_played + 1 WHERE id = ?', [$photo->id()]);
    }
    /**
     * Μπορεί ο χρήστης να δει αυτή τη φωτογραφία; Μόνο αν την έπαιξε σε κάποιο παιχνίδι
     * ΚΑΙ ο γύρος της έχει ήδη αποκαλυφθεί (αλλιώς θα ήταν τρόπος να κλέψει).
     */
    public function wasRevealedTo(User $user, Photo $photo): bool
    {
        $found = $this->db->value(
            'SELECT COUNT(*) FROM rounds r
                JOIN game_players gp ON gp.game_id = r.game_id
                WHERE r.photo_id = ? AND r.revealed_at IS NOT NULL AND gp.user_id = ?',
            [$photo->id(), $user->id()]
        );
        return $found > 0;
    }
    /**
     * Γράφει μια φωτογραφία της Europeana: νέα, ή ενημέρωση αν την έχουμε ήδη
     * (το europeana_id είναι μοναδικό). Επιστρέφει το id της στη βάση μας.
     */
    public function saveFromEuropeana(EuropeanaItem $item, int $providerId): int
    {
        $values = array_merge($item->photoValues(), [
            $providerId,
            $this->clock->dateTime(),
            $this->clock->dateTime()
        ]);
        $this->db->run(
            'INSERT INTO photos (europeana_id, title, year, decade, country, rights, europeana_url,
     image_source_url,
     provider_id, created_at, updated_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE title = VALUES(title), year = VALUES(year), decade = VALUES(decade),
     updated_at = VALUES(updated_at)',
            $values
        );
        return (int) $this->db->value('SELECT id FROM photos WHERE europeana_id = ?', [$item->id()]);
    }

    /**
     * Συνδέει τη φωτογραφία με μια κατηγορία, με τους πόντους σχετικότητας.
     * Αν υπάρχει ήδη η σύνδεση, απλώς αλλάζουμε τους πόντους.
     */
    public function linkToCategory(int $photoId, Category $category, int $points): void
    {
        $this->db->run(
            'INSERT INTO photo_category (photo_id, category_id, relevance_score) VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE relevance_score = VALUES(relevance_score)',
            [$photoId, $category->id(), $points]
        );
    }
}
