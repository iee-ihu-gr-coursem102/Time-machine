<?php

/*
 * Pack.php (Υποσύστημα Ε: πακέτα, FR-22)
 *
 * Ένα πακέτο φωτογραφιών που έφτιαξε ένας χρήστης (μία γραμμή του πίνακα packs),
 * μαζί με το όνομα του δημιουργού και πόσες φωτογραφίες έχει.
 *
 * Ποιος μπορεί τι:
 *   - να το ΔΕΙ:     ο δημιουργός, ο διαχειριστής, και όλοι αν είναι δημόσιο
 *   - να το ΑΛΛΑΞΕΙ: μόνο ο δημιουργός ή ο διαχειριστής
 */

class Pack
{
    // πόσες φωτογραφίες χρειάζεται τουλάχιστον ένα πακέτο για να παιχτεί (FR-23)
    public const MIN_PHOTOS = 5;

    private int $id;
    private int $userId;
    private string $ownerName;
    private string $title;
    private string $description;
    private bool $isPublic;
    private int $timesPlayed;
    private int $photoCount;
    private string $updatedAt;

    /**
     * @param array $row μια γραμμή του packs, με τις επιπλέον στήλες owner_name και photo_count
     */
    public function __construct(array $row)
    {
        $this->id = (int) $row['id'];
        $this->userId = (int) $row['user_id'];
        $this->ownerName = $row['owner_name'];
        $this->title = $row['title'];
        $this->description = $row['description'];
        $this->isPublic = (bool) $row['is_public'];
        $this->timesPlayed = (int) $row['times_played'];
        $this->photoCount = (int) $row['photo_count'];
        $this->updatedAt = $row['updated_at'];
    }

    public function id(): int
    {
        return $this->id;
    }

    /**
     * Μπορεί ο χρήστης να αλλάξει (ή να διαγράψει) το πακέτο;
     */
    public function canBeEditedBy(User $user): bool
    {
        return $this->userId === $user->id() || $user->isAdmin();
    }

    /**
     * Σταματάει με 403 αν ο χρήστης δεν μπορεί να αλλάξει το πακέτο.
     */
    public function checkCanEdit(User $user): void
    {
        if (!$this->canBeEditedBy($user)) {
            throw new ApiError(403, 'Μόνο ο δημιουργός του πακέτου ή ο διαχειριστής μπορεί να το αλλάξει.');
        }
    }

    /**
     * Σταματάει με 404 αν το πακέτο είναι ιδιωτικό και δεν είναι δικό του.
     * (404 και όχι 403, για να μη μαθαίνει κανείς ποια ιδιωτικά πακέτα υπάρχουν.)
     */
    public function checkCanView(User $user): void
    {
        if (!$this->isPublic && !$this->canBeEditedBy($user)) {
            throw ApiError::notFound();
        }
    }

    /**
     * Τα στοιχεία για το frontend. Το canEdit λέει στη σελίδα αν να δείξει τα κουμπιά επεξεργασίας.
     */
    public function data(User $viewer): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'isPublic' => $this->isPublic,
            'owner' => $this->ownerName,
            'photoCount' => $this->photoCount,
            'minPhotos' => self::MIN_PHOTOS,
            'playable' => $this->photoCount >= self::MIN_PHOTOS,
            'timesPlayed' => $this->timesPlayed,
            'updatedAt' => gmdate('c', strtotime($this->updatedAt . ' UTC')),
            'canEdit' => $this->canBeEditedBy($viewer),
        ];
    }
}
