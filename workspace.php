<?php
require_once 'includes/session.php';
require_once 'includes/db_workspace.php';

ensureLoggedIn();

$date = parseDate($_GET['date'] ?? '') ? $_GET['date'] : date('Y-m-d');
$prev_date = date('Y-m-d', strtotime($date.' -1 day'));
$next_date = date('Y-m-d', strtotime($date.' +1 day'));

$error_messages = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['respond_invite'])) {
    respondToInvite((int)$_POST['meeting_id'], $user['id'], $_POST['status'] ?? '');
  }

  if (isset($_POST['cancel_desk'])) {
    deleteDeskBooking((int)$_POST['booking_id'], $user['id']);
  }

  if (isset($_POST['add_room'])) {
    $name = trim($_POST['room_name'] ?? '');
    $capacity = (int)($_POST['room_capacity'] ?? 0);
    $description = trim($_POST['room_description'] ?? '');
    if ($name === '' || strlen($name) > 50) $error_messages[] = 'Room name is required (max 50 characters).';
    if ($capacity < 1) $error_messages[] = 'Room capacity must be at least 1.';
    if (strlen($description) > 250) $error_messages[] = 'Room description must be at most 250 characters.';
    if (empty($error_messages) && createRoom($name, $capacity, $description) === false) {
      $error_messages[] = 'A room with this name already exists.';
    }
  }

  if (isset($_POST['add_desk'])) {
    $name = trim($_POST['desk_name'] ?? '');
    $location = trim($_POST['desk_location'] ?? '');
    if ($name === '' || strlen($name) > 50) $error_messages[] = 'Desk name is required (max 50 characters).';
    if (strlen($location) > 100) $error_messages[] = 'Desk location must be at most 100 characters.';
    if (empty($error_messages) && createDesk($name, $location) === false) {
      $error_messages[] = 'A desk with this name already exists.';
    }
  }

  if (empty($error_messages)) {
    header('Location: '.$_SERVER['REQUEST_URI']);
    exit;
  }
}

$rooms = getRooms();
$desks = getDesks();

$meetings_by_room = [];
foreach (getMeetingsByDate($date) as $m) {
  $meetings_by_room[$m['room_id']][] = $m;
}

$bookings_by_desk = [];
foreach (getDeskBookingsByDate($date) as $b) {
  $bookings_by_desk[$b['desk_id']][] = $b;
}

$my_meetings = getUserUpcomingMeetings($user['id']);
$my_desks = getUserUpcomingDeskBookings($user['id']);

$status_labels = [
  'organizer' => 'Organizer',
  'pending' => 'Invited',
  'accepted' => 'Going',
  'declined' => 'Declined',
];
?>

<?php
$page_title = "Workspace";
$page_styles = ['styles/workspace.css'];
include 'templates/timeline.php';
include 'templates/main_header.php';
?>

<section class="content workspace">
  <header class="space-betwen">
    <h1>Workspace</h1>
    <div class="actions">
      <a class="btn" href="meeting_create.php?date=<?php echo $date ?>">Schedule Meeting</a>
      <a class="btn" href="desk_book.php?date=<?php echo $date ?>">Book a Desk</a>
    </div>
  </header>

  <?php include 'templates/form_error.php'; ?>

  <form class="date-nav" method="GET">
    <a class="btn alt" href="?date=<?php echo $prev_date ?>">&lt;</a>
    <input type="date" name="date" value="<?php echo $date ?>" onchange="this.form.submit()">
    <a class="btn alt" href="?date=<?php echo $next_date ?>">&gt;</a>
    <a class="btn alt" href="?date=<?php echo date('Y-m-d') ?>">Today</a>
    <strong><?php echo date('l, d F Y', strtotime($date)) ?></strong>
  </form>

  <h2>Meeting rooms</h2>
  <?php if ($rooms): ?>
    <div class="schedule">
      <div class="schedule-row header">
        <div class="resource"></div>
        <?php timeline_scale($date) ?>
        <div class="book"></div>
      </div>
      <?php foreach ($rooms as $room):
        $blocks = [];
        foreach ($meetings_by_room[$room['room_id']] ?? [] as $m) {
          $blocks[] = [
            'start' => $m['start_time'],
            'end' => $m['end_time'],
            'label' => $m['title'],
            'title' => date('H:i', strtotime($m['start_time'])).'–'.date('H:i', strtotime($m['end_time']))
                      .' '.$m['title'].' ('.$m['organizer_username'].')',
            'href' => 'meeting_view.php?meeting_id='.$m['meeting_id'],
            'class' => $m['organizer_id'] == $user['id'] ? 'mine' : '',
          ];
        }
      ?>
        <div class="schedule-row">
          <div class="resource">
            <strong><?php echo htmlspecialchars($room['name']) ?></strong>
            <small><?php echo (int)$room['capacity'] ?> seats<?php if ($room['description']) echo ' · '.htmlspecialchars($room['description']) ?></small>
          </div>
          <?php timeline($date, $blocks) ?>
          <div class="book">
            <a href="meeting_create.php?room_id=<?php echo $room['room_id'] ?>&date=<?php echo $date ?>">Book</a>
          </div>
        </div>
      <?php endforeach ?>
    </div>
  <?php else: ?>
    <p>No meeting rooms yet. Add one below.</p>
  <?php endif ?>

  <h2>Desks</h2>
  <?php if ($desks): ?>
    <div class="schedule">
      <div class="schedule-row header">
        <div class="resource"></div>
        <?php timeline_scale($date) ?>
        <div class="book"></div>
      </div>
      <?php foreach ($desks as $desk):
        $blocks = [];
        foreach ($bookings_by_desk[$desk['desk_id']] ?? [] as $b) {
          $blocks[] = [
            'start' => $b['date'].' '.$b['start_time'],
            'end' => $b['date'].' '.$b['end_time'],
            'label' => $b['username'],
            'title' => substr($b['start_time'], 0, 5).'–'.substr($b['end_time'], 0, 5).' '.$b['username'],
            'href' => 'user.php?id='.$b['user_id'],
            'class' => $b['user_id'] == $user['id'] ? 'mine' : '',
          ];
        }
      ?>
        <div class="schedule-row">
          <div class="resource">
            <strong><?php echo htmlspecialchars($desk['name']) ?></strong>
            <?php if ($desk['location']): ?><small><?php echo htmlspecialchars($desk['location']) ?></small><?php endif ?>
          </div>
          <?php timeline($date, $blocks) ?>
          <div class="book">
            <a href="desk_book.php?desk_id=<?php echo $desk['desk_id'] ?>&date=<?php echo $date ?>">Book</a>
          </div>
        </div>
      <?php endforeach ?>
    </div>
  <?php else: ?>
    <p>No desks yet. Add one below.</p>
  <?php endif ?>
</section>

<section class="content workspace">
  <h2>My upcoming meetings</h2>
  <?php if ($my_meetings): ?>
    <ul class="booking-list">
    <?php foreach ($my_meetings as $m): ?>
      <li class="status-<?php echo $m['my_status'] ?>">
        <div>
          <a href="meeting_view.php?meeting_id=<?php echo $m['meeting_id'] ?>"><strong><?php echo htmlspecialchars($m['title']) ?></strong></a>
          <div>
            <?php echo date('D d M Y, H:i', strtotime($m['start_time'])) ?>–<?php echo date('H:i', strtotime($m['end_time'])) ?>
            · <?php echo htmlspecialchars($m['room_name']) ?>
            · by <?php echo htmlspecialchars($m['organizer_username']) ?>
          </div>
        </div>
        <div class="row-actions">
          <span class="badge"><?php echo $status_labels[$m['my_status']] ?? $m['my_status'] ?></span>
          <?php if ($m['my_status'] !== 'organizer'): ?>
            <form method="POST">
              <input type="hidden" name="meeting_id" value="<?php echo $m['meeting_id'] ?>">
              <input type="hidden" name="respond_invite" value="1">
              <?php if ($m['my_status'] !== 'accepted'): ?>
                <button class="btn create small" name="status" value="accepted">Accept</button>
              <?php endif ?>
              <?php if ($m['my_status'] !== 'declined'): ?>
                <button class="btn delete small" name="status" value="declined">Decline</button>
              <?php endif ?>
            </form>
          <?php endif ?>
        </div>
      </li>
    <?php endforeach ?>
    </ul>
  <?php else: ?>
    <p>You have no upcoming meetings.</p>
  <?php endif ?>

  <h2>My desk bookings</h2>
  <?php if ($my_desks): ?>
    <ul class="booking-list">
    <?php foreach ($my_desks as $b): ?>
      <li>
        <div>
          <strong><?php echo htmlspecialchars($b['desk_name']) ?></strong>
          <?php if ($b['desk_location']): ?><small>(<?php echo htmlspecialchars($b['desk_location']) ?>)</small><?php endif ?>
          <div><?php echo date('D d M Y', strtotime($b['date'])) ?>, <?php echo substr($b['start_time'], 0, 5) ?>–<?php echo substr($b['end_time'], 0, 5) ?></div>
        </div>
        <form method="POST" onsubmit="return confirm('Cancel this desk booking?')">
          <input type="hidden" name="booking_id" value="<?php echo $b['booking_id'] ?>">
          <button class="btn delete small" name="cancel_desk" value="1">Cancel</button>
        </form>
      </li>
    <?php endforeach ?>
    </ul>
  <?php else: ?>
    <p>You have no upcoming desk bookings.</p>
  <?php endif ?>
</section>

<section class="content workspace">
  <h2>Manage workspace</h2>
  <div class="manage-forms">
    <details>
      <summary>Add meeting room</summary>
      <form method="POST">
        <label>Name: <b class="red">*</b>
          <input type="text" name="room_name" maxlength="50" required>
        </label>
        <label>Capacity: <b class="red">*</b>
          <input type="number" name="room_capacity" min="1" value="4" required>
        </label>
        <label>Description:
          <input type="text" name="room_description" maxlength="250">
        </label>
        <button class="btn" type="submit" name="add_room" value="1">Add room</button>
      </form>
    </details>
    <details>
      <summary>Add desk</summary>
      <form method="POST">
        <label>Name: <b class="red">*</b>
          <input type="text" name="desk_name" maxlength="50" required>
        </label>
        <label>Location:
          <input type="text" name="desk_location" maxlength="100">
        </label>
        <button class="btn" type="submit" name="add_desk" value="1">Add desk</button>
      </form>
    </details>
  </div>
</section>

<?php
include 'templates/main_footer.php'
?>

