<?php
/*
* CategoryRepository.php (Υποσύστημα Β)
*
* Οι θεματικές κατηγορίες (πίνακας categories) και οι ετικέτες της Europeana που ανήκουν
* σε κάθε κατηγορία (πίνακας category_concepts). Επιστρέφει αντικείμενα Category.
*/
class CategoryRepository
{
    private Database $db;
    public function __construct(Database $db)
    {
        $this->db = $db;
    }
    /**
     * Όλες οι κατηγορίες μαζί με το πλήθος των ενεργών φωτογραφιών τους
     * (το μετράμε με ένα «υποερώτημα» μέσα στο SELECT).
     */
    public function allWithPhotoCounts(): array
    {
        $rows = $this->db->all(
            "SELECT c.*,
(SELECT COUNT(*) FROM photo_category pc
JOIN photos p ON p.id = pc.photo_id
WHERE pc.category_id = c.id AND p.status = 'active') AS photo_count
FROM categories c
ORDER BY c.name"
        );
        return $this->toCategories($rows);
    }
    /**
     * Οι κατηγορίες για το «γέμισμα» της βάσης, μαζί με τις ετικέτες τους.
     * Αν η λίστα $slugs είναι άδεια, επιστρέφει όλες.
     */
    public function forHarvest(array $slugs): array
    {
        if (count($slugs) === 0) {
            $rows = $this->db->all('SELECT * FROM categories ORDER BY id');
        } else {
            $sql = 'SELECT * FROM categories WHERE slug IN (' . $this->db->questionMarks($slugs) . ') ORDER BY
id';
            $rows = $this->db->all($sql, $slugs);
        }
        $categories = $this->toCategories($rows);
        foreach ($categories as $category) {
            $category->setConceptIds($this->conceptIdsOf($category));
        }
        return $categories;
    }
    /**
     * Γράφει (ή ενημερώνει) μια κατηγορία του database/data/categories.json μαζί με τις ετικέτες της.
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
    private function conceptIdsOf(Category $category): array
    {
        return $this->db->column(
            'SELECT concept_id FROM category_concepts WHERE category_id = ?',
            [$category->id()]
        );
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
    private function toCategories(array $rows): array
    {
        $categories = [];
        foreach ($rows as $row) {
            $categories[] = new Category($row);
        }
        return $categories;
    }
    /**
     * Όλες οι διαφορετικές ετικέτες (concepts) των κατηγοριών μας, με τα ονόματα που έχουμε τώρα.
     * Μια ετικέτα μπορεί να ανήκει σε πολλές κατηγορίες: το GROUP BY τη φέρνει μία φορά.
     */
    public function allConcepts(): array
    {
        return $this->db->all(
            'SELECT concept_id, MAX(label_en) AS label_en, MAX(label_el) AS label_el
FROM category_concepts GROUP BY concept_id ORDER BY concept_id'
        );
    }
    /**
     * Γράφει τα ονόματα μιας ετικέτας σε όλες τις κατηγορίες που την έχουν.
     */
    public function saveConceptLabels(int $conceptId, string $labelEn, string $labelEl): void
    {
        $this->db->run(
            'UPDATE category_concepts SET label_en = ?, label_el = ? WHERE concept_id = ?',
            [$labelEn, $labelEl, $conceptId]
        );
    }
}
