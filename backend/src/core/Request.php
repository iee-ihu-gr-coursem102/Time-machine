<?php

/*
 * Request.php
 *
 * Το αίτημα του browser: η μέθοδος (GET, POST...) και η διαδρομή (π.χ. /api/ping).
 */

class Request
{
    private string $method;
    private string $path;
    private array $params = [];

    public function __construct(string $method, string $path)
    {
        $this->method = $method;
        $this->path = $path;
    }

    /**
     * Φτιάχνει ένα Request από αυτό που έστειλε πραγματικά ο browser.
     * Είναι static: την καλούμε χωρίς αντικείμενο, Request::fromBrowser()
     */
    public static function fromBrowser(): Request
    {
        $method = $_SERVER['REQUEST_METHOD'];

        //περνουμε τη διευθυνση που ζητησε ο browser
        //  $uri = $_SERVER['REQUEST_URI'];
        //κραταμε μονο το path
        //  $path = parse_url($uri, PHP_URL_PATH);
        // Η διαδρομή χωρίς το "?...". Το rawurldecode μετατρέπει π.χ. το %7E σε ~
        $path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

        // Κρατάμε τη διαδρομή από το "/api/" και μετά, όπου κι αν είναι εγκατεστημένο το site:
        //   /~ΟΝΟΜΑ/Time-machine/api/ping  →  /api/ping
        //   /api/ping (τοπικά)              →  /api/ping
        $apiStart = strpos($path, '/api/');
        if ($apiStart !== false) {
            $path = substr($path, $apiStart);
        }

        return new Request($method, $path);
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function setParams(array $params): void
    {
        $this->params = $params;
    }

    public function param(string $name): string
    {
        return $this->params[$name];
    }
}
