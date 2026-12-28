<?php

/*
 * FavoriteRepository.php (Υποσύστημα ΣΤ)
 *
 * Τα αγαπημένα (πίνακας favorites): ο παίκτης μπορεί να κρατήσει μια φωτογραφία που του άρεσε,
 * αφού αποκαλυφθεί η χρονιά της (όχι πριν, αλλιώς θα ήταν τρόπος να κλέψει).
 */

class FavoriteRepository
{
    private Database $db;
    private Clock $clock;

    public function __construct(Database $db, Clock $clock)
    {
        $this->db = $db;
        $this->clock = $clock;
    }

    /**
     * Την έχει ο χρήστης στα αγαπημένα του;
     */
    public function has(User $user, int $photoId): bool
    {
        $found = $this->db->value('SELECT COUNT(*) FROM favorites WHERE user_id = ? AND photo_id = ?', [$user->id(), $photoId]);
        return $found > 0;
    }

    /**
     * Τα id όλων των αγαπημένων του χρήστη (τα διαβάζουμε μία φορά, όχι ένα ένα).
     */
    public function photoIdsOf(User $user): array
    {
        return $this->db->column('SELECT photo_id FROM favorites WHERE user_id = ?', [$user->id()]);
    }

    /**
     * Προσθήκη. Το INSERT IGNORE δεν βγάζει σφάλμα αν υπάρχει ήδη (το πατάει δύο φορές).
     */
    public function add(User $user, Photo $photo): void
    {
        $this->db->run(
            'INSERT IGNORE INTO favorites (user_id, photo_id, created_at, updated_at) VALUES (?, ?, ?, ?)',
            [$user->id(), $photo->id(), $this->clock->dateTime(), $this->clock->dateTime()]
        );
    }

    public function remove(User $user, Photo $photo): void
    {
        $this->db->run('DELETE FROM favorites WHERE user_id = ? AND photo_id = ?', [$user->id(), $photo->id()]);
    }

    /**
     * Όλα τα αγαπημένα του χρήστη, τα πιο καινούργια πρώτα, έτοιμα για το frontend.
     */
    public function listFor(User $user): array
    {
        $rows = $this->db->all(
            'SELECT p.*, pr.name AS provider_name, f.created_at AS saved_at
             FROM favorites f
             JOIN photos p ON p.id = f.photo_id
             LEFT JOIN providers pr ON pr.id = p.provider_id
             WHERE f.user_id = ?
             ORDER BY f.created_at DESC, f.id DESC',
            [$user->id()]
        );
        $list = [];
        foreach ($rows as $row) {
            $list[] = $this->favoriteData($row);
        }
        return $list;
    }

    private function favoriteData(array $row): array
    {
        return [
            'photoId' => (int) $row['id'],
            'title' => $row['title'],
            'year' => (int) $row['year'],
            'country' => $row['country'],
            'provider' => $row['provider_name'],
            'europeanaUrl' => $row['europeana_url'],
            'imageUrl' => '/api/photos/' . $row['id'] . '/image',
            // ημερομηνία σε μορφή ISO 8601 (π.χ. 2026-12-04T17:00:00+00:00), τη διαβάζει εύκολα η JavaScript
            'savedAt' => gmdate('c', strtotime($row['saved_at'] . ' UTC')),
        ];
    }
}
