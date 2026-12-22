<?php
/*
* Photo.php (Υποσύστημα Β: κατάλογος φωτογραφιών)
*
* Μία φωτογραφία του καταλόγου μας (μία γραμμή του πίνακα photos).
* Τη φωτογραφία την «κατεβάσαμε» από την Europeana με το PhotoHarvester.
*/
class Photo
{
    // τα χρόνια που παίζουμε (ίδια και στο slider του frontend)
    public const MIN_YEAR = 1850;
    public const MAX_YEAR = 1999;
    private int $id;
    private string $title;
    private int $year;
    private ?string $country;
    // το όνομα του φορέα (μουσείου). Υπάρχει μόνο όταν το διαβάσαμε μαζί με τον πίνακα providers.
    private ?string $providerName;
    private string $europeanaUrl;
    private string $imageSourceUrl;
    // πού είναι η εικόνα στον δίσκο μας, π.χ. photos/12.jpg (null αν δεν την έχουμε κατεβάσει ακόμα)
    private ?string $imagePath;
    /**
     * @param array $row μια γραμμή του πίνακα photos (και, αν υπάρχει, η στήλη provider_name)
     */
    public function __construct(array $row)
    {
        $this->id = (int) $row['id'];
        $this->title = $row['title'];
        $this->year = (int) $row['year'];
        $this->country = $row['country'];
        $this->providerName = $row['provider_name'] ?? null;
        $this->europeanaUrl = $row['europeana_url'];
        $this->imageSourceUrl = $row['image_source_url'];
        $this->imagePath = $row['image_path'];
    }
    public function id(): int
    {
        return $this->id;
    }
    public function title(): string
    {
        return $this->title;
    }
    public function year(): int
    {
        return $this->year;
    }
    /**
     * Η δεκαετία της φωτογραφίας, π.χ. 1957 -> 1950.
     */
    public function decade(): int
    {
        return intdiv($this->year, 10) * 10;
    }
    public function imageSourceUrl(): string
    {
        return $this->imageSourceUrl;
    }
    public function imagePath(): ?string
    {
        return $this->imagePath;
    }
    /**
     * Όταν κατεβάσουμε την εικόνα, θυμόμαστε πού τη σώσαμε.
     */
    public function setImagePath(string $path): void
    {
        $this->imagePath = $path;
    }
    /**
     * Τα στοιχεία που δείχνουμε ΜΕΤΑ την αποκάλυψη (ποτέ όσο ο γύρος είναι ανοιχτός).
     */
    public function revealData(): array
    {
        return [
            'year' => $this->year,
            'title' => $this->title,
            'country' => $this->country,
            'provider' => $this->providerName,
            'europeanaUrl' => $this->europeanaUrl,
            'photoId' => $this->id,
        ];
    }
}
