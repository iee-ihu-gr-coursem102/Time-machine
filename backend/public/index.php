<?php

/*
 * index.php
 *
 * Η μόνη «πόρτα» του backend (Front Controller). Όλα γίνονται αλλού:
 * η Services φτιάχνει την εφαρμογή, η App απαντάει στο αίτημα.
 */

require __DIR__ . '/../src/start.php';

$services = new Services(__DIR__ . '/../.env');
$services->app()->handle(Request::fromBrowser())->send();
