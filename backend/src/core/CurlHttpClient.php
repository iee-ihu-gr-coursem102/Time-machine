<?php

/*
* CurlHttpClient.php
*
* Η «πραγματική» υλοποίηση του HttpClient: κατεβάζει από το internet με το curl.
* (βλ. HttpClient.php για το τι είναι το interface)
*/
class CurlHttpClient implements HttpClient
{
    public function get(string $url, int $timeout): ?HttpResult
    {
        $curl = curl_init($url);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
// να επιστρέψει το σώμα αντί να το τυπώσει
        curl_setopt($curl, CURLOPT_FOLLOWLOCATION, true);
// να ακολουθεί τα redirect
        curl_setopt($curl, CURLOPT_MAXREDIRS, 5);
        curl_setopt($curl, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($curl, CURLOPT_USERAGENT, 'Time-machine/1.0 (university project)');
        $body = curl_exec($curl);
        if ($body === false) {
            return null;
        }
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $type = (string) curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
        return new HttpResult($status, $type, $body);
    }
}
