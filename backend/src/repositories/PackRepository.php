<?php

/*
 * PackRepository.php (Υποσύστημα Ε: πακέτα, FR-22 και FR-23)
 *
 * Ο πίνακας packs: τα πακέτα φωτογραφιών των χρηστών. Επιστρέφει αντικείμενα Pack.
 * Και ο πίνακας pack_photo: ποιες φωτογραφίες έχει κάθε πακέτο και με ποια σειρά (στήλη position).
 */

class PackRepository
{
    /*
     * Το κοινό SELECT: το πακέτο, το όνομα του δημιουργού (JOIN users)
     * και πόσες φωτογραφίες έχει (υπο-ερώτημα που μετράει τις γραμμές του pack_photo).
     */
    private const SELECT_SQL = 'SELECT pk.*, u.name AS owner_name,
            (SELECT COUNT(*) FROM pack_photo pp WHERE pp.pack_id = pk.id) AS photo_count
        FROM packs pk JOIN users u ON u.id = pk.user_id';

    private Database $db;
    private Clock $clock;

    public function __construct(Database $db, Clock $clock)
    {
        $this->db = $db;
        $this->clock = $clock;
    }

    /**
     * Νέο πακέτο (χωρίς φωτογραφίες ακόμα). Επιστρέφει το id του.
     */
    public function create(User $owner, string $title, string $description, bool $isPublic): int
    {
        return $this->db->insert(
            'INSERT INTO packs (user_id, title, description, is_public, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$owner->id(), $title, $description, $isPublic ? 1 : 0, $this->clock->dateTime(), $this->clock->dateTime()]
        );
    }

    public function find(int $id): ?Pack
    {
        $row = $this->db->one(self::SELECT_SQL . ' WHERE pk.id = ?', [$id]);
        return $row === null ? null : new Pack($row);
    }

    /**
     * Το id έρχεται από τη διεύθυνση σαν κείμενο: μόνο ψηφία, αλλιώς 404.
     */
    public function findOrFail(string $id): Pack
    {
        $pack = ctype_digit($id) ? $this->find((int) $id) : null;
        if ($pack === null) {
            throw ApiError::notFound();
        }
        return $pack;
    }

    /**
     * Το πακέτο της διεύθυνσης, αφού ελέγξουμε ότι ο χρήστης μπορεί να το αλλάξει.
     * Πρώτα το checkCanView: ένα ξένο ιδιωτικό πακέτο δίνει 404, σαν να μην υπάρχει.
     */
    public function findEditable(string $id, User $user): Pack
    {
        $pack = $this->findOrFail($id);
        $pack->checkCanView($user);
        $pack->checkCanEdit($user);
        return $pack;
    }

    /**
     * Τα πακέτα ενός χρήστη, τα πιο πρόσφατα αλλαγμένα πρώτα.
     */
    public function ownedBy(User $owner): array
    {
        $rows = $this->db->all(self::SELECT_SQL . ' WHERE pk.user_id = ? ORDER BY pk.updated_at DESC, pk.id DESC', [$owner->id()]);
        $packs = [];
        foreach ($rows as $row) {
            $packs[] = new Pack($row);
        }
        return $packs;
    }

    public function update(Pack $pack, string $title, string $description, bool $isPublic): void
    {
        $this->db->run(
            'UPDATE packs SET title = ?, description = ?, is_public = ?, updated_at = ? WHERE id = ?',
            [$title, $description, $isPublic ? 1 : 0, $this->clock->dateTime(), $pack->id()]
        );
    }

    /**
     * Διαγραφή. Οι γραμμές του pack_photo σβήνονται μόνες τους (ON DELETE CASCADE στη βάση).
     */
    public function delete(Pack $pack): void
    {
        $this->db->run('DELETE FROM packs WHERE id = ?', [$pack->id()]);
    }

    /**
     * Κλειδώνει τη γραμμή του πακέτου μέχρι το τέλος του transaction (FOR UPDATE).
     * Έτσι δύο αιτήματα μαζί (π.χ. δύο γρήγορα κλικ) δεν παίρνουν την ίδια θέση στη σειρά.
     */
    public function lock(Pack $pack): void
    {
        $this->db->one('SELECT id FROM packs WHERE id = ? FOR UPDATE', [$pack->id()]);
    }

    /**
     * Τα ids των φωτογραφιών του πακέτου, με τη σειρά τους.
     */
    public function photoIds(Pack $pack): array
    {
        $ids = $this->db->column('SELECT photo_id FROM pack_photo WHERE pack_id = ? ORDER BY position', [$pack->id()]);
        // σίγουρα αριθμοί (intval σε κάθε στοιχείο), γιατί τους συγκρίνουμε με === (in_array με true)
        return array_map('intval', $ids);
    }

    public function addPhoto(Pack $pack, int $photoId, int $position): void
    {
        $this->db->run('INSERT INTO pack_photo (pack_id, photo_id, position) VALUES (?, ?, ?)', [$pack->id(), $photoId, $position]);
        $this->touch($pack);
    }

    public function removePhoto(Pack $pack, int $photoId): void
    {
        $this->db->run('DELETE FROM pack_photo WHERE pack_id = ? AND photo_id = ?', [$pack->id(), $photoId]);
        $this->touch($pack);
    }

    /**
     * Γράφει τη σειρά: η πρώτη φωτογραφία της λίστας παίρνει θέση 1, η δεύτερη 2, κ.ο.κ.
     */
    public function saveOrder(Pack $pack, array $photoIds): void
    {
        foreach ($photoIds as $index => $photoId) {
            $this->db->run(
                'UPDATE pack_photo SET position = ? WHERE pack_id = ? AND photo_id = ?',
                [$index + 1, $pack->id(), $photoId]
            );
        }
        $this->touch($pack);
    }

    /**
     * Οι φωτογραφίες του πακέτου με τη σειρά τους, για τη σελίδα επεξεργασίας.
     * Τις βλέπει μόνο όποιος μπορεί να αλλάξει το πακέτο, οπότε μπορεί να δει και τη χρονιά.
     */
    public function photos(Pack $pack): array
    {
        $rows = $this->db->all(
            'SELECT p.id, p.europeana_id, p.title, p.year, p.image_source_url, p.europeana_url, p.status
             FROM pack_photo pp JOIN photos p ON p.id = pp.photo_id
             WHERE pp.pack_id = ? ORDER BY pp.position',
            [$pack->id()]
        );
        $list = [];
        foreach ($rows as $row) {
            $list[] = $this->photoData($row);
        }
        return $list;
    }

    /**
     * Μία φωτογραφία του πακέτου για το frontend. Το active είναι false αν η φωτογραφία
     * έχει βγει από το παιχνίδι (π.χ. από αναφορές): τότε δεν θα παιχτεί.
     */
    private function photoData(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'europeanaId' => $row['europeana_id'],
            'title' => $row['title'],
            'year' => (int) $row['year'],
            'imageUrl' => $row['image_source_url'],
            'europeanaUrl' => $row['europeana_url'],
            'active' => $row['status'] === 'active',
        ];
    }

    /**
     * Η «τελευταία αλλαγή» του πακέτου γίνεται τώρα.
     */
    private function touch(Pack $pack): void
    {
        $this->db->run('UPDATE packs SET updated_at = ? WHERE id = ?', [$this->clock->dateTime(), $pack->id()]);
    }
}
