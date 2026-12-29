<?php

/*
* ConceptSync.php (Υποσύστημα Β: κατηγορίες, FR-07)
*
* Ενημερώνει τα ονόματα των ετικετών (concepts) των κατηγοριών μας από το Entity API της Europeana.
* Το τρέχει το scripts/sync_concepts.php.
*
* Αν η Europeana δεν έχει ελληνικό (ή αγγλικό) όνομα για μια ετικέτα, κρατάμε αυτό που είχαμε ήδη
* (π.χ. από το categories.json), για να μη «σβήσουμε» ένα όνομα με κενό κείμενο.
*/
class ConceptSync
{
    private EuropeanaClient $europeana;
    private CategoryRepository $categories;
    public function __construct(EuropeanaClient $europeana, CategoryRepository $categories)
    {
        $this->europeana = $europeana;
        $this->categories = $categories;
    }
    /**
     * Περνάει όλες τις ετικέτες. Επιστρέφει ['total' => ..., 'updated' => ..., 'failed' => ...].
     */
    public function syncAll(): array
    {
        $counts = ['total' => 0, 'updated' => 0, 'failed' => 0];
        foreach ($this->categories->allConcepts() as $concept) {
            $counts['total']++;
            $labels = $this->europeana->conceptLabels((int) $concept['concept_id']);
            if ($labels === null) {
                $counts['failed']++;
                continue;
            }
            $this->save($concept, $labels);
            $counts['updated']++;
        }
        return $counts;
    }
    /**
     * Γράφει τα νέα ονόματα. Όπου η Europeana έδωσε κενό, κρατάμε το παλιό όνομα.
     */
    private function save(array $concept, array $labels): void
    {
        $labelEn = $labels['en'] !== '' ? $labels['en'] : $concept['label_en'];
        $labelEl = $labels['el'] !== '' ? $labels['el'] : $concept['label_el'];
        $this->categories->saveConceptLabels((int) $concept['concept_id'], $labelEn, $labelEl);
    }
}
