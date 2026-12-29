<?php

/*
 * Tests για τις φωτογραφίες των πακέτων (FR-23):
 *   - ο δημιουργός προσθέτει φωτογραφίες από την Europeana, και αυτές μπαίνουν στον κατάλογο
 *   - η χρονιά έρχεται από την Europeana, ποτέ από τον browser
 *   - αφαίρεση και αλλαγή σειράς, με θέσεις 1, 2, 3, ... χωρίς κενά
 *   - το πακέτο παίζεται μόνο με τουλάχιστον 5 φωτογραφίες
 * Δεν βγαίνουμε στο internet: το FakeHttpClient απαντά με το $this->http->searchJson.
 */

class PackPhotosTest extends TestCase
{
    /**
     * Η «Europeana» θα απαντήσει με αυτό το ένα τεκμήριο.
     */
    private function europeanaHas(string $id, array $years = ['1955']): void
    {
        $this->http->searchJson = ['totalResults' => 1, 'items' => [[
            'id' => $id,
            'title' => ['Λιμάνι ' . $id],
            'year' => $years,
            'dataProvider' => ['Μουσείο'],
            'edmIsShownBy' => ['https://museum.example' . $id . '.jpg'],
        ]]];
    }

    private function createPack(User $owner, bool $isPublic = false): int
    {
        $form = ['title' => 'Λιμάνια', 'description' => '', 'is_public' => $isPublic];
        return $this->actingAs($owner)->post('/api/packs', $form)->assertStatus(201)->json()['pack']['id'];
    }

    /**
     * Ο $user προσθέτει στο πακέτο το τεκμήριο $id. Επιστρέφει την απάντηση.
     */
    private function add(User $user, int $packId, string $id, array $extra = []): ApiResult
    {
        $this->europeanaHas($id);
        return $this->actingAs($user)->post("/api/packs/$packId/photos", array_merge(['europeana_id' => $id], $extra));
    }

    /**
     * Τα europeana ids των φωτογραφιών της απάντησης, με τη σειρά τους.
     */
    private function order(ApiResult $result): array
    {
        return array_column($result->json()['photos'], 'europeanaId');
    }

    public function test_owner_adds_a_photo_and_the_year_comes_from_europeana(): void
    {
        $owner = $this->makeUser();
        $packId = $this->createPack($owner);
        // ο browser προσπαθεί να στείλει άλλη χρονιά: δεν τη λαμβάνουμε υπόψη
        $result = $this->add($owner, $packId, '/1/a', ['year' => 1999])->assertStatus(201);
        $result->assertJsonCount(1, 'photos')->assertJsonPath('photos.0.year', 1955)->assertJsonPath('minPhotos', 5);
        $this->assertStringContainsString('europeana_id:"/1/a"', urldecode(end($this->http->urls)));
        $this->assertSame(1955, (int) $this->db->value("SELECT year FROM photos WHERE europeana_id = '/1/a'"));
    }

    public function test_same_photo_twice_gives_409(): void
    {
        $owner = $this->makeUser();
        $packId = $this->createPack($owner);
        $this->add($owner, $packId, '/1/a')->assertStatus(201);
        $this->add($owner, $packId, '/1/a')->assertStatus(409);
    }

    public function test_items_that_cannot_be_played_are_refused(): void
    {
        $owner = $this->makeUser();
        $packId = $this->createPack($owner);
        $this->europeanaHas('/1/two-years', ['1955', '1960']);
        $this->actingAs($owner)->post("/api/packs/$packId/photos", ['europeana_id' => '/1/two-years'])->assertStatus(422);
        // λάθος μορφή id: σταματάει πριν ρωτήσουμε την Europeana
        $this->actingAs($owner)->post("/api/packs/$packId/photos", ['europeana_id' => 'x" OR *'])->assertStatus(422);
    }

    public function test_excluded_photo_cannot_be_added(): void
    {
        $owner = $this->makeUser();
        $this->add($owner, $this->createPack($owner), '/1/a')->assertStatus(201);
        $this->db->run("UPDATE photos SET status = 'excluded' WHERE europeana_id = '/1/a'");
        $this->add($owner, $this->createPack($owner), '/1/a')->assertStatus(422);
    }

    public function test_move_and_remove_keep_the_order_without_gaps(): void
    {
        $owner = $this->makeUser();
        $packId = $this->createPack($owner);
        foreach (['/1/a', '/1/b', '/1/c'] as $id) {
            $this->add($owner, $packId, $id);
        }
        $c = (int) $this->db->value("SELECT id FROM photos WHERE europeana_id = '/1/c'");
        $a = (int) $this->db->value("SELECT id FROM photos WHERE europeana_id = '/1/a'");
        $moved = $this->actingAs($owner)->post("/api/packs/$packId/photos/$c/move", ['direction' => 'up'])->assertOk();
        $this->assertSame(['/1/a', '/1/c', '/1/b'], $this->order($moved));
        // η πρώτη δεν ανεβαίνει άλλο
        $this->actingAs($owner)->post("/api/packs/$packId/photos/$a/move", ['direction' => 'up'])->assertOk();
        $removed = $this->actingAs($owner)->delete("/api/packs/$packId/photos/$a")->assertOk();
        $this->assertSame(['/1/c', '/1/b'], $this->order($removed));
        $this->assertSame([1, 2], $this->db->column('SELECT position FROM pack_photo WHERE pack_id = ? ORDER BY position', [$packId]));
    }

    public function test_pack_is_playable_with_five_photos(): void
    {
        $owner = $this->makeUser();
        $packId = $this->createPack($owner);
        foreach (['/1/a', '/1/b', '/1/c', '/1/d'] as $id) {
            $this->add($owner, $packId, $id);
        }
        $this->actingAs($owner)->get("/api/packs/$packId")->assertJsonPath('pack.playable', false);
        $this->add($owner, $packId, '/1/e');
        $this->actingAs($owner)->get("/api/packs/$packId")->assertJsonPath('pack.playable', true)->assertJsonPath('pack.photoCount', 5);
    }

    public function test_only_the_owner_changes_the_photos(): void
    {
        $owner = $this->makeUser('Δημιουργός');
        $other = $this->makeUser('Άλλος');
        $public = $this->createPack($owner, true);
        $this->add($other, $public, '/1/a')->assertStatus(403);
        $this->actingAs($other)->get("/api/packs/$public/photos")->assertStatus(403);
        $this->add($other, $this->createPack($owner), '/1/a')->assertStatus(404);
        $this->add($this->makeAdmin(), $public, '/1/a')->assertStatus(201);
    }

    public function test_guest_gets_401(): void
    {
        $packId = $this->createPack($this->makeUser());
        // «αποσύνδεση»: βγάζουμε τον χρήστη από το session
        unset($_SESSION['user_id']);
        $this->get("/api/packs/$packId/photos")->assertStatus(401);
    }
}
