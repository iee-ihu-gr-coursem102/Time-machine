<?php

/*
 * tests/bootstrap.php
 *
 * Τρέχει ΜΙΑ φορά πριν από όλα τα tests (το ορίζει το phpunit.xml):
 *   - φορτώνει το PHPUnit (από τον composer) και το backend μας
 *   - φτιάχνει τους πίνακες στη βάση των tests (timemachine_test), αν δεν υπάρχουν
 */

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../src/start.php';
require __DIR__ . '/TestCase.php';
require __DIR__ . '/ApiResult.php';

// το .env του backend: από εκεί παίρνουμε host, χρήστη και κωδικό της MySQL
// (το όνομα της βάσης το αλλάζει το phpunit.xml σε timemachine_test)
const TEST_ENV_FILE = __DIR__ . '/../.env';

(new Services(TEST_ENV_FILE))->seeder->createTables();