<?php

/*
 * ReportService.php
 *
 * Η αναφορά λάθους για μια φωτογραφία:
 *   1. κάθε χρήστης αναφέρει μια φωτογραφία μόνο μία φορά (αλλιώς 409)
 *   2. γράφουμε την αναφορά και ενημερώνουμε το πλήθος αναφορών της φωτογραφίας
 *   3. στις EXCLUDE_AFTER αναφορές (από διαφορετικούς χρήστες) η φωτογραφία γίνεται excluded
 *      και δεν ξαναμπαίνει σε γύρους, μέχρι να την ελέγξει ο διαχειριστής
 */

class ReportService
{
    // οι λόγοι που μπορεί να διαλέξει ο παίκτης (ίδιοι και στη φόρμα του frontend)
    public const REASONS = ['wrong_year', 'wrong_category', 'broken_image', 'inappropriate'];
    // μετά από τόσες αναφορές η φωτογραφία βγαίνει αυτόματα από τα παιχνίδια
    public const EXCLUDE_AFTER = 3;

    private Database $db;
    private ReportRepository $reports;
    private PhotoRepository $photos;

    public function __construct(Database $db, ReportRepository $reports, PhotoRepository $photos)
    {
        $this->db = $db;
        $this->reports = $reports;
        $this->photos = $photos;
    }

    /**
     * Ο χρήστης αναφέρει τη φωτογραφία. Επιστρέφει true αν η φωτογραφία μόλις αποκλείστηκε.
     * Όλα γίνονται μέσα σε transaction: είτε γράφονται όλα είτε τίποτα.
     */
    public function report(User $user, Photo $photo, string $reason, string $comment): bool
    {
        if ($this->reports->hasReported($user, $photo)) {
            throw new ApiError(409, 'Έχεις ήδη αναφέρει αυτή τη φωτογραφία.');
        }
        $this->db->begin();
        $this->reports->add($user, $photo, $reason, $comment);
        $count = $this->reports->countFor($photo);
        $this->photos->setReportCount($photo, $count);

        $excluded = $count >= self::EXCLUDE_AFTER;
        if ($excluded) {
            $this->photos->exclude($photo);
        }
        $this->db->commit();
        return $excluded;
    }
}
