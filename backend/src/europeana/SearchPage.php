<?php
/*
* SearchPage.php (Υποσύστημα Β: Europeana)
*
* Μία σελίδα αποτελεσμάτων της Europeana: τα τεκμήρια (σαν αντικείμενα EuropeanaItem),
* πόσα υπάρχουν συνολικά και ο «cursor» για την επόμενη σελίδα.
* Από όλη την απάντηση κρατάμε ΜΟΝΟ αυτά.
*/
class SearchPage
{
    private int $total;
    private array $items = [];
    private ?string $nextCursor;
    /**
     * @param array $json η απάντηση της Europeana, όπως ήρθε (σαν πίνακας)
     */
    public function __construct(array $json)
    {
        $this->total = (int) ($json['totalResults'] ?? 0);
        $this->nextCursor = $json['nextCursor'] ?? null;
        foreach ($json['items'] ?? [] as $item) {
            $this->items[] = new EuropeanaItem($item);
        }
    }
    public function total(): int
    {
        return $this->total;
    }
    /**
     * @return EuropeanaItem[]
     */
    public function items(): array
    {
        return $this->items;
    }
    /**
     * Ο cursor της επόμενης σελίδας, ή null αν αυτή ήταν η τελευταία.
     */
    public function nextCursor(): ?string
    {
        return $this->nextCursor;
    }
}
