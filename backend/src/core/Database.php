<?php

/*
 * Database.php
 *
 * Η μόνη πόρτα προς τη MySQL. Όλα τα ερωτήματα είναι prepared statements:
 * οι τιμές μπαίνουν ΠΑΝΤΑ με ?, ποτέ μέσα στο κείμενο του SQL.
 *
 *   $db->one('SELECT * FROM users WHERE id = ?', [5]);     // μία γραμμή ή null
 *   $db->all('SELECT * FROM categories');                  // όλες οι γραμμές
 */

class Database
{
    private Config $config;

    // Η σύνδεση. Ανοίγει μόνο την πρώτη φορά που χρειάζεται (βλ. pdo()).
    private ?PDO $pdo = null;

    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    /**
     * Μία γραμμή του αποτελέσματος, ως πίνακας ['στήλη' => τιμή], ή null αν δεν βρέθηκε.
     */
    public function one(string $sql, array $params = []): ?array
    {
        $statement = $this->run($sql, $params);
        $row = $statement->fetch();
        return ($row === false) ? null : $row;
        // TODO: πάρε ΜΙΑ γραμμή με $statement->fetch()
        //       Το fetch() επιστρέφει false αν δεν υπάρχει γραμμή· εμείς θέλουμε null.
        //       (υπόδειξη: $row = ...; return $row === false ? null : $row;)
    }

    /**
     * Όλες οι γραμμές του αποτελέσματος (κενός πίνακας αν δεν υπάρχει καμία).
     */
    public function all(string $sql, array $params = []): array
    {
        // TODO: όπως η one(), αλλά με $statement->fetchAll() (επιστρέφει πάντα πίνακα)
        $statement = $this->run($sql, $params);
        $rows = $statement->fetchAll();
        return ($rows === false) ? null : $rows;
    }

    /**
     * Ετοιμάζει το SQL, του δίνει τις τιμές και το εκτελεί.
     */
    private function run(string $sql, array $params): PDOStatement
    {
        $statement = $this->pdo()->prepare($sql);   // 1. το SQL με τα ? πάει μόνο του
        $statement->execute($params);               // 2. οι τιμές πάνε χωριστά
        return $statement;
    }

    /**
     * Η σύνδεση με τη MySQL. Τη φτιάχνουμε μία φορά και μετά την ξαναχρησιμοποιούμε.
     */
    private function pdo(): PDO
    {
        if ($this->pdo === null) {
            $this->pdo = new PDO($this->dsn(), $this->config->get('DB_USERNAME'), $this->config->get('DB_PASSWORD'), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,        // λάθος στο SQL → εξαίρεση (την πιάνει η App)
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,   // γραμμές ως ['στήλη' => τιμή]
                PDO::ATTR_EMULATE_PREPARES => false,                // αληθινά prepared statements στη MySQL
            ]);
            // Και η βάση σε UTC, όπως η PHP (start.php)
            $this->pdo->exec("SET time_zone = '+00:00'");
        }
        return $this->pdo;
    }

    /**
     * Το «πού» της σύνδεσης (DSN): με socket (users.iee.ihu.gr) ή με host και θύρα (Laragon).
     */
    private function dsn(): string
    {
        $database = $this->config->get('DB_DATABASE');
        $socket = $this->config->get('DB_SOCKET');

        if ($socket !== '') {
            return 'mysql:unix_socket=' . $socket . ';dbname=' . $database . ';charset=utf8mb4';
        }
        $host = $this->config->get('DB_HOST', '127.0.0.1');
        $port = $this->config->get('DB_PORT', '3306');
        return 'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $database . ';charset=utf8mb4';
    }
}
