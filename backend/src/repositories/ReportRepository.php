<?php

/*
 * ReportRepository.php
 *
 * Ο πίνακας reports: οι αναφορές λάθους των παικτών για μια φωτογραφία
 * (λάθος χρονιά, λάθος κατηγορία, χαλασμένη εικόνα, ακατάλληλη).
 * Κάθε χρήστης μπορεί να αναφέρει μια φωτογραφία μόνο μία φορά
 * (το εξασφαλίζει και η βάση με το UNIQUE (photo_id, user_id)).
 */

class ReportRepository
{
    private Database $db;
    private Clock $clock;

    public function __construct(Database $db, Clock $clock)
    {
        $this->db = $db;
        $this->clock = $clock;
    }

    /**
     * Έχει ήδη αναφέρει ο χρήστης αυτή τη φωτογραφία;
     */
    public function hasReported(User $user, Photo $photo): bool
    {
        $found = $this->db->value(
            'SELECT COUNT(*) FROM reports WHERE user_id = ? AND photo_id = ?',
            [$user->id(), $photo->id()]
        );
        return $found > 0;
    }

    /**
     * Γράφει μια νέα αναφορά (σε κατάσταση open, δηλαδή «περιμένει τον διαχειριστή»).
     */
    public function add(User $user, Photo $photo, string $reason, string $comment): void
    {
        $this->db->run(
            'INSERT INTO reports (photo_id, user_id, reason, comment, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$photo->id(), $user->id(), $reason, $comment, $this->clock->dateTime(), $this->clock->dateTime()]
        );
    }

    /**
     * Από πόσους διαφορετικούς χρήστες έχει αναφερθεί η φωτογραφία.
     * (Αφού κάθε χρήστης έχει το πολύ μία αναφορά, αρκεί να μετρήσουμε τις γραμμές.)
     */
    public function countFor(Photo $photo): int
    {
        return (int) $this->db->value('SELECT COUNT(*) FROM reports WHERE photo_id = ?', [$photo->id()]);
    }
}
