<?php
/*
* PhotoHarvester.php (Υποσύστημα Β)
*
* «Γεμίζει» τη βάση μας με φωτογραφίες από την Europeana (το καλεί το scripts/warm_photos.php).
* Για κάθε κατηγορία και για κάθε δεκαετία (1850, 1860, ... 1990) ψάχνουμε φωτογραφίες
* και κρατάμε μόνο όσες:
* - κάνουν για το παιχνίδι (EuropeanaItem::isUsable: μία καθαρή χρονιά, εικόνα)
* - δεν είναι από «μπλοκαρισμένο» φορέα
* - φτάνουν το κατώφλι σχετικότητας της κατηγορίας (RelevanceScorer)
* Ψάχνουμε ανά δεκαετία ώστε να έχουμε φωτογραφίες από όλες τις εποχές.
*/
class PhotoHarvester
{
    // πόσα αποτελέσματα ζητάμε σε κάθε σελίδα (η Europeana δίνει μέχρι 100)
    private const PAGE_SIZE = 100;
    // πόσες σελίδες το πολύ ανά δεκαετία, για να μην κάνουμε άπειρες κλήσεις
    private const MAX_PAGES = 5;
    private EuropeanaClient $europeana;
    private PhotoRepository $photos;
    private ProviderRepository $providers;
    private RelevanceScorer $scorer;
    // μετρητές για το μήνυμα στο τέλος: πόσα τεκμήρια είδαμε και πόσα κρατήσαμε
    private int $seen = 0;
    private int $saved = 0;
    public function __construct(EuropeanaClient $europeana, PhotoRepository $photos, ProviderRepository
    $providers, RelevanceScorer $scorer)
    {
        $this->europeana = $europeana;
        $this->photos = $photos;
        $this->providers = $providers;
        $this->scorer = $scorer;
    }
    public function seen(): int
    {
        return $this->seen;
    }
    public function saved(): int
    {
        return $this->saved;
    }
    /**
     * Μαζεύει έως $perDecade φωτογραφίες για κάθε δεκαετία της κατηγορίας
     * και τυπώνει πόσες βρήκε σε κάθε δεκαετία.
     */
    public function harvestCategory(Category $category, int $perDecade): void
    {
        for ($decade = Photo::MIN_YEAR; $decade <= Photo::MAX_YEAR; $decade = $decade + 10) {
            $savedHere = $this->harvestDecade($category, $decade, $perDecade);
            echo " δεκαετία $decade: $savedHere φωτογραφίες\n";
        }
    }
    /**
     * Μία δεκαετία: διαβάζουμε σελίδες αποτελεσμάτων μέχρι να βρούμε όσες θέλουμε
     * (ή να τελειώσουν οι σελίδες). Επιστρέφει πόσες κρατήσαμε.
     */
    private function harvestDecade(Category $category, int $decade, int $wanted): int
    {
        $query = $this->makeQuery($category, $decade);
        $savedHere = 0;
        $cursor = '*';
        for ($page = 0; $page < self::MAX_PAGES && $cursor !== null && $savedHere < $wanted; $page++) {
            $result = $this->europeana->search($query, self::PAGE_SIZE, $cursor);
            foreach ($result->items() as $item) {
                if ($savedHere < $wanted && $this->harvestItem($item, $category)) {
                    $savedHere++;
                }
            }
            $cursor = $result->nextCursor();
        }
        return $savedHere;
    }
    private function makeQuery(Category $category, int $decade): EuropeanaQuery
    {
        $query = new EuropeanaQuery();
        if ($category->requiresPhoto()) {
            $query->onlyPhotos();
        }
        $query->years($decade, $decade + 9);
        $query->concepts($category->conceptIds());
        $query->excludeProviders($this->providers->blockedNames());
        return $query;
    }
    /**
     * Ελέγχει ένα τεκμήριο και, αν κάνει, το γράφει στη βάση. Επιστρέφει true αν το κράτησε.
     */
    private function harvestItem(EuropeanaItem $item, Category $category): bool
    {
        $this->seen++;
        if (!$item->isUsable()) {
            return false;
        }
        $provider = $this->providers->findOrCreate($item->providerName());
        $points = $this->scorer->score($item, $category, $provider['trust']);
        if (!$this->isAccepted($provider, $points, $category)) {
            return false;
        }
        $photoId = $this->photos->saveFromEuropeana($item, (int) $provider['id']);
        $this->photos->linkToCategory($photoId, $category, $points);
        $this->saved++;
        return true;
    }
    /**
     * Το κρατάμε; Όχι αν ο φορέας είναι μπλοκαρισμένος ή αν δεν φτάνει το κατώφλι της κατηγορίας.
     */
    private function isAccepted(array $provider, int $points, Category $category): bool
    {
        return $provider['trust'] !== ProviderRepository::BLOCKED && $points >= $category->minScore();
    }
}
