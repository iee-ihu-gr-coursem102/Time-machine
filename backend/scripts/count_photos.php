<?php

/*
* scripts/count_photos.php
*
* Τυπώνει πόσες ενεργές φωτογραφίες έχουμε στη βάση (μόνο τον αριθμό).
* Το χρησιμοποιεί το setup.bat / setup.sh για να δει αν χρειάζεται να φέρει φωτογραφίες.
*/
require __DIR__ . '/../src/start.php';
$services = new Services(__DIR__ . '/../.env');
echo $services->photos->countActive() . "\n";
