<?php
/*
* Tests για την EuropeanaQuery: σωστό ερώτημα, και ό,τι γράψει ο χρήστης δεν το «σπάει».
*/

use PHPUnit\Framework\TestCase as PHPUnitTestCase;

class EuropeanaQueryTest extends PHPUnitTestCase
{
    /**
     * Όλες οι τιμές μιας παραμέτρου (π.χ. όλα τα qf).
     */
    private function valuesOf(array $params, string $name): array
    {
        $values = [];
        foreach ($params as $pair) {
            if ($pair[0] === $name) {
                $values[] = $pair[1];
            }
        }
        return $values;
    }
    public function test_query_parts_are_joined_with_and(): void
    {
        $query = new EuropeanaQuery();
        $query->years(1950, 1959);
        $query->concepts([3337, 3225]);
        $this->assertSame(
            'YEAR:[1950 TO 1959] AND (skos_concept:"http://data.europeana.eu/concept/3337" OR
skos_concept:"http://data.europeana.eu/concept/3225")',
            $this->valuesOf($query->params(10), 'query')[0]
        );
    }
    public function test_blocked_providers_become_negative_filters(): void
    {
        $query = new EuropeanaQuery();
        $query->excludeProviders(['Catwalk Pictures']);
        $filters = $this->valuesOf($query->params(10), 'qf');
        $this->assertContains('TYPE:IMAGE', $filters);
        $this->assertContains('-DATA_PROVIDER:"Catwalk Pictures"', $filters);
    }
    public function test_user_text_cannot_break_the_query(): void
    {
        $query = new EuropeanaQuery();
        $query->text('tram" OR [*');
        $text = $this->valuesOf($query->params(10), 'query')[0];
        $this->assertStringNotContainsString('"', $text);
        $this->assertStringNotContainsString('[', $text);
    }
    public function test_api_key_is_not_added_by_the_query(): void
    {
        $query = new EuropeanaQuery();
        $this->assertSame([], $this->valuesOf($query->params(10), 'wskey'));
    }
}
