<?php

/*
 * Tests για την αναζήτηση στην Europeana από τον επεξεργαστή πακέτων (FR-21).
 * Δεν βγαίνουμε στο internet: το FakeHttpClient απαντά με ένα έτοιμο JSON ($this->http->searchJson).
 */

class EuropeanaSearchTest extends TestCase
{
    /**
     * Ένα τεκμήριο της Europeana, όπως έρχεται από το Search API.
     */
    private function item(string $id, array $years): array
    {
        return [
            'id' => $id,
            'title' => ['Πλατεία ' . $id],
            'year' => $years,
            'country' => ['Greece'],
            'dataProvider' => ['Μουσείο'],
            'edmIsShownBy' => ['https://museum.example/' . $id . '.jpg'],
        ];
    }

    public function test_only_items_with_one_exact_year_come_back(): void
    {
        $this->http->searchJson = ['totalResults' => 3, 'nextCursor' => 'abc', 'items' => [
            $this->item('/1/good', ['1955']),
            $this->item('/1/two-years', ['1955', '1960']),
            $this->item('/1/full-date', ['19550625']),
        ]];
        $result = $this->actingAs($this->makeUser())->get('/api/europeana/search?decade=1950&text=Αθήνα')->assertOk();
        $result->assertJsonCount(1, 'items')->assertJsonPath('items.0.europeanaId', '/1/good');
        $result->assertJsonPath('items.0.year', 1955)->assertJsonPath('nextCursor', 'abc');
    }

    public function test_filters_go_to_the_europeana_query_and_the_key_never_comes_back(): void
    {
        $result = $this->actingAs($this->makeUser())->get('/api/europeana/search?decade=1920&country=Greece&text=port')->assertOk();
        $url = urldecode(end($this->http->urls));
        $this->assertStringContainsString('YEAR:[1920 TO 1929]', $url);
        $this->assertStringContainsString('COUNTRY:"Greece"', $url);
        $this->assertStringNotContainsString('wskey', $result->content());
    }

    public function test_wrong_decade_gives_422(): void
    {
        $this->actingAs($this->makeUser())->get('/api/europeana/search?decade=1955')->assertStatus(422);
    }

    public function test_thumbnail_comes_through_our_backend(): void
    {
        // σβήνουμε τη μικρογραφία αν έμεινε από προηγούμενο τρέξιμο των tests, ώστε να κατέβει ξανά
        $cached = getenv('STORAGE_PATH') . '/thumbnails/' . md5('https://museum.example/1.jpg') . '.jpg';
        if (file_exists($cached)) {
            unlink($cached);
        }
        $uri = urlencode('https://museum.example/1.jpg');
        $this->actingAs($this->makeUser())->get("/api/europeana/thumbnail?uri=$uri")->assertOk();
        // την εικόνα τη ζητήσαμε από την υπηρεσία μικρογραφιών της Europeana, όχι από όποια διεύθυνση μας έδωσαν
        $this->assertStringStartsWith('https://api.europeana.eu/thumbnail/', end($this->http->urls));
    }

    public function test_guest_gets_401(): void
    {
        $this->get('/api/europeana/search')->assertStatus(401);
    }
}
