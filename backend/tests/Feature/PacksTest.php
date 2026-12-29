<?php

/*
 * Tests για τη διαχείριση πακέτων (FR-22):
 *   - ο χρήστης φτιάχνει, αλλάζει και διαγράφει τα πακέτα του
 *   - μόνο ο δημιουργός ή ο διαχειριστής αλλάζει ένα πακέτο (έλεγχος στον server)
 *   - ένα ιδιωτικό πακέτο δεν το βλέπει κανείς άλλος
 */

class PacksTest extends TestCase
{
    private const FORM = ['title' => 'Αθήνα του 1950', 'description' => 'Δρόμοι και πλατείες', 'is_public' => false];

    /**
     * Ο χρήστης φτιάχνει ένα πακέτο. Επιστρέφει το id του.
     */
    private function createPack(User $owner, array $changes = []): int
    {
        $result = $this->actingAs($owner)->post('/api/packs', array_merge(self::FORM, $changes))->assertStatus(201);
        return $result->json()['pack']['id'];
    }

    public function test_user_creates_a_pack_and_sees_it_in_his_list(): void
    {
        $owner = $this->makeUser();
        $this->createPack($owner);
        $list = $this->actingAs($owner)->get('/api/packs/mine')->assertOk();
        $list->assertJsonCount(1, 'packs')->assertJsonPath('packs.0.title', 'Αθήνα του 1950');
        $list->assertJsonPath('packs.0.photoCount', 0)->assertJsonPath('packs.0.canEdit', true);
    }

    public function test_owner_can_update_and_delete(): void
    {
        $owner = $this->makeUser();
        $id = $this->createPack($owner);
        $changed = array_merge(self::FORM, ['title' => 'Νέος τίτλος', 'is_public' => true]);
        $this->actingAs($owner)->put("/api/packs/$id", $changed)->assertOk()->assertJsonPath('pack.isPublic', true);
        $this->actingAs($owner)->delete("/api/packs/$id")->assertOk();
        $this->actingAs($owner)->get("/api/packs/$id")->assertStatus(404);
    }

    public function test_other_user_cannot_change_a_public_pack(): void
    {
        $id = $this->createPack($this->makeUser('Δημιουργός'), ['is_public' => true]);
        $other = $this->makeUser('Άλλος');
        $this->actingAs($other)->get("/api/packs/$id")->assertOk()->assertJsonPath('pack.canEdit', false);
        $this->actingAs($other)->put("/api/packs/$id", self::FORM)->assertStatus(403);
        $this->actingAs($other)->delete("/api/packs/$id")->assertStatus(403);
    }

    public function test_private_pack_is_hidden_from_others_but_not_from_admin(): void
    {
        $id = $this->createPack($this->makeUser('Δημιουργός'));
        $this->actingAs($this->makeUser('Άλλος'))->get("/api/packs/$id")->assertStatus(404);
        $admin = $this->makeAdmin();
        $this->actingAs($admin)->put("/api/packs/$id", self::FORM)->assertOk();
    }

    public function test_title_and_visibility_are_checked(): void
    {
        $owner = $this->makeUser();
        $this->actingAs($owner)->post('/api/packs', ['title' => 'Α', 'is_public' => false])->assertStatus(422);
        $this->actingAs($owner)->post('/api/packs', ['title' => 'Σωστός τίτλος', 'is_public' => 'ναι'])->assertStatus(422);
    }

    public function test_guest_gets_401(): void
    {
        $this->get('/api/packs/mine')->assertStatus(401);
        $this->post('/api/packs', self::FORM)->assertStatus(401);
    }
}
