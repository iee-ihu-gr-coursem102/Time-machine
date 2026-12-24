<?php
/*
* Logger.php
*
* Γράφει μηνύματα στο αρχείο storage/logs/app.log.
* Εκεί ψάχνουμε όταν κάτι χάλασε στον server (ο χρήστης βλέπει μόνο ένα γενικό μήνυμα).
*/
class Logger
{
    // ο φάκελος των logs, π.χ. backend/storage/logs
    private string $folder;
    public function __construct(string $folder)
    {
        $this->folder = $folder;
    }
    /**
     * Γράφει ένα σφάλμα: τι ήταν, σε ποιο αρχείο και γραμμή, και από πού κλήθηκε.
     */
    public function error(Throwable $error): void
    {
        $this->write(
            '[' . gmdate('Y-m-d H:i:s') . '] ' . get_class($error) . ': ' . $error->getMessage()
                . ' in ' . $error->getFile() . ':' . $error->getLine() . PHP_EOL
                . $error->getTraceAsString() . PHP_EOL
        );
    }
    /**
     * Γράφει ένα απλό μήνυμα (π.χ. «η Europeana δεν απάντησε»).
     */
    public function info(string $message): void
    {
        $this->write('[' . gmdate('Y-m-d H:i:s') . '] ' . $message . PHP_EOL);
    }
    private function write(string $text): void
    {
        if (!is_dir($this->folder)) {
            mkdir($this->folder, 0777, true);
        }
        // FILE_APPEND: προσθέτει στο τέλος του αρχείου αντί να το σβήνει
        file_put_contents($this->folder . '/app.log', $text, FILE_APPEND);
    }
}
