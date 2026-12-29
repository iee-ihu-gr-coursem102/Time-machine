<?php

/*
* Tests για την EuropeanaItem: ποια τεκμήρια κρατάμε και ποια απορρίπτουμε.
*/

use PHPUnit\Framework\TestCase as PHPUnitTestCase;

class EuropeanaMapperTest extends PHPUnitTestCase
{
    /**
     * Ένα «καλό» τεκμήριο, όπως θα ερχόταν από την Europeana.
     */
    private function goodItem(): array
    {
        return [
            'id' => '/2021672/resource_123',
            'title' => ['Οδός Ερμού'],
            'year' => ['1955'],
            'country' => ['Greece'],
            'dataProvider' => ['Μουσείο'],
            'edmIsShownBy' => ['https://images.example.org/1.jpg'],
            'edmConcept' => ['http://data.europeana.eu/concept/3337', 'http://example.org/other'],
            // το guid έχει μέσα το κλειδί μας: δεν πρέπει να περάσει ποτέ στα δεδομένα μας
            'guid' => 'https://www.europeana.eu/item/2021672/resource_123?wskey=SECRETKEY',
        ];
    }
    /**
     * Το τεκμήριο με μία αλλαγή στο πεδίο $field (null = το σβήνουμε).
     */
    private function itemWith(string $field, ?array $value): EuropeanaItem
    {
        $raw = $this->goodItem();
        $raw[$field] = $value;
        if ($value === null) {
            unset($raw[$field]);
        }
        return new EuropeanaItem($raw);
    }
    public function test_good_item_is_mapped(): void
    {
        $item = new EuropeanaItem($this->goodItem());
        $this->assertTrue($item->isUsable());
        $this->assertSame(1955, $item->year());
        $this->assertSame(1950, $item->photoValues()[3]);
        $this->assertSame([3337], $item->conceptIds());
        $this->assertSame('https://www.europeana.eu/item/2021672/resource_123', $item->europeanaUrl());
    }
    public function test_full_date_instead_of_year_is_rejected(): void
    {
        $this->assertFalse($this->itemWith('year', ['19520625'])->isUsable());
    }
    public function test_item_with_two_years_is_rejected(): void
    {
        $this->assertFalse($this->itemWith('year', ['1950', '1960'])->isUsable());
    }
    public function test_item_outside_game_years_is_rejected(): void
    {
        $this->assertFalse($this->itemWith('year', ['2015'])->isUsable());
    }
    public function test_item_without_image_is_rejected(): void
    {
        $this->assertFalse($this->itemWith('edmIsShownBy', null)->isUsable());
    }
    public function test_api_key_from_guid_never_appears_in_result(): void
    {
        $item = new EuropeanaItem($this->goodItem());
        $this->assertStringNotContainsString('SECRETKEY', json_encode($item->photoValues()));
    }
}
