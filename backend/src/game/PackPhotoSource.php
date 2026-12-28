<?php

/*
 * PackPhotoSource.php (Υποσύστημα Δ / Ε)
 *
 * Οι φωτογραφίες ενός πακέτου, με τη σειρά που τις έβαλε ο δημιουργός του.
 * Εδώ δεν υπάρχει τυχαία επιλογή, οπότε δεν κληρονομεί την DecadeBalancedSource:
 * υλοποιεί κατευθείαν το interface PhotoSource.
 */

class PackPhotoSource implements PhotoSource
{
    public const NAME = 'pack';

    private Database $db;
    private PhotoRepository $photos;

    public function __construct(Database $db, PhotoRepository $photos)
    {
        $this->db = $db;
        $this->photos = $photos;
    }

    public function pick(Game $game, int $count): array
    {
        $rows = $this->db->all(
            "SELECT p.* FROM pack_photo pp
             JOIN photos p ON p.id = pp.photo_id
             WHERE pp.pack_id = ? AND p.status = 'active'
             ORDER BY pp.position",
            [$game->packId()]
        );
        return $this->photos->toPhotos($rows);
    }
}
