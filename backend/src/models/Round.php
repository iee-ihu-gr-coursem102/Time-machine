<?php
/*
* Round.php (Υποσύστημα Δ: gameplay)
*
* Ένας γύρος ενός παιχνιδιού (μία γραμμή του πίνακα rounds): ποιος γύρος είναι
* (1, 2, 3...) και ποια φωτογραφία δείχνει.
*/
class Round
{
    private int $id;
    private int $number;
    private int $photoId;
    /**
     * @param array $row μια γραμμή του πίνακα rounds
     */
    public function __construct(array $row)
    {
        $this->id = (int) $row['id'];
        $this->number = (int) $row['number'];
        $this->photoId = (int) $row['photo_id'];
    }
    public function id(): int
    {
        return $this->id;
    }
    public function number(): int
    {
        return $this->number;
    }
    public function photoId(): int
    {
        return $this->photoId;
    }
}
