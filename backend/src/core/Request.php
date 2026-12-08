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

        //περνουμε τη διευθυνση ποιυ ζητησε ο browser
        $uri = $_SERVER['REQUEST_URI'];
        //κραταμε μονο το path
        $path = parse_url($uri, PHP_URL_PATH);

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
