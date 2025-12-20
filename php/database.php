<?php
// Database i thjeshtë përmes file-sh për të ruajtur rezervimet
function saveReservation($data, $token) {
    $reservations = getReservations();
    $reservations[$token] = [
        'data' => $data,
        'status' => 'pending', // pending, confirmed, rejected
        'created_at' => date('Y-m-d H:i:s')
    ];
    file_put_contents('reservations.json', json_encode($reservations));
}

function getReservation($token) {
    $reservations = getReservations();
    return $reservations[$token] ?? null;
}

function updateReservationStatus($token, $status) {
    $reservations = getReservations();
    if (isset($reservations[$token])) {
        $reservations[$token]['status'] = $status;
        $reservations[$token]['responded_at'] = date('Y-m-d H:i:s');
        file_put_contents('reservations.json', json_encode($reservations));
        return true;
    }
    return false;
}

function getReservations() {
    if (!file_exists('reservations.json')) {
        return [];
    }
    $data = file_get_contents('reservations.json');
    return json_decode($data, true) ?: [];
}
?>