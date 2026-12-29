<?php

/*
* Tests για το scripts/sync_concepts.php (FR-07): τα ονόματα των ετικετών έρχονται από το Entity API.
* Δεν βγαίνουμε στο internet: το FakeHttpClient απαντά με το $this->http->conceptJson.
*/
class ConceptSyncTest extends TestCase
{
    /**
     * Μια κατηγορία με μία ετικέτα (την 3337), όπως θα ερχόταν από το categories.json.
     */
    private function makeCategoryWithConcept(string $labelEl): void
    {
        $this->services->categories->save([
            'slug' => 'ports',
            'name' => 'Λιμάνια',
            'parent' => null,
            'keywords' => ['port'],
            'min_score' => 3,
            'require_photo' => true,
            'concepts' => [['id' => 3337, 'label_en' => 'Harbour', 'label_el' => $labelEl]],
        ]);
    }
    private function labels(): array
    {
        return $this->db->one('SELECT label_en, label_el FROM category_concepts WHERE concept_id = 3337');
    }
    public function test_names_come_from_the_entity_api(): void
    {
        $this->makeCategoryWithConcept('');
        $result = $this->services->conceptSync->syncAll();
        $this->assertSame(['total' => 1, 'updated' => 1, 'failed' => 0], $result);
        $this->assertSame(['label_en' => 'Port', 'label_el' => 'Λιμάνι'], $this->labels());
        $this->assertStringContainsString('/entity/concept/3337.json', end($this->http->urls));
    }
    public function test_old_greek_name_stays_if_europeana_has_none(): void
    {
        $this->makeCategoryWithConcept('Λιμάνι παλιό');
        $this->http->conceptJson = ['prefLabel' => ['en' => ['Port']]];
        $this->services->conceptSync->syncAll();
        $this->assertSame(['label_en' => 'Port', 'label_el' => 'Λιμάνι παλιό'], $this->labels());
    }
}
