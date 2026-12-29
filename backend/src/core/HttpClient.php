<?php

/*
* HttpClient.php
*
* Ένα INTERFACE: λέει ΤΙ πρέπει να μπορεί να κάνει μια κλάση, όχι ΠΩΣ.
* Κάθε κλάση που «υλοποιεί» (implements) το HttpClient πρέπει να έχει τη μέθοδο get().
*
* Έχουμε δύο τέτοιες κλάσεις:
* - CurlHttpClient: κατεβάζει πραγματικά από το internet (με το curl)
* - FakeHttpClient (στα tests): δεν βγαίνει στο internet, επιστρέφει πάντα μια μικρή εικόνα
* Η Europeana και οι εικόνες χρησιμοποιούν απλώς «ένα HttpClient» και δεν ξέρουν ποιο από τα δύο
* τους δώσαμε. Αυτό λέγεται πολυμορφισμός.
*/
interface HttpClient
{
    /**
     * Κάνει GET στη διεύθυνση $url και περιμένει το πολύ $timeout δευτερόλεπτα.
     * Επιστρέφει την απάντηση, ή null αν δεν έγινε καν η σύνδεση.
     */
    public function get(string $url, int $timeout): ?HttpResult;
}
