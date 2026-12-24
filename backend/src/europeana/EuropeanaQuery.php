<?php
/*
* EuropeanaQuery.php (Υποσύστημα Β: Europeana)
*
* Μια αναζήτηση για την Europeana, που τη «χτίζουμε» κομμάτι κομμάτι. Το αντικείμενο θυμάται:
* $parts = κομμάτια του query (ενώνονται με AND)
* $filters = φίλτρα qf (π.χ. TYPE:IMAGE)
*
* Παράδειγμα:
* $query = new EuropeanaQuery();
* $query->onlyPhotos();
* $query->years(1950, 1959);
* $params = $query->params(100);
*/
class EuropeanaQuery
{
    // τρόποι που γράφουν τα μουσεία ότι κάτι είναι φωτογραφία
    private const PHOTO_QUERY = '(what:photograph OR what:photo OR proxy_dc_type:photograph)';
    private array $parts = [];
    // θέλουμε πάντα μόνο εικόνες (όχι βίντεο, κείμενα, ήχο)
    private array $filters = ['TYPE:IMAGE'];
    /**
     * Μόνο φωτογραφίες (όχι πίνακες ζωγραφικής, χάρτες κλπ).
     */
    public function onlyPhotos(): void
    {
        $this->parts[] = self::PHOTO_QUERY;
    }
    /**
     * Μόνο τεκμήρια από το $from έως το $to.
     */
    public function years(int $from, int $to): void
    {
        $this->parts[] = 'YEAR:[' . $from . ' TO ' . $to . ']';
    }
    /**
     * Τεκμήρια με ΜΙΑ τουλάχιστον από αυτές τις ετικέτες (concepts) της Europeana.
     * Οι ετικέτες είναι διευθύνσεις, π.χ. http://data.europeana.eu/concept/3337
     */
    public function concepts(array $conceptIds): void
    {
        $parts = [];
        foreach ($conceptIds as $id) {
            $parts[] = 'skos_concept:"http://data.europeana.eu/concept/' . (int) $id . '"';
        }
        if (count($parts) > 0) {
            $this->parts[] = '(' . implode(' OR ', $parts) . ')';
        }
    }
    /**
     * Ένα συγκεκριμένο τεκμήριο, με το id του (π.χ. "/2021672/resource_document_mauritshuis_670").
     * Το id το έχει ήδη ελέγξει ο controller (μόνο γράμματα, ψηφία, _ . - και /).
     */
    public function europeanaId(string $id): void
    {
        $this->parts[] = 'europeana_id:"' . $id . '"';
    }
    public function country(string $country): void
    {
        $this->filters[] = 'COUNTRY:"' . $this->clean($country) . '"';
    }
    /**
     * Ελεύθερο κείμενο που έγραψε ο χρήστης.
     */
    public function text(string $text): void
    {
        $text = $this->clean($text);
        if ($text !== '') {
            $this->parts[] = '(' . $text . ')';
        }
    }
    /**
     * Να ΜΗΝ έρθουν τεκμήρια από αυτούς τους φορείς (τους «μπλοκαρισμένους»).
     * Το - μπροστά στο φίλτρο σημαίνει «εκτός από».
     */
    public function excludeProviders(array $providerNames): void
    {
        foreach ($providerNames as $name) {
            $this->filters[] = '-DATA_PROVIDER:"' . $this->clean($name) . '"';
        }
    }
    /**
     * Οι παράμετροι για τον EuropeanaClient, σαν λίστα από ζευγάρια [όνομα, τιμή]
     * (ζευγάρια και όχι απλός πίνακας, γιατί το qf μπορεί να υπάρχει πολλές φορές).
     * Το κλειδί (wskey) ΔΕΝ μπαίνει εδώ, το βάζει μόνο ο EuropeanaClient.
     */
    public function params(int $rows, string $cursor = '*'): array
    {
        $text = count($this->parts) > 0 ? implode(' AND ', $this->parts) : '*';
        $params = [
            ['query', $text],
            ['rows', (string) $rows],
            ['cursor', $cursor],
            ['profile', 'rich'], // θέλουμε και τις ετικέτες και την περιγραφή
            ['media', 'true'], // μόνο τεκμήρια που έχουν αρχείο εικόνας
            ['thumbnail', 'true'], // και μικρογραφία
        ];
        foreach ($this->filters as $filter) {
            $params[] = ['qf', $filter];
        }
        return $params;
    }
    /**
     * Καθαρίζει κείμενο του χρήστη: βγάζει τους ειδικούς χαρακτήρες της αναζήτησης
     * (" \ [ ] { } :) ώστε να μη μπορεί να «σπάσει» το query, και το κόβει στους 100 χαρακτήρες.
     */
    private function clean(string $text): string
    {
        $text = str_replace(['"', '\\', '[', ']', '{', '}', ':'], ' ', $text);
        return trim(mb_substr($text, 0, 100));
    }
}
