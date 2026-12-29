<?php

/*
* scripts/setup_database.php
*
* Ετοιμάζει τη βάση: πίνακες, κατηγορίες, διαχειριστής, δοκιμαστικοί λογαριασμοί.
* Τρέχει από τη γραμμή εντολών, μέσα στον φάκελο του project:
*
* php backend/scripts/setup_database.php
*
* Μπορεί να τρέξει όσες φορές θέλουμε (π.χ. μετά από κάθε git pull που αλλάζει το schema.sql).
*/
require __DIR__ . '/../src/start.php';
$services = new Services(__DIR__ . '/../.env');
$seeder = $services->seeder;
echo "Πίνακες της βάσης...\n";
$seeder->createTables();
echo "Κατηγορίες: " . $seeder->seedCategories() . "\n";
echo "Φορείς που αποκλείουμε: " . $seeder->seedBlockedProviders() . "\n";
if ($seeder->seedAdmin()) {
    echo "Διαχειριστής: " . $services->config->get('ADMIN_EMAIL') . "\n";
} else {
    echo "Δεν ορίστηκαν ADMIN_EMAIL / ADMIN_PASSWORD στο .env: δεν φτιάχτηκε διαχειριστής.\n";
}
$demoUsers = $seeder->seedDemoUsers();
echo "Δοκιμαστικοί λογαριασμοί: $demoUsers\n";
echo "Η βάση είναι έτοιμη.\n";
