<?php

/*
 * scripts/rebuild_stats.php (Υποσύστημα ΣΤ, FR-30)
 *
 * Ξαναϋπολογίζει από την αρχή τα στατιστικά ανά δεκαετία (πίνακας user_decade_stats)
 * από τις απαντήσεις των παικτών (πίνακας guesses).
 *
 * Πότε το χρειαζόμαστε: αν ο διαχειριστής διορθώσει τη χρονιά μιας φωτογραφίας, ή αν
 * τα στατιστικά «χαλάσουν» για οποιονδήποτε λόγο. Οι απαντήσεις είναι η «αλήθεια».
 *
 * Εκτέλεση (μέσα στο Docker):  docker compose exec app php scripts/rebuild_stats.php
 */

require __DIR__ . '/../src/start.php';

$services = new Services(__DIR__ . '/../.env');
$rows = $services->decadeStats->rebuildAll();
echo "Έτοιμο: γράφτηκαν $rows γραμμές (παίκτης, δεκαετία) στον πίνακα user_decade_stats.\n";
