<?php

/*
 * Category.php
 *
 * Μια θεματική κατηγορία (π.χ. «Μεταφορές & οχήματα»), μία γραμμή του πίνακα categories.
 */

class Category
{
    private int $id;
    private string $slug;
    private string $name;
    private ?int $parentId;
    // λέξεις-κλειδιά που θα ψάχνουμε στον τίτλο των φωτογραφιών
    private array $keywords;
    private int $minScore;
    private bool $requirePhoto;

    /**
     * @param array $row μια γραμμή του πίνακα categories
     */
    public function __construct(array $row)
    {
        $this->id = (int) $row['id'];
        $this->slug = $row['slug'];
        $this->name = $row['name'];
        // ?int: μπορεί να είναι null (κατηγορία χωρίς «γονέα»)
        $this->parentId = $row['parent_id'] === null ? null : (int) $row['parent_id'];
        // οι λέξεις-κλειδιά είναι αποθηκευμένες σαν JSON, π.χ. ["tram","bus"]
        $this->keywords = json_decode($row['keywords'], true) ?: [];
        $this->minScore = (int) $row['min_score'];
        $this->requirePhoto = (bool) $row['require_photo'];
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
        ];
    }
}