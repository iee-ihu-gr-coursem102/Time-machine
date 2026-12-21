<?php

/*
 * CategoryRepository.php
 *
 * Οι κατηγορίες (πίνακας categories) και οι ετικέτες της Europeana κάθε κατηγορίας
 * (πίνακας category_concepts). Επιστρέφει αντικείμενα Category.
 */

class CategoryRepository
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Όλες οι κατηγορίες, ταξινομημένες κατά όνομα.
     */
    public function all(): array
    {
        $rows = $this->db->all('SELECT * FROM categories ORDER BY name');
        $categories = [];
        foreach ($rows as $row) {
            $categories[] = new Category($row);
        }
        return $categories;
    }

    /**
     * Γράφει (ή ενημερώνει) μια κατηγορία του categories.json μαζί με τις ετικέτες της.
     * Μπορεί να τρέξει όσες φορές θέλουμε: δεν φτιάχνει διπλές γραμμές.
     */
    public function save(array $item): void
    {
        $parentId = $item['parent'] === null ? null : $this->idOfSlug($item['parent']);
        $keywords = json_encode($item['keywords'], JSON_UNESCAPED_UNICODE);
        $this->db->run(
            'INSERT INTO categories (parent_id, slug, name, keywords, min_score, require_photo)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE parent_id = VALUES(parent_id), name = VALUES(name),
                keywords = VALUES(keywords), min_score = VALUES(min_score),
                require_photo = VALUES(require_photo)',
            [
                $parentId,
                $item['slug'],
                $item['name'],
                $keywords,
                $item['min_score'],
                (int) $item['require_photo'],
            ]
        );
        $this->saveConcepts($this->idOfSlug($item['slug']), $item['concepts']);
    }

    private function idOfSlug(string $slug): int
    {
        return (int) $this->db->value('SELECT id FROM categories WHERE slug = ?', [$slug]);
    }

    private function saveConcepts(int $categoryId, array $concepts): void
    {
        foreach ($concepts as $concept) {
            $this->db->run(
                'INSERT INTO category_concepts (category_id, concept_id, label_en, label_el)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE label_en = VALUES(label_en), label_el = VALUES(label_el)',
                [$categoryId, $concept['id'], $concept['label_en'], $concept['label_el']]
            );
        }
    }
}