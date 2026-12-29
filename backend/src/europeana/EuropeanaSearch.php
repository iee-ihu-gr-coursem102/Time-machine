<?php

/*
 * EuropeanaSearch.php (Υποσύστημα Ε: πακέτα, FR-21)
 *
 * Η αναζήτηση στην Europeana από τον επεξεργαστή πακέτων. Ο χρήστης διαλέγει φίλτρα:
 *   category  το slug μιας κατηγορίας μας (π.χ. "street"): ψάχνουμε με τις ετικέτες της
 *   country   χώρα, όπως τη γράφει η Europeana (π.χ. "Greece")
 *   decade    δεκαετία (π.χ. 1950), ή 0 για όλα τα χρόνια του παιχνιδιού
 *   text      ελεύθερο κείμενο
 * Επιστρέφουμε μόνο τεκμήρια που περνούν τους κανόνες του FR-06 (μία καθαρή χρονιά και εικόνα).
 * Η κλήση γίνεται ΜΟΝΟ από το backend: ο browser δεν βλέπει ποτέ το κλειδί μας.
 */

class EuropeanaSearch
{
    // πόσα τεκμήρια ζητάμε σε κάθε σελίδα
    public const PAGE_SIZE = 24;

    private EuropeanaClient $europeana;
    private CategoryRepository $categories;
    private ProviderRepository $providers;

    public function __construct(EuropeanaClient $europeana, CategoryRepository $categories, ProviderRepository $providers)
    {
        $this->europeana = $europeana;
        $this->categories = $categories;
        $this->providers = $providers;
    }

    /**
     * Μία σελίδα αποτελεσμάτων. Το $cursor είναι '*' για την πρώτη σελίδα,
     * και μετά ό,τι επέστρεψε η προηγούμενη σελίδα στο nextCursor.
     */
    public function search(array $filters, string $cursor): array
    {
        try {
            $page = $this->europeana->search($this->makeQuery($filters), self::PAGE_SIZE, $cursor);
        } catch (RuntimeException $error) {
            // η Europeana δεν απάντησε: 502 = «ο server που ρωτήσαμε δεν απάντησε σωστά»
            throw new ApiError(502, 'Η Europeana δεν απαντά αυτή τη στιγμή. Δοκίμασε ξανά σε λίγο.');
        }
        $items = [];
        foreach ($page->items() as $item) {
            if ($item->isUsable()) {
                $items[] = $item->searchData();
            }
        }
        return ['total' => $page->total(), 'nextCursor' => $page->nextCursor(), 'items' => $items];
    }

    /**
     * Χτίζει την αναζήτηση από τα φίλτρα. Ό,τι φίλτρο είναι κενό, απλώς δεν μπαίνει.
     */
    private function makeQuery(array $filters): EuropeanaQuery
    {
        $query = new EuropeanaQuery();
        $query->onlyPhotos();
        $decade = (int) $filters['decade'];
        // χωρίς δεκαετία: όλα τα χρόνια που παίζουμε (1850 έως 1999)
        $query->years($decade > 0 ? $decade : Photo::MIN_YEAR, $decade > 0 ? $decade + 9 : Photo::MAX_YEAR);
        $this->addCategory($query, $filters['category']);
        if ($filters['country'] !== '') {
            $query->country($filters['country']);
        }
        $query->text($filters['text']);
        $query->excludeProviders($this->providers->blockedNames());
        return $query;
    }

    /**
     * Η κατηγορία γίνεται «μία από αυτές τις ετικέτες της Europeana».
     */
    private function addCategory(EuropeanaQuery $query, string $slug): void
    {
        if ($slug === '') {
            return;
        }
        $found = $this->categories->forHarvest([$slug]);
        if (count($found) === 0) {
            throw new ApiError(422, 'Δεν υπάρχει αυτή η κατηγορία.', ['category' => ['Δεν υπάρχει αυτή η κατηγορία.']]);
        }
        $query->concepts($found[0]->conceptIds());
    }
}
