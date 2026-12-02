<?php
require_once '../includes/session.php';
require_once '../includes/db_workspace.php';

ensureLoggedIn();

// Returns the booked intervals of a room or desk on a given day:
// GET ?type=room|desk&id=<id>&date=YYYY-MM-DD  ->  [{start: "HH:MM", end: "HH:MM", label: "..."}]

$type = $_GET['type'] ?? '';
$id = (int)($_GET['id'] ?? 0);
$date = $_GET['date'] ?? '';

$response = [];
if (parseDate($date) && $id > 0) {
  if ($type === 'room') {
    foreach (getMeetingsByDate($date) as $m) {
      if ($m['room_id'] != $id) continue;
      $response[] = [
        'start' => date('H:i', strtotime($m['start_time'])),
        'end' => date('H:i', strtotime($m['end_time'])),
        'label' => $m['title'].' ('.$m['organizer_username'].')',
      ];
    }
  } elseif ($type === 'desk') {
    foreach (getDeskBookingsByDate($date) as $b) {
      if ($b['desk_id'] != $id) continue;
      $response[] = [
        'start' => substr($b['start_time'], 0, 5),
        'end' => substr($b['end_time'], 0, 5),
        'label' => $b['username'],
      ];
    }
  }
}

header("Content-Type: application/json");
echo json_encode($response);
?>

