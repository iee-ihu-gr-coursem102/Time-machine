<?php

/*
* scripts/warm_photos.php
*
* Μαζεύει φωτογραφίες από την Europeana και τις γράφει στη βάση μας (βλ. src/europeana/PhotoHarvester.php).
*
* Παραδείγματα:
* php scripts/warm_photos.php όλες οι κατηγορίες, 30 ανά δεκαετία
* php scripts/warm_photos.php --category=cities --per-decade=8 μόνο οι «Πόλεις», 8 ανά δεκαετία
* php scripts/warm_photos.php --category=cities --category=transport
* php scripts/warm_photos.php --images=50 κατέβασε και 50 εικόνες από πριν
*
* Μέσα στο Docker: docker compose exec app php scripts/warm_photos.php --category=cities
*/
require __DIR__ . '/../src/start.php';
$services = new Services(__DIR__ . '/../.env');
if ($services->config->get('EUROPEANA_API_KEY', '') === '') {
    echo "Λείπει το EUROPEANA_API_KEY από το αρχείο backend/.env\n";
    exit(1);
}
// διαβάζουμε τις επιλογές της γραμμής εντολών (το : σημαίνει ότι η επιλογή παίρνει τιμή)
$options = getopt('', ['category:', 'per-decade:', 'images:']);
$perDecade = (int) ($options['per-decade'] ?? 30);
$imageCount = (int) ($options['images'] ?? 0);
// αν δόθηκε μία φορά το --category, το getopt δίνει κείμενο, αν δόθηκε πολλές, πίνακα
$slugs = isset($options['category']) ? (array) $options['category'] : [];
$harvester = $services->harvester;
foreach ($services->categories->forHarvest($slugs) as $category) {
    echo 'Κατηγορία: ' . $category->name() . "\n";
    $harvester->harvestCategory($category, $perDecade);
}
echo 'Τέλος: είδαμε ' . $harvester->seen() . ' τεκμήρια, κρατήσαμε ' . $harvester->saved() . ".\n";
// προαιρετικά κατεβάζουμε από πριν μερικές εικόνες, για να ξεκινάνε πιο γρήγορα τα πρώτα παιχνίδια
if ($imageCount > 0) {
    $photos = $services->photos->randomWithoutImage($imageCount);
    $ok = 0;
    foreach ($photos as $photo) {
        if ($services->images->ensure($photo)) {
            $ok++;
        }
    }
    echo "Εικόνες: κατέβηκαν $ok από " . count($photos) . ".\n";
}
