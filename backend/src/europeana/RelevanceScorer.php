<?php
/*
* RelevanceScorer.php (Υποσύστημα Β)
*
* Πόσο ταιριάζει ένα τεκμήριο σε μια κατηγορία; Μοιράζουμε «πόντους σχετικότητας»:
* +2 αν έχει μία από τις ετικέτες (concepts) της κατηγορίας
* +1 αν ο τίτλος ή η περιγραφή έχει μία από τις λέξεις-κλειδιά
* +1 αν ο φορέας είναι από αυτούς που εμπιστευόμαστε (trusted)
* Η φωτογραφία μπαίνει στην κατηγορία μόνο αν φτάσει το κατώφλι της (Category::minScore).
*/
class RelevanceScorer
{
    private const CONCEPT_POINTS = 2;
    private const KEYWORD_POINTS = 1;
    private const TRUSTED_PROVIDER_POINTS = 1;
    public function score(EuropeanaItem $item, Category $category, string $trust): int
    {
        $points = 0;
        // array_intersect: ποια στοιχεία υπάρχουν ΚΑΙ στις δύο λίστες
        if (count(array_intersect($item->conceptIds(), $category->conceptIds())) > 0) {
            $points = $points + self::CONCEPT_POINTS;
        }
        if ($this->hasKeyword($item->text(), $category->keywords())) {
            $points = $points + self::KEYWORD_POINTS;
        }
        if ($trust === ProviderRepository::TRUSTED) {
            $points = $points + self::TRUSTED_PROVIDER_POINTS;
        }
        return $points;
    }
    /**
     * Έχει το κείμενο μία τουλάχιστον από τις λέξεις; (χωρίς να μετράνε κεφαλαία/μικρά)
     */
    private function hasKeyword(string $text, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if ($keyword !== '' && mb_stripos($text, $keyword) !== false) {
                return true;
            }
        }
        return false;
    }
}
