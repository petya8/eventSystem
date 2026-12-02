<?php
require_once 'includes/session.php';
require_once 'includes/db_workspace.php';

ensureLoggedIn();

$rooms = getRooms();

$room_id = (int)($_POST['room_id'] ?? $_GET['room_id'] ?? 0);
$date = $_POST['date'] ?? $_GET['date'] ?? date('Y-m-d');
$start_time = $_POST['start_time'] ?? '';
$end_time = $_POST['end_time'] ?? '';
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$invitees = array_map('intval', $_POST['invitees'] ?? []);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  [$start, $end, $error_messages] = validateInterval($date, $start_time, $end_time);

  if (!getRoomById($room_id)) {
    $error_messages[] = 'Please choose a room.';
  }
  if ($title === '') {
    $error_messages[] = 'Meeting title is required.';
  } elseif (strlen($title) > 100) {
    $error_messages[] = 'Meeting title is too long, should be less than 100 characters.';
  }
  if (strlen($description) > 500) {
    $error_messages[] = 'Description is too long, should be less than 500 characters.';
  }

  if (empty($error_messages)) {
    [$meeting_id, $error] = createMeeting($user['id'], $room_id, $title, $description, $start, $end, $invitees);
    if ($meeting_id) {
      header("Location: meeting_view.php?meeting_id=$meeting_id");
      exit;
    }
    $error_messages[] = $error;
  }
}

// Keep already chosen invitees when the form is re-displayed.
$invitees_initial = [];
foreach (array_unique($invitees) as $uid) {
  $u = getUserById(null, $uid);
  if ($u) $invitees_initial[] = ['value' => $u['id'], 'text' => htmlspecialchars($u['username'])];
}
?>

<?php
$page_title = "Schedule Meeting";
$page_styles = ['styles/workspace.css'];
include 'templates/select_dynamic.php';
$page_scripts[] = 'javascript/workspace_booking.js';
include 'templates/main_header.php';
?>

<section class="content">
  <header class="space-betwen">
    <h1>Schedule Meeting</h1>
    <a href="workspace.php?date=<?php echo htmlspecialchars($date) ?>">Back to workspace</a>
  </header>

  <?php if (!$rooms): ?>
    <p>There are no meeting rooms yet. <a href="workspace.php">Add one in the workspace page.</a></p>
  <?php else: ?>
  <div class="booking-layout">
    <form method="POST" class="booking-form">
      <label>Title: <b class="red">*</b>
        <input type="text" name="title" maxlength="100" required value="<?php echo htmlspecialchars($title) ?>" placeholder="Weekly sync">
      </label>

      <label>Room: <b class="red">*</b>
        <select name="room_id" id="room_id" required>
          <option value="">-- choose a room --</option>
          <?php foreach ($rooms as $r): ?>
            <option value="<?php echo $r['room_id'] ?>" <?php if ($r['room_id'] == $room_id) echo 'selected' ?>>
              <?php echo htmlspecialchars($r['name']) ?> (<?php echo (int)$r['capacity'] ?> seats)
            </option>
          <?php endforeach ?>
        </select>
      </label>

      <label>Date: <b class="red">*</b>
        <input type="date" name="date" id="date" required min="<?php echo date('Y-m-d') ?>" value="<?php echo htmlspecialchars($date) ?>">
      </label>

      <div class="time-row">
        <label>From: <b class="red">*</b>
          <input type="time" name="start_time" id="start_time" required step="900"
                 min="<?php echo $config['workday_start'] ?>" max="<?php echo $config['workday_end'] ?>"
                 value="<?php echo htmlspecialchars($start_time) ?>">
        </label>
        <label>To: <b class="red">*</b>
          <input type="time" name="end_time" id="end_time" required step="900"
                 min="<?php echo $config['workday_start'] ?>" max="<?php echo $config['workday_end'] ?>"
                 value="<?php echo htmlspecialchars($end_time) ?>">
        </label>
      </div>

      <label>Description:
        <textarea name="description" maxlength="500" placeholder="Agenda"><?php echo htmlspecialchars($description) ?></textarea>
      </label>

      <label>Invite people:
        <?php select_dynamic('invitees', 'api/users_select.php', $invitees_initial) ?>
      </label>

      <button class="btn" type="submit">Schedule</button>

      <?php include 'templates/form_error.php'; ?>
    </form>

    <aside class="busy-list" data-busy-list data-type="room"
           data-resource="#room_id" data-date="#date" data-start="#start_time" data-end="#end_time"></aside>
  </div>
  <?php endif ?>
</section>

<?php
include 'templates/main_footer.php'
?>

