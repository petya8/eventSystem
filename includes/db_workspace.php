<?php
require_once "db.php";
require_once "config.php";

// Helpers

/**
 * Parses a 'Y-m-d' date and an 'H:i' time into a DateTimeImmutable, or null if invalid.
 */
function parseDateTime($date, $time) {
  $dt = DateTimeImmutable::createFromFormat('!Y-m-d H:i', trim((string)$date).' '.trim((string)$time));
  if (!$dt) return null;
  $errors = DateTimeImmutable::getLastErrors();
  if ($errors && ($errors['warning_count'] || $errors['error_count'])) return null;
  return $dt;
}

/**
 * Parses a 'Y-m-d' date, or returns null if invalid.
 */
function parseDate($date) {
  $dt = DateTimeImmutable::createFromFormat('!Y-m-d', trim((string)$date));
  if (!$dt || $dt->format('Y-m-d') !== trim((string)$date)) return null;
  return $dt;
}

/**
 * Validates a booking interval on a single day.
 * Returns [DateTimeImmutable $start, DateTimeImmutable $end, string[] $errors].
 */
function validateInterval($date, $start_time, $end_time) {
  global $config;
  $errors = [];

  $start = parseDateTime($date, $start_time);
  $end = parseDateTime($date, $end_time);

  if (!parseDate($date)) {
    $errors[] = 'Please choose a valid date.';
  }
  if (!$start || !$end) {
    $errors[] = 'Please choose a valid start and end time.';
    return [$start, $end, $errors];
  }
  if ($end <= $start) {
    $errors[] = 'End time must be after start time.';
  }

  $open = parseDateTime($date, $config['workday_start']);
  $close = parseDateTime($date, $config['workday_end']);
  if ($open && $close && ($start < $open || $end > $close)) {
    $errors[] = "Bookings must be between {$config['workday_start']} and {$config['workday_end']}.";
  }

  if ($start < new DateTimeImmutable('now')) {
    $errors[] = 'You cannot book in the past.';
  }

  return [$start, $end, $errors];
}

// Rooms

function getRooms() {
  $pdo = getPDO();
  return $pdo->query('SELECT * FROM rooms ORDER BY name')->fetchAll();
}

function getRoomById($room_id) {
  $pdo = getPDO();
  $stmt = $pdo->prepare('SELECT * FROM rooms WHERE room_id = ?');
  $stmt->execute([$room_id]);
  return $stmt->fetch();
}

function createRoom($name, $capacity, $description) {
  $pdo = getPDO();
  try {
    $stmt = $pdo->prepare('INSERT INTO rooms (name, capacity, description) VALUES (?, ?, ?)');
    $stmt->execute([$name, $capacity, $description ?: null]);
  } catch (\PDOException $e) {
    if ($e->getCode() === '23000') return false; // duplicate name
    throw $e;
  }
  return $pdo->lastInsertId();
}

// Desks

function getDesks() {
  $pdo = getPDO();
  return $pdo->query('SELECT * FROM desks ORDER BY name')->fetchAll();
}

function getDeskById($desk_id) {
  $pdo = getPDO();
  $stmt = $pdo->prepare('SELECT * FROM desks WHERE desk_id = ?');
  $stmt->execute([$desk_id]);
  return $stmt->fetch();
}

function createDesk($name, $location) {
  $pdo = getPDO();
  try {
    $stmt = $pdo->prepare('INSERT INTO desks (name, location) VALUES (?, ?)');
    $stmt->execute([$name, $location ?: null]);
  } catch (\PDOException $e) {
    if ($e->getCode() === '23000') return false; // duplicate name
    throw $e;
  }
  return $pdo->lastInsertId();
}

// Meetings - queries

function getMeetingsByDate($date) {
  $pdo = getPDO();
  $stmt = $pdo->prepare('SELECT m.*,
                                r.name AS room_name,
                                u.username AS organizer_username
                         FROM meetings m
                         JOIN rooms r ON r.room_id = m.room_id
                         JOIN users u ON u.id = m.organizer_id
                         WHERE m.start_time < ? AND m.end_time > ?
                         ORDER BY m.start_time');
  $stmt->execute([$date.' 23:59:59', $date.' 00:00:00']);
  return $stmt->fetchAll();
}

function getMeetingById($meeting_id) {
  $pdo = getPDO();
  $stmt = $pdo->prepare('SELECT m.*,
                                r.name AS room_name,
                                r.capacity AS room_capacity,
                                u.username AS organizer_username
                         FROM meetings m
                         JOIN rooms r ON r.room_id = m.room_id
                         JOIN users u ON u.id = m.organizer_id
                         WHERE m.meeting_id = ?');
  $stmt->execute([$meeting_id]);
  return $stmt->fetch();
}

function getMeetingInvites($meeting_id) {
  $pdo = getPDO();
  $stmt = $pdo->prepare('SELECT mi.user_id, mi.status, u.username
                         FROM meeting_invites mi
                         JOIN users u ON u.id = mi.user_id
                         WHERE mi.meeting_id = ?
                         ORDER BY u.username');
  $stmt->execute([$meeting_id]);
  return $stmt->fetchAll();
}

/**
 * Upcoming meetings the user organizes or is invited to.
 * `my_status` is 'organizer' or the invite status.
 */
function getUserUpcomingMeetings($user_id) {
  $pdo = getPDO();
  $stmt = $pdo->prepare("SELECT m.*,
                                r.name AS room_name,
                                u.username AS organizer_username,
                                IF(m.organizer_id = ?, 'organizer', mi.status) AS my_status
                         FROM meetings m
                         JOIN rooms r ON r.room_id = m.room_id
                         JOIN users u ON u.id = m.organizer_id
                         LEFT JOIN meeting_invites mi ON mi.meeting_id = m.meeting_id AND mi.user_id = ?
                         WHERE (m.organizer_id = ? OR mi.user_id IS NOT NULL)
                           AND m.end_time >= NOW()
                         ORDER BY m.start_time");
  $stmt->execute([$user_id, $user_id, $user_id]);
  return $stmt->fetchAll();
}

function _findRoomConflict($pdo, $room_id, $start, $end, $exclude_meeting_id = null) {
  $stmt = $pdo->prepare('SELECT m.meeting_id, m.title, m.start_time, m.end_time
                         FROM meetings m
                         WHERE m.room_id = ?
                           AND m.start_time < ?
                           AND m.end_time > ?
                           AND m.meeting_id <> ?
                         LIMIT 1');
  $stmt->execute([$room_id, $end, $start, $exclude_meeting_id ?? 0]);
  return $stmt->fetch();
}

// Meetings - mutations

function _insertInvites($pdo, $meeting_id, $organizer_id, $user_ids) {
  $stmt = $pdo->prepare('INSERT IGNORE INTO meeting_invites (meeting_id, user_id) VALUES (?, ?)');
  foreach (array_unique(array_map('intval', $user_ids)) as $uid) {
    if ($uid <= 0 || $uid == $organizer_id) continue;
    $stmt->execute([$meeting_id, $uid]);
  }
}

/**
 * Creates a meeting if the room is free in [start, end).
 * Returns [meeting_id|null, error|null].
 */
function createMeeting($organizer_id, $room_id, $title, $description, DateTimeImmutable $start, DateTimeImmutable $end, $invitees) {
  $pdo = getPDO();
  $s = $start->format('Y-m-d H:i:s');
  $e = $end->format('Y-m-d H:i:s');

  $pdo->beginTransaction();
  try {
    // Lock the room row so concurrent bookings of the same room are serialized.
    $stmt = $pdo->prepare('SELECT room_id FROM rooms WHERE room_id = ? FOR UPDATE');
    $stmt->execute([$room_id]);
    if (!$stmt->fetch()) {
      $pdo->rollBack();
      return [null, 'The selected room does not exist.'];
    }

    $conflict = _findRoomConflict($pdo, $room_id, $s, $e);
    if ($conflict) {
      $pdo->rollBack();
      return [null, sprintf('The room is already booked from %s to %s ("%s").',
        date('H:i', strtotime($conflict['start_time'])),
        date('H:i', strtotime($conflict['end_time'])),
        htmlspecialchars($conflict['title']))];
    }

    $stmt = $pdo->prepare('INSERT INTO meetings (room_id, organizer_id, title, description, start_time, end_time)
                           VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([$room_id, $organizer_id, $title, $description ?: null, $s, $e]);
    $meeting_id = $pdo->lastInsertId();

    _insertInvites($pdo, $meeting_id, $organizer_id, $invitees);

    $pdo->commit();
    return [$meeting_id, null];
  } catch (\Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $ex;
  }
}

function addMeetingInvites($meeting_id, $organizer_id, $user_ids) {
  $pdo = getPDO();
  _insertInvites($pdo, $meeting_id, $organizer_id, $user_ids);
}

function removeMeetingInvite($meeting_id, $user_id) {
  $pdo = getPDO();
  $stmt = $pdo->prepare('DELETE FROM meeting_invites WHERE meeting_id = ? AND user_id = ?');
  $stmt->execute([$meeting_id, $user_id]);
}

function respondToInvite($meeting_id, $user_id, $status) {
  if (!in_array($status, ['accepted', 'declined', 'pending'], true)) return false;
  $pdo = getPDO();
  $stmt = $pdo->prepare('UPDATE meeting_invites SET status = ? WHERE meeting_id = ? AND user_id = ?');
  $stmt->execute([$status, $meeting_id, $user_id]);
  return $stmt->rowCount() > 0;
}

function deleteMeeting($meeting_id) {
  $pdo = getPDO();
  $stmt = $pdo->prepare('DELETE FROM meetings WHERE meeting_id = ?');
  $stmt->execute([$meeting_id]);
  return $stmt->rowCount() > 0;
}

// Desk bookings - queries

function getDeskBookingsByDate($date) {
  $pdo = getPDO();
  $stmt = $pdo->prepare('SELECT b.*, d.name AS desk_name, u.username
                         FROM desk_bookings b
                         JOIN desks d ON d.desk_id = b.desk_id
                         JOIN users u ON u.id = b.user_id
                         WHERE b.date = ?
                         ORDER BY b.start_time');
  $stmt->execute([$date]);
  return $stmt->fetchAll();
}

function getUserUpcomingDeskBookings($user_id) {
  $pdo = getPDO();
  $stmt = $pdo->prepare('SELECT b.*, d.name AS desk_name, d.location AS desk_location
                         FROM desk_bookings b
                         JOIN desks d ON d.desk_id = b.desk_id
                         WHERE b.user_id = ?
                           AND TIMESTAMP(b.date, b.end_time) >= NOW()
                         ORDER BY b.date, b.start_time');
  $stmt->execute([$user_id]);
  return $stmt->fetchAll();
}

// Desk bookings - mutations

/**
 * Books a desk for a user on a given day and time interval.
 * Fails if the desk is taken or the user already has a desk at that time.
 * Returns [booking_id|null, error|null].
 */
function createDeskBooking($user_id, $desk_id, DateTimeImmutable $start, DateTimeImmutable $end) {
  $pdo = getPDO();
  $date = $start->format('Y-m-d');
  $s = $start->format('H:i:s');
  $e = $end->format('H:i:s');

  $pdo->beginTransaction();
  try {
    // Lock the desk and the user so concurrent requests cannot double book.
    $stmt = $pdo->prepare('SELECT desk_id FROM desks WHERE desk_id = ? FOR UPDATE');
    $stmt->execute([$desk_id]);
    if (!$stmt->fetch()) {
      $pdo->rollBack();
      return [null, 'The selected desk does not exist.'];
    }
    $stmt = $pdo->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
    $stmt->execute([$user_id]);

    $stmt = $pdo->prepare('SELECT start_time, end_time FROM desk_bookings
                           WHERE desk_id = ? AND date = ? AND start_time < ? AND end_time > ?
                           LIMIT 1');
    $stmt->execute([$desk_id, $date, $e, $s]);
    if ($c = $stmt->fetch()) {
      $pdo->rollBack();
      return [null, sprintf('This desk is already booked from %s to %s.',
        substr($c['start_time'], 0, 5), substr($c['end_time'], 0, 5))];
    }

    $stmt = $pdo->prepare('SELECT b.start_time, b.end_time, d.name AS desk_name
                           FROM desk_bookings b JOIN desks d ON d.desk_id = b.desk_id
                           WHERE b.user_id = ? AND b.date = ? AND b.start_time < ? AND b.end_time > ?
                           LIMIT 1');
    $stmt->execute([$user_id, $date, $e, $s]);
    if ($c = $stmt->fetch()) {
      $pdo->rollBack();
      return [null, sprintf('You already have %s booked from %s to %s.',
        htmlspecialchars($c['desk_name']), substr($c['start_time'], 0, 5), substr($c['end_time'], 0, 5))];
    }

    $stmt = $pdo->prepare('INSERT INTO desk_bookings (desk_id, user_id, date, start_time, end_time)
                           VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$desk_id, $user_id, $date, $s, $e]);
    $booking_id = $pdo->lastInsertId();

    $pdo->commit();
    return [$booking_id, null];
  } catch (\Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $ex;
  }
}

function deleteDeskBooking($booking_id, $user_id) {
  $pdo = getPDO();
  $stmt = $pdo->prepare('DELETE FROM desk_bookings WHERE booking_id = ? AND user_id = ?');
  $stmt->execute([$booking_id, $user_id]);
  return $stmt->rowCount() > 0;
}

?>

