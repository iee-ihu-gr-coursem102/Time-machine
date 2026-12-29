<?php

/*
 * start.php
 *
 * Το πρώτο αρχείο που φορτώνεται (από το public/index.php και αργότερα από τα tests).
 * Ρυθμίζει την PHP και λέει πού να βρίσκει τις κλάσεις μας.
 */

// Όλες οι ώρες σε UTC, σε κάθε υπολογιστή και server.
// (Θυμάσαι το /api/time που έδειχνε άλλη ώρα σε μένα και άλλη σε σένα;)
date_default_timezone_set('UTC');

// Τα σφάλματα της PHP να καταγράφονται, αλλά ΠΟΤΕ να μην τυπώνονται μέσα στην απάντηση:
// το React περιμένει JSON, και ένα μήνυμα σφάλματος στη μέση θα το χαλούσε.
// (Με το php -S, τα σφάλματα εμφανίζονται στο terminal.)
error_reporting(E_ALL);
ini_set('display_errors', '0');

// Οι φάκελοι με τις κλάσεις μας, μέσα στο src/. Θα προσθέτουμε κι άλλους.
const CLASS_FOLDERS = [
    'core',
    'europeana',
    'game',
    'catalog',
    'stats',
    'models',
    'repositories',
    'setup',
    'controllers',
];

// Ο autoloader: όταν ο κώδικας χρησιμοποιήσει μια κλάση που δεν έχει φορτωθεί,
// η PHP καλεί αυτή τη συνάρτηση με το όνομά της (π.χ. 'Router').
spl_autoload_register(function (string $className) {
    foreach (CLASS_FOLDERS as $folder) {
        // π.χ. .../src/core/Router.php
        $file = __DIR__ . '/' . $folder . '/' . $className . '.php';
        if (file_exists($file)) {
            require $file;
            return;
        }
    }
});
