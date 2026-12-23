<?php
/*
* Game.php (Υποσυστήματα Γ και Δ)
*
* Ένα παιχνίδι (μία γραμμή του πίνακα games) σαν αντικείμενο. Εκτός από τα στοιχεία του,
* ξέρει και τους δικούς του κανόνες: σε ποια φάση είναι, ποιος είναι ο host,
* αν μπορεί να μπει νέος παίκτης, αν μπορεί να ξεκινήσει.
*
* Οι φάσεις ενός παιχνιδιού (στήλη status):
* waiting -> lobby, περιμένουμε τον host να πατήσει «Έναρξη»
* round_active -> ο γύρος τρέχει, οι παίκτες απαντάνε
* reveal -> φαίνεται η σωστή χρονιά και οι πόντοι
* finished -> τέλος, τελική κατάταξη
* abandoned -> έφυγαν όλοι
* Η σειρά είναι: waiting -> round_active -> reveal -> round_active -> reveal ... -> finished
*
* Το αντικείμενο είναι μια «φωτογραφία» της γραμμής τη στιγμή που τη διαβάσαμε. Τις αλλαγές
* τις γράφει το GameRepository στη βάση και μετά ξαναδιαβάζουμε το παιχνίδι.
*/
class Game
{
    public const WAITING = 'waiting';
    public const ROUND_ACTIVE = 'round_active';
    public const REVEAL = 'reveal';
    public const FINISHED = 'finished';
    public const ABANDONED = 'abandoned';
    // τρόπος παιχνιδιού: μόνος (solo) ή εναντίον άλλων (multi)
    public const SOLO = 'solo';
    public const MULTI = 'multi';
    // οι γύροι που μπορεί να διαλέξει ο παίκτης: κανονικό (10) ή extended (20)
    public const ROUND_CHOICES = [10, 20];
    private int $id;
    private string $code;
    private int $hostId;
    private string $status;
    private string $mode;
    private string $source;
    private ?int $categoryId;
    private ?int $packId;
    private int $currentRound;
    private int $totalRounds;
    private int $roundSeconds;
    private int $revealSeconds;
    private int $maxPlayers;
    private int $version;
    private ?string $phaseEndsAt;
    /**
     * @param array $row μια γραμμή του πίνακα games
     */
    public function __construct(array $row)
    {
        $this->readBasics($row);
        $this->readSettings($row);
    }
    public function id(): int
    {
        return $this->id;
    }
    public function code(): string
    {
        return $this->code;
    }
    public function status(): string
    {
        return $this->status;
    }
    public function mode(): string
    {
        return $this->mode;
    }
    public function source(): string
    {
        return $this->source;
    }
    public function categoryId(): ?int
    {
        return $this->categoryId;
    }
    public function packId(): ?int
    {
        return $this->packId;
    }
    public function currentRound(): int
    {
        return $this->currentRound;
    }
    public function totalRounds(): int
    {
        return $this->totalRounds;
    }
    public function roundSeconds(): int
    {
        return $this->roundSeconds;
    }
    public function revealSeconds(): int
    {
        return $this->revealSeconds;
    }
    public function version(): int
    {
        return $this->version;
    }
    /**
     * Πότε λήγει η τωρινή φάση (ώρα της βάσης), ή null αν δεν λήγει (lobby, τέλος).
     */
    public function phaseEndsAt(): ?string
    {
        return $this->phaseEndsAt;
    }
    public function isWaiting(): bool
    {
        return $this->status === self::WAITING;
    }
    public function isRoundActive(): bool
    {
        return $this->status === self::ROUND_ACTIVE;
    }
    public function isInReveal(): bool
    {
        return $this->status === self::REVEAL;
    }
    public function isFinished(): bool
    {
        return $this->status === self::FINISHED;
    }
    /**
     * Φαίνεται η σωστή απάντηση; Μόνο στην αποκάλυψη και στο τέλος.
     */
    public function isAnswerVisible(): bool
    {
        return $this->isInReveal() || $this->isFinished();
    }
    public function isSolo(): bool
    {
        return $this->mode === self::SOLO;
    }
    /**
     * Έχει ανοίξει ήδη κάποιος γύρος; (πριν από την έναρξη το current_round είναι 0)
     */
    public function hasStarted(): bool
    {
        return $this->currentRound > 0;
    }
    /**
     * Μένουν κι άλλοι γύροι μετά τον τωρινό;
     */
    public function hasMoreRounds(): bool
    {
        return $this->currentRound < $this->totalRounds;
    }
    public function isHostedBy(User $user): bool
    {
        return $this->hostId === $user->id();
    }
    public function isHostId(int $userId): bool
    {
        return $this->hostId === $userId;
    }
    /**
     * Κάποια πράγματα (έναρξη, επόμενος γύρος) τα κάνει μόνο ο host.
     */
    public function checkIsHost(User $user): void
    {
        if (!$this->isHostedBy($user)) {
            throw new ApiError(403, 'Μόνο ο host μπορεί να το κάνει αυτό.');
        }
    }
    /**
     * Μπορεί να μπει νέος παίκτης; Όχι αν το παιχνίδι είναι solo, αν έχει ήδη ξεκινήσει
     * ή αν το lobby είναι γεμάτο.
     */
    public function checkCanJoin(int $activePlayers): void
    {
        if ($this->isSolo()) {
            throw new ApiError(409, 'Αυτό είναι παιχνίδι solo, δεν μπορεί να μπει άλλος παίκτης.');
        }
        if (!$this->isWaiting()) {
            throw new ApiError(409, 'Το παιχνίδι έχει ήδη ξεκινήσει.');
        }
        if ($activePlayers >= $this->maxPlayers) {
            throw new ApiError(409, 'Το lobby είναι γεμάτο.');
        }
    }
    /**
     * Μπορεί να ξεκινήσει; Πρέπει να είναι ακόμα στο lobby, και αν είναι
     * «εναντίον άλλων» χρειάζονται τουλάχιστον 2 παίκτες.
     */
    public function checkCanStart(int $activePlayers): void
    {
        if (!$this->isWaiting()) {
            throw new ApiError(409, 'Το παιχνίδι έχει ήδη ξεκινήσει.');
        }
        if (!$this->isSolo() && $activePlayers < 2) {
            throw new ApiError(409, 'Περίμενε να μπει τουλάχιστον ένας ακόμα παίκτης (στείλε του τον κωδικό).');
        }
    }
    private function readBasics(array $row): void
    {
        $this->id = (int) $row['id'];
        $this->code = $row['code'];
        $this->hostId = (int) $row['host_id'];
        $this->status = $row['status'];
        $this->currentRound = (int) $row['current_round'];
        $this->version = (int) $row['version'];
        $this->phaseEndsAt = $row['phase_ends_at'];
    }
    private function readSettings(array $row): void
    {
        $this->mode = $row['mode'];
        $this->source = $row['source'];
        // το (int) θα έκανε το null 0, γι' αυτό ελέγχουμε πρώτα αν είναι null
        $this->categoryId = $row['category_id'] === null ? null : (int) $row['category_id'];
        $this->packId = $row['pack_id'] === null ? null : (int) $row['pack_id'];
        $this->totalRounds = (int) $row['total_rounds'];
        $this->roundSeconds = (int) $row['round_seconds'];
        $this->revealSeconds = (int) $row['reveal_seconds'];
        $this->maxPlayers = (int) $row['max_players'];
    }
}
