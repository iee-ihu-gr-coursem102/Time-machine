<?php 
//Θα επιστρέφουμε json με utf-8 encoding για ελληνικα
header('Content-Type: application/json; charset=utf-8');
//περνουμε τγ διευθυνση ποιυ ζητησε ο browser
$uri = $_SERVER['REQUEST_URI'];
//κραταμε μονο το path
$path = parse_url($uri, PHP_URL_PATH);

    if($path==='/api/ping'){
        // όλα καλά: ο κωδικός μένει 200 (η προεπιλογή)
        $data = ['ok' => true]; 
    }
    elseif ($path==='/api/hello'){
        // όλα καλά: ο κωδικός μένει 200 (η προεπιλογή)
        $data = ['message' => 'Γεια!']; 
    }
    else {
        // καμία διεύθυνση δεν ταιριάζει: 404 = δεν βρέθηκε
        http_response_code(404);
        $data = ['message' => 'Δεν βρέθηκε.'];
    }

// Ο πίνακας της PHP γίνεται κείμενο JSON και φεύγει προς τον browser

echo json_encode($data, JSON_UNESCAPED_UNICODE);