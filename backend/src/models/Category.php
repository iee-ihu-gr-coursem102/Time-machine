<?php
/*
* Category.php (Υποσύστημα Β)
*
* Μια θεματική κατηγορία (π.χ. «Μεταφορές & οχήματα»), μία γραμμή του πίνακα categories.
* Για να μπει μια φωτογραφία σε μια κατηγορία πρέπει να φτάσει το κατώφλι της (minScore),
* βλ. RelevanceScorer.php.
*/
class Category
{
    private int $id;
    private string $slug;
    private string $name;
    private ?int $parentId;
    // λέξεις-κλειδιά που ψάχνουμε στον τίτλο και την περιγραφή
    private array $keywords;
    private int $minScore;
    // αν είναι true, ζητάμε από την Europeana μόνο φωτογραφίες (όχι π.χ. πίνακες ζωγραφικής)
    private bool $requirePhoto;
    // οι ετικέτες (concepts) της Europeana που ανήκουν στην κατηγορία, π.χ. [3337, 3225]
    private array $conceptIds = [];
    // πόσες ενεργές φωτογραφίες έχει (μόνο όταν το μετρήσαμε, για τη λίστα των κατηγοριών)
    private int $photoCount;
    /**
     * @param array $row μια γραμμή του πίνακα categories (και, αν υπάρχει, η στήλη photo_count)
     */
    public function __construct(array $row)
    {
        $this->id = (int) $row['id'];
        $this->slug = $row['slug'];
        $this->name = $row['name'];
        $this->parentId = $row['parent_id'] === null ? null : (int) $row['parent_id'];
        // οι λέξεις-κλειδιά είναι αποθηκευμένες σαν JSON, π.χ. ["tram","bus"]
        $this->keywords = json_decode($row['keywords'] ?? '[]', true) ?: [];
        $this->minScore = (int) ($row['min_score'] ?? 0);
        $this->requirePhoto = (bool) ($row['require_photo'] ?? true);
        $this->photoCount = (int) ($row['photo_count'] ?? 0);
    }
    public function id(): int
    {
        return $this->id;
    }
    public function name(): string
    {
        return $this->name;
    }
    public function keywords(): array
    {
        return $this->keywords;
    }
    public function minScore(): int
    {
        return $this->minScore;
    }
    public function requiresPhoto(): bool
    {
        return $this->requirePhoto;
    }
    public function conceptIds(): array
    {
        return $this->conceptIds;
    }
    public function setConceptIds(array $conceptIds): void
    {
        $this->conceptIds = $conceptIds;
    }
    /**
     * Τα στοιχεία για τη φόρμα «Νέο παιχνίδι» του frontend.
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'parentId' => $this->parentId,
            'photoCount' => $this->photoCount,
        ];
    }
}
