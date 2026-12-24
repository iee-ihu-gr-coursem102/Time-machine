<?php
/*
* FakeHttpClient.php
*
* Ένα «ψεύτικο» HttpClient για τα tests: δεν βγαίνει ποτέ στο internet.
* Σε κάθε get() επιστρέφει την ίδια μικρή εικόνα JPEG, σαν να ήρθε από το μουσείο.
* Εξαιρέσεις: στην αναζήτηση της Europeana (search.json) επιστρέφει το JSON του $searchJson,
* και στο Entity API (/entity/concept/) το JSON του $conceptJson.
* Κρατάει και όλες τις διευθύνσεις που ζητήθηκαν ($urls), για να τις ελέγχουν τα tests.
* Υλοποιεί το ίδιο interface με το CurlHttpClient, οπότε το ImageStore το χρησιμοποιεί
* χωρίς να καταλαβαίνει τη διαφορά.
*/
class FakeHttpClient implements HttpClient
{
    private string $image;
    // τι απαντά η «Europeana» στην αναζήτηση (το αλλάζουν τα tests)
    public array $searchJson = ['totalResults' => 0, 'items' => []];
    // τι απαντά για μια ετικέτα (concept)
    public array $conceptJson = ['prefLabel' => ['en' => 'Port', 'el' => 'Λιμάνι']];
    // όλες οι διευθύνσεις που ζητήθηκαν, με τη σειρά
    public array $urls = [];
    public function __construct()
    {
        // μια μικρή μαύρη εικόνα 20x20
        $image = imagecreatetruecolor(20, 20);
        ob_start();
        imagejpeg($image);
        $this->image = ob_get_clean();
    }
    public function get(string $url, int $timeout): ?HttpResult
    {
        $this->urls[] = $url;
        if (str_contains($url, 'search.json')) {
            return new HttpResult(200, 'application/json', json_encode($this->searchJson));
        }
        if (str_contains($url, '/entity/concept/')) {
            return new HttpResult(200, 'application/json', json_encode($this->conceptJson));
        }
        return new HttpResult(200, 'image/jpeg', $this->image);
    }
}
