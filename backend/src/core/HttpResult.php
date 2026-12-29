<?php

/*
* HttpResult.php
*
* Η απάντηση που πήραμε από έναν άλλο server (Europeana, μουσείο): ο κωδικός, ο τύπος και το περιεχόμενο.
*/
class HttpResult
{
    private int $status;
    private string $contentType;
    private string $body;
    public function __construct(int $status, string $contentType, string $body)
    {
        $this->status = $status;
        $this->contentType = $contentType;
        $this->body = $body;
    }
    public function status(): int
    {
        return $this->status;
    }
    public function body(): string
    {
        return $this->body;
    }
    /**
     * Πήγε καλά; (ο κωδικός 200 σημαίνει «εντάξει»)
     */
    public function isOk(): bool
    {
        return $this->status === 200;
    }
    /**
     * Είναι εικόνα; Ο τύπος πρέπει να ξεκινάει με "image/" (π.χ. image/jpeg).
     */
    public function isImage(): bool
    {
        return strpos($this->contentType, 'image/') === 0;
    }
}
