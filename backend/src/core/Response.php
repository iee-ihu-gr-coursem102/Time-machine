<?php
/*
* Response.php
*
* Η απάντηση που στέλνουμε πίσω στον browser: JSON ή ένα αρχείο (οι εικόνες).
*
* Οι controllers ΔΕΝ κάνουν echo μόνοι τους. Επιστρέφουν ένα αντικείμενο Response και
* το public/index.php καλεί στο τέλος το send(). Έτσι τα tests μπορούν να ελέγξουν
* την απάντηση χωρίς browser.
*
* Αντικείμενα Response φτιάχνουμε με τις δύο static μεθόδους:
* Response::json(['code' => 'ABC123'], 201)
* Response::fromFile('/path/photo.jpg', ['Content-Type' => 'image/jpeg'])
*/
class Response
{
    private int $status;
    private array $headers;
    // τα δεδομένα για το JSON (null αν στέλνουμε αρχείο)
    private mixed $data;
    // η διαδρομή του αρχείου (null αν στέλνουμε JSON)
    private ?string $filePath;
    /**
     * Ο constructor είναι private: απ' έξω φτιάχνουμε απαντήσεις μόνο με τα json() και fromFile().
     */
    private function __construct(int $status, array $headers, mixed $data, ?string $filePath)
    {
        $this->status = $status;
        $this->headers = $headers;
        $this->data = $data;
        $this->filePath = $filePath;
    }
    public static function json(mixed $data, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json; charset=utf-8'], $data, null);
    }
    public static function fromFile(string $path, array $headers): Response
    {
        return new Response(200, $headers, null, $path);
    }
    public function status(): int
    {
        return $this->status;
    }
    /**
     *  Τα δεδομένα του JSON (null αν στέλνουμε αρχείο).
     */
    public function data(): mixed
    {
        return $this->data;
    }
    public function filePath(): ?string
    {
        return $this->filePath;
    }
    /**
     * Τα δεδομένα σαν κείμενο JSON. Το JSON_UNESCAPED_UNICODE κρατάει τα ελληνικά
     * όπως είναι (αλλιώς θα γίνονταν α...).
     */
    public function body(): string
    {
        return json_encode($this->data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    /**
     * Στέλνει την απάντηση στον browser.
     */
    public function send(): void
    {
        $this->sendStatus();
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        if ($this->filePath !== null) {
            header('Content-Length: ' . filesize($this->filePath));
            readfile($this->filePath);
            return;
        }
        echo $this->body();
    }
    /**
     * Ο κωδικός της απάντησης (200, 404, 419 κλπ).
     * Ο Apache δεν ξέρει τον 419 (δεν είναι «επίσημος» κωδικός) και, αν τον στείλουμε σκέτο,
     * τον αλλάζει σε 500. Γι' αυτό στον 419 γράφουμε όλη τη γραμμή, μαζί με το όνομά του.
     */
    private function sendStatus(): void
    {
        if ($this->status === 419) {
            header('HTTP/1.1 419 Page Expired');
            return;
        }
        http_response_code($this->status);
    }
}
