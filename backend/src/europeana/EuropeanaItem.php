<?php

/*
* EuropeanaItem.php (Υποσύστημα Β: Europeana)
*
* Ένα τεκμήριο όπως ήρθε από την Europeana. Το αντικείμενο ξέρει να μας πει αν κάνει για το
* παιχνίδι (isUsable) και να δώσει τα στοιχεία του για τη βάση μας.
*
* Κρατάμε ΜΟΝΟ τεκμήρια που:
* - έχουν ακριβώς μία χρονιά, με 4 ψηφία (π.χ. "1955", όχι "19520625" ή δύο χρονιές)
* - η χρονιά είναι μέσα στα χρόνια του παιχνιδιού (1850-1999)
* - έχουν εικόνα
*
* Το τεκμήριο έχει και ένα πεδίο guid, που περιέχει το κλειδί μας. Δεν το διαβάζουμε ΠΟΤΕ.
*/
class EuropeanaItem
{
    // το τεκμήριο όπως ήρθε (η Europeana δίνει τα περισσότερα πεδία σαν λίστες, π.χ. "title": ["..."])
    private array $raw;
    public function __construct(array $raw)
    {
        $this->raw = $raw;
    }
    /**
     * Κάνει για το παιχνίδι; (μία καθαρή χρονιά, εικόνα και id)
     */
    public function isUsable(): bool
    {
        return $this->year() !== null && $this->imageUrl() !== null && !empty($this->raw['id']);
    }
    public function id(): string
    {
        return $this->raw['id'];
    }
    /**
     * Η χρονιά του τεκμηρίου, ή null αν δεν είναι μία καθαρή χρονιά μέσα στα όρια.
     */
    public function year(): ?int
    {
        $years = $this->raw['year'] ?? [];
        if (!is_array($years) || count($years) !== 1) {
            return null;
        }
        // ακριβώς 4 ψηφία (το "19520625" απορρίπτεται εδώ)
        if (preg_match('/^\d{4}$/', (string) $years[0]) !== 1) {
            return null;
        }
        $year = (int) $years[0];
        if ($year < Photo::MIN_YEAR || $year > Photo::MAX_YEAR) {
            return null;
        }
        return $year;
    }
    /**
     * Η εικόνα: προτιμάμε τη μεγάλη (edmIsShownBy), αλλιώς τη μικρογραφία (edmPreview).
     */
    public function imageUrl(): ?string
    {
        return $this->first('edmIsShownBy') ?? $this->first('edmPreview');
    }
    public function providerName(): string
    {
        return $this->first('dataProvider') ?? 'Άγνωστος φορέας';
    }
    /**
     * Τη διεύθυνση στην Europeana τη φτιάχνουμε από το id (ΟΧΙ από το guid, που έχει μέσα το κλειδί μας).
     */
    public function europeanaUrl(): string
    {
        return 'https://www.europeana.eu/item' . $this->raw['id'];
    }
    /**
     * Οι αριθμοί των ετικετών της Europeana, π.χ. από
     * "http://data.europeana.eu/concept/3337" κρατάμε το 3337. Τις άλλες διευθύνσεις τις αγνοούμε.
     */
    public function conceptIds(): array
    {
        $ids = [];
        foreach ($this->raw['edmConcept'] ?? [] as $uri) {
            if (preg_match('#^http://data\.europeana\.eu/concept/(\d+)$#', (string) $uri, $match) === 1) {
                $ids[] = (int) $match[1];
            }
        }
        return $ids;
    }
    /**
     * Τίτλος και περιγραφή μαζί, για να ψάξουμε μέσα τους λέξεις-κλειδιά (βλ. RelevanceScorer).
     */
    public function text(): string
    {
        $title = implode(' ', (array) ($this->raw['title'] ?? []));
        $description = implode(' ', (array) ($this->raw['dcDescription'] ?? []));
        return mb_substr($title . ' ' . $description, 0, 2000);
    }
    /**
     * Οι τιμές για το INSERT στον πίνακα photos (με τη σειρά που τις θέλει το PhotoRepository).
     * Πρέπει να καλείται μόνο αν isUsable() === true.
     */
    public function photoValues(): array
    {
        $year = $this->year();
        return [
            $this->raw['id'],
            // το ?? σημαίνει: αν δεν υπάρχει τίτλος, γράψε «Χωρίς τίτλο»
            mb_substr($this->first('title') ?? 'Χωρίς τίτλο', 0, 500),
            $year,
            intdiv($year, 10) * 10, // η δεκαετία, π.χ. 1957 -> 1950
            $this->first('country'),
            $this->first('rights'),
            $this->europeanaUrl(),
            $this->imageUrl(),
        ];
    }
    /**
     * Τα στοιχεία για τα αποτελέσματα της αναζήτησης στον επεξεργαστή πακέτων (FR-21).
     * Πρέπει να καλείται μόνο αν isUsable() === true.
     * Το imageUrl ο browser ΔΕΝ το ανοίγει κατευθείαν: ζητάει τη μικρογραφία από το δικό μας backend.
     */
    public function searchData(): array
    {
        return [
            'europeanaId' => $this->raw['id'],
            'title' => mb_substr($this->first('title') ?? 'Χωρίς τίτλο', 0, 500),
            'year' => $this->year(),
            'country' => $this->first('country'),
            'provider' => $this->providerName(),
            'imageUrl' => $this->imageUrl(),
            'europeanaUrl' => $this->europeanaUrl(),
        ];
    }
    /**
     * Η πρώτη τιμή ενός πεδίου (ή null αν δεν υπάρχει ή είναι κενή).
     */
    private function first(string $field): ?string
    {
        $value = $this->raw[$field] ?? null;
        if (is_array($value)) {
            $value = $value[0] ?? null;
        }
        if ($value === null || $value === '') {
            return null;
        }
        return (string) $value;
    }
}
