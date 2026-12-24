<?php
/*
* EuropeanaClient.php (Υποσύστημα Β: Europeana)
*
* Οι κλήσεις στο Search API και στο Entity API της Europeana. ΜΟΝΟ ο server μιλάει με την Europeana,
* ποτέ ο browser, γιατί η κλήση έχει μέσα το κλειδί μας (wskey).
*
* Από την απάντηση κρατάμε μόνο ό,τι χρειαζόμαστε (τεκμήρια, πλήθος, επόμενη σελίδα) σε ένα
* αντικείμενο SearchPage. ΠΟΤΕ δεν στέλνουμε όλη την απάντηση στο frontend: κάποια πεδία της
* (π.χ. το guid) έχουν μέσα το κλειδί μας.
*/
class EuropeanaClient
{
    private const SEARCH_URL = 'https://api.europeana.eu/record/v2/search.json';
    // το Entity API: εδώ είναι τα ονόματα των ετικετών (concepts) σε όλες τις γλώσσες
    private const CONCEPT_URL = 'https://api.europeana.eu/entity/concept/';
    private HttpClient $http;
    private Config $config;
    public function __construct(HttpClient $http, Config $config)
    {
        $this->http = $http;
        $this->config = $config;
    }
    /**
     * Κάνει μια αναζήτηση και επιστρέφει μία σελίδα αποτελεσμάτων.
     * Το $cursor δείχνει στην Europeana ποια σελίδα θέλουμε ('*' = η πρώτη).
     */
    public function search(EuropeanaQuery $query, int $rows, string $cursor = '*'): SearchPage
    {
        $url = self::SEARCH_URL . '?' . $this->queryString($query->params($rows, $cursor));
        $result = $this->getWithRetry($url);
        if ($result === null || !$result->isOk()) {
            $status = $result === null ? 'καμία απάντηση' : 'HTTP ' . $result->status();
            throw new RuntimeException("Η αναζήτηση στην Europeana απέτυχε ($status)");
        }
        return new SearchPage(json_decode($result->body(), true) ?: []);
    }
    /**
     * Ένα τεκμήριο με το id του, ή null αν η Europeana δεν το βρει.
     * (Το χρησιμοποιούμε όταν μπαίνει μια φωτογραφία σε πακέτο, FR-23.)
     */
    public function findItem(string $europeanaId): ?EuropeanaItem
    {
        $query = new EuropeanaQuery();
        $query->europeanaId($europeanaId);
        $items = $this->search($query, 1)->items();
        return count($items) > 0 ? $items[0] : null;
    }
    /**
     * Τα ονόματα μιας ετικέτας (concept), π.χ. για την 94: ['en' => 'Architecture', 'el' => 'Αρχιτεκτονική'].
     * Αν η ετικέτα δεν βρεθεί, επιστρέφει null. Αν λείπει κάποια γλώσσα, η τιμή της είναι κενό κείμενο.
     */
    public function conceptLabels(int $conceptId): ?array
    {
        $url = self::CONCEPT_URL . $conceptId . '.json?' . $this->queryString([]);
        $result = $this->getWithRetry($url);
        if ($result === null || !$result->isOk()) {
            return null;
        }
        $labels = (json_decode($result->body(), true) ?: [])['prefLabel'] ?? [];
        return ['en' => $this->label($labels, 'en'), 'el' => $this->label($labels, 'el')];
    }
    /**
     * Το όνομα σε μία γλώσσα. Η Europeana το δίνει άλλοτε σαν κείμενο και άλλοτε σαν λίστα: κρατάμε το πρώτο.
     */
    private function label(array $labels, string $language): string
    {
        $value = $labels[$language] ?? '';
        if (is_array($value)) {
            $value = $value[0] ?? '';
        }
        return mb_substr((string) $value, 0, 120);
    }
    /**
     * Η Europeana καμιά φορά αργεί ή δίνει σφάλμα. Δοκιμάζουμε μέχρι 3 φορές,
     * με 1 δευτερόλεπτο αναμονή ανάμεσα.
     */
    private function getWithRetry(string $url): ?HttpResult
    {
        $result = null;
        for ($try = 1; $try <= 3; $try++) {
            $result = $this->http->get($url, 20);
            if ($result !== null && $result->isOk()) {
                return $result;
            }
            sleep(1);
        }
        return $result;
    }
    /**
     * Φτιάχνει το κομμάτι μετά το ? της διεύθυνσης: wskey=...&query=...&qf=...
     * Το urlencode «μεταφράζει» τα κενά, τα " κλπ ώστε να μη χαλάσει η διεύθυνση.
     */
    private function queryString(array $params): string
    {
        $pieces = ['wskey=' . urlencode((string) $this->config->get('EUROPEANA_API_KEY', ''))];
        foreach ($params as $pair) {
            $pieces[] = urlencode($pair[0]) . '=' . urlencode($pair[1]);
        }
        return implode('&', $pieces);
    }
}
