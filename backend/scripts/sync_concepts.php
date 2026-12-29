<?php

/*
* scripts/sync_concepts.php (Υποσύστημα Β: κατηγορίες, FR-07)
*
* Φέρνει από το Entity API της Europeana τα ονόματα (αγγλικά και ελληνικά) των ετικετών
* (concepts) που ανήκουν στις κατηγορίες μας, και τα γράφει στον πίνακα category_concepts.
* Αν μια ετικέτα δεν έχει ελληνικό όνομα στην Europeana, κρατάμε όποιο είχαμε ήδη.
*
* Εκτέλεση (μέσα στο Docker): docker compose exec app php scripts/sync_concepts.php
*/
require __DIR__ . '/../src/start.php';
$services = new Services(__DIR__ . '/../.env');
if ($services->config->get('EUROPEANA_API_KEY', '') === '') {
    echo "Λείπει το EUROPEANA_API_KEY από το αρχείο backend/.env\n";
    exit(1);
}
$result = $services->conceptSync->syncAll();
echo "Έτοιμο: ενημερώθηκαν {$result['updated']} από {$result['total']} ετικέτες";
echo " ({$result['failed']} δεν βρέθηκαν στην Europeana).\n";
