<?php

/*
 * Request.php
 *
 * Το αίτημα του browser: η μέθοδος (GET, POST...), η διαδρομή (π.χ. /api/ping),
 * το JSON που έστειλε, τα headers, η IP του και αν ήρθε με HTTPS.
 *
 * Στα tests φτιάχνουμε αιτήματα χωρίς browser:
 *   new Request('POST', '/api/auth/login', ['email' => '...', 'password' => '...'])
 */

class Request
{
    private string $method;
    private string $path;
    // οι παράμετροι μετά το «?», π.χ. για /api/admin/users?search=μαρία: ['search' => 'μαρία']
    private array $query = [];
    // το JSON που έστειλε ο browser, ως πίνακας
    private array $body;
    // τα headers, με τα ονόματα σε μικρά γράμματα
    private array $headers;
    private string $ip;
    private bool $https;
    // τα κομμάτια της διαδρομής, π.χ. ['code' => 'ABC123']. Τα βάζει ο Router.
    private array $params = [];

    public function __construct(
        string $method,
        string $path,
        array $body = [],
        array $headers = [],
        string $ip = 'cli',
        bool $https = false
    ) {
        $this->method = strtoupper($method);
        // χωρίζουμε στο «?»: πριν είναι η διαδρομή, μετά οι παράμετροι
        $parts = explode('?', $path, 2);
        $this->path = $parts[0];
        // το parse_str κάνει το "search=abc&page=2" πίνακα ['search' => 'abc', 'page' => '2']
        parse_str($parts[1] ?? '', $this->query);
        $this->body = $body;
        $this->headers = array_change_key_case($headers, CASE_LOWER);
        $this->ip = $ip;
        $this->https = $https;
    }

    /**
     * Φτιάχνει ένα Request από αυτό που έστειλε πραγματικά ο browser.
     * ΜΟΝΟ εδώ αγγίζουμε τα $_SERVER και php://input.
     */
    public static function fromBrowser(): Request
    {
        // Η διαδρομή χωρίς το "?...". Το rawurldecode μετατρέπει π.χ. το %7E σε ~
        $path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

        // Κρατάμε τη διαδρομή από το "/api/" και μετά, όπου κι αν είναι εγκατεστημένο το site:
        //   /~ΟΝΟΜΑ/Time-machine/api/ping  →  /api/ping
        $apiStart = strpos($path, '/api/');
        if ($apiStart !== false) {
            $path = substr($path, $apiStart);
        }
        // ξανακολλάμε τις παραμέτρους μετά το «?» (τις χωρίζει ο constructor)
        $queryString = $_SERVER['QUERY_STRING'] ?? '';
        if ($queryString !== '') {
            $path = $path . '?' . $queryString;
        }

        // Το React στέλνει JSON: διαβάζουμε το σώμα του αιτήματος και το κάνουμε πίνακα
        $body = json_decode(file_get_contents('php://input'), true);
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

        return new Request(
            $_SERVER['REQUEST_METHOD'],
            $path,
            is_array($body) ? $body : [],
            $headers,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $https
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    /**
     * Όλο το JSON που έστειλε ο browser.
     */
    public function body(): array
    {
        return $this->body;
    }

    /**
     * Ένα πεδίο του JSON (ή $default αν δεν στάλθηκε).
     */
    public function input(string $name, mixed $default = null): mixed
    {
        return $this->body[$name] ?? $default;
    }

    /**
     * Μια παράμετρος μετά το «?» (κενό κείμενο αν δεν υπάρχει).
     */
    public function query(string $name): string
    {
        $value = $this->query[$name] ?? '';
        // αν κάποιος στείλει ?search[]=x, το parse_str δίνει πίνακα: τον αγνοούμε
        return is_string($value) ? $value : '';
    }

    /**
     * Ένα header (κενό κείμενο αν δεν υπάρχει). Τα ονόματα δεν κοιτάνε κεφαλαία/μικρά.
     */
    public function header(string $name): string
    {
        return (string) ($this->headers[strtolower($name)] ?? '');
    }

    /**
     * Αλλάζει κάτι αυτό το αίτημα; (όλες οι μέθοδοι εκτός από GET και HEAD). Σε αυτά ελέγχουμε το CSRF token.
     */
    public function changesData(): bool
    {
        return $this->method !== 'GET' && $this->method !== 'HEAD';
    }

    public function ip(): string
    {
        return $this->ip;
    }

    public function isHttps(): bool
    {
        return $this->https;
    }

    public function setParams(array $params): void
    {
        $this->params = $params;
    }

    /**
     * Ένα κομμάτι της διαδρομής, π.χ. το {code} στο /api/games/{code}/check.
     */
    public function param(string $name): string
    {
        return (string) ($this->params[$name] ?? '');
    }
}
