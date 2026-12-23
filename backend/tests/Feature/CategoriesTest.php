<?php
/*
* CategoriesTest.php
*
* Η λίστα των κατηγοριών (GET /api/categories).
*/
class CategoriesTest extends TestCase
{
    public function testGuestCannotSeeCategories(): void
    {
        $this->get('/api/categories')->assertStatus(401);
    }
    public function testListAfterSeeding(): void
    {
        $count = $this->services->seeder->seedCategories();
        $result = $this->actingAs($this->makeUser())->get('/api/categories')->assertOk();
        $result->assertJsonCount($count, 'categories');
        // κάθε κατηγορία έχει ακριβώς αυτά τα πεδία (και όχι π.χ. τα keywords)
        $this->assertSame(['id', 'slug', 'name', 'parentId', 'photoCount'], array_keys($result->json(
            'categories.0'
        )));
        $result->assertJsonPath('totalPhotos', 0);
    }
    public function testSubcategoryKnowsItsParent(): void
    {
        $this->services->seeder->seedCategories();
        $categories = $this->actingAs($this->makeUser())->get('/api/categories')->json('categories');
        // ψάχνουμε τα «Αυτοκίνητα» (cars) και τις «Μεταφορές» (transport) στη λίστα
        $bySlug = array_column($categories, null, 'slug');
        $this->assertSame($bySlug['transport']['id'], $bySlug['cars']['parentId']);
        $this->assertNull($bySlug['transport']['parentId']);
    }
    public function testSeedingTwiceDoesNotDuplicate(): void
    {
        $this->services->seeder->seedCategories();
        $this->services->seeder->seedCategories();
        $this->assertSame(23, (int) $this->db->value('SELECT COUNT(*) FROM categories'));
    }
}
