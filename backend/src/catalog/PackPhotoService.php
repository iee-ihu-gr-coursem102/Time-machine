<?php

/*
 * PackPhotoService.php (Υποσύστημα Ε: πακέτα, FR-23)
 *
 * Οι φωτογραφίες ενός πακέτου: προσθήκη από την αναζήτηση στην Europeana, αφαίρεση και αλλαγή σειράς.
 *
 * Όταν προστίθεται μια φωτογραφία, ΔΕΝ εμπιστευόμαστε τα στοιχεία που στέλνει ο browser (π.χ. τη χρονιά):
 * ο browser στέλνει μόνο το europeana_id, και ρωτάμε εμείς ξανά την Europeana για το τεκμήριο.
 * Μετά το γράφουμε στον κατάλογο (πίνακας photos), ώστε να μπορεί να παιχτεί.
 *
 * Η σειρά είναι η στήλη position του pack_photo: 1, 2, 3, ... χωρίς κενά.
 */
class PackPhotoService
{
    // πόσες φωτογραφίες χωράει ένα πακέτο το πολύ
    public const MAX_PHOTOS = 50;

    private Database $db;
    private EuropeanaClient $europeana;
    private PhotoRepository $photos;
    private ProviderRepository $providers;
    private PackRepository $packs;

    public function __construct(
        Database $db,
        EuropeanaClient $europeana,
        PhotoRepository $photos,
        ProviderRepository $providers,
        PackRepository $packs
    ) {
        $this->db = $db;
        $this->europeana = $europeana;
        $this->photos = $photos;
        $this->providers = $providers;
        $this->packs = $packs;
    }

    /**
     * Προσθέτει στο τέλος του πακέτου μια φωτογραφία της Europeana.
     * Η Europeana ρωτιέται ΠΡΙΝ από το transaction: δεν κρατάμε κλειδωμένο το πακέτο
     * όσο περιμένουμε απάντηση από το internet.
     */
    public function add(Pack $pack, string $europeanaId): void
    {
        $photoId = $this->saveToCatalog($this->fetchItem($europeanaId));
        $this->db->begin();
        $this->packs->lock($pack);
        $ids = $this->packs->photoIds($pack);
        if (in_array($photoId, $ids)) {
            throw new ApiError(409, 'Η φωτογραφία είναι ήδη στο πακέτο.');
        }
        if (count($ids) >= self::MAX_PHOTOS) {
            throw new ApiError(422, 'Ένα πακέτο χωράει έως ' . self::MAX_PHOTOS . ' φωτογραφίες.');
        }
        $this->packs->addPhoto($pack, $photoId, count($ids) + 1);
        $this->db->commit();
    }

    /**
     * Βγάζει μια φωτογραφία από το πακέτο (όχι από τον κατάλογο) και ξαναμετράει τη σειρά.
     */
    public function remove(Pack $pack, int $photoId): void
    {
        $this->db->begin();
        $this->packs->lock($pack);
        $ids = $this->idsWith($pack, $photoId);
        $this->packs->removePhoto($pack, $photoId);
        // array_diff βγάζει τη φωτογραφία, array_values ξαναμετράει τις θέσεις από το 0
        $this->packs->saveOrder($pack, array_values(array_diff($ids, [$photoId])));
        $this->db->commit();
    }

    /**
     * Ανεβάζει ($direction = 'up') ή κατεβάζει ('down') μια φωτογραφία κατά μία θέση.
     * Η πρώτη δεν ανεβαίνει άλλο και η τελευταία δεν κατεβαίνει άλλο: τότε δεν αλλάζει τίποτα.
     */
    public function move(Pack $pack, int $photoId, string $direction): void
    {
        $this->db->begin();
        $this->packs->lock($pack);
        $ids = $this->idsWith($pack, $photoId);
        $index = array_search($photoId, $ids, true);
        $other = $direction === 'up' ? $index - 1 : $index + 1;
        if ($other >= 0 && $other < count($ids)) {
            // η φωτογραφία και η διπλανή της αλλάζουν θέση
            $ids[$index] = $ids[$other];
            $ids[$other] = $photoId;
            $this->packs->saveOrder($pack, $ids);
        }
        $this->db->commit();
    }

    /**
     * Τα ids των φωτογραφιών του πακέτου, με τη σειρά τους. 404 αν η $photoId δεν είναι μέσα.
     */
    private function idsWith(Pack $pack, int $photoId): array
    {
        $ids = $this->packs->photoIds($pack);
        if (!in_array($photoId, $ids, true)) {
            throw ApiError::notFound();
        }
        return $ids;
    }

    /**
     * Ρωτάει την Europeana για το τεκμήριο. Κρατάμε μόνο ό,τι περνά τους κανόνες του FR-06
     * (μία ακριβή χρονιά από το 1850 έως το 1999 και εικόνα).
     */
    private function fetchItem(string $europeanaId): EuropeanaItem
    {
        try {
            $item = $this->europeana->findItem($europeanaId);
        } catch (RuntimeException $error) {
            throw new ApiError(502, 'Η Europeana δεν απαντά αυτή τη στιγμή. Δοκίμασε ξανά σε λίγο.');
        }
        if ($item === null || !$item->isUsable()) {
            throw new ApiError(422, 'Αυτή η φωτογραφία δεν έχει μία ακριβή χρονιά και εικόνα, οπότε δεν μπαίνει στο παιχνίδι.');
        }
        return $item;
    }

    /**
     * Γράφει το τεκμήριο στον κατάλογο (ή το βρίσκει, αν το έχουμε ήδη) και επιστρέφει το id του.
     * Δεν δεχόμαστε φορείς που έχουμε μπλοκάρει, ούτε φωτογραφίες που έχουν βγει από το παιχνίδι.
     */
    private function saveToCatalog(EuropeanaItem $item): int
    {
        $provider = $this->providers->findOrCreate($item->providerName());
        if ($provider['trust'] === ProviderRepository::BLOCKED) {
            throw new ApiError(422, 'Οι φωτογραφίες αυτού του φορέα δεν μπαίνουν στο παιχνίδι.');
        }
        $photoId = $this->photos->saveFromEuropeana($item, (int) $provider['id']);
        if ($this->photos->statusOf($photoId) !== 'active') {
            throw new ApiError(422, 'Αυτή η φωτογραφία έχει βγει από το παιχνίδι (π.χ. μετά από αναφορές λάθους).');
        }
        return $photoId;
    }
}
