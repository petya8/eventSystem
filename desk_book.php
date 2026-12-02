<?php
require_once 'includes/session.php';
require_once 'includes/db_workspace.php';

ensureLoggedIn();

$desks = getDesks();

$desk_id = (int)($_POST['desk_id'] ?? $_GET['desk_id'] ?? 0);
$date = $_POST['date'] ?? $_GET['date'] ?? date('Y-m-d');
$start_time = $_POST['start_time'] ?? $config['workday_start'];
$end_time = $_POST['end_time'] ?? $config['workday_end'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  [$start, $end, $error_messages] = validateInterval($date, $start_time, $end_time);

  if (!getDeskById($desk_id)) {
    $error_messages[] = 'Please choose a desk.';
  }

  if (empty($error_messages)) {
    [$booking_id, $error] = createDeskBooking($user['id'], $desk_id, $start, $end);
    if ($booking_id) {
      header('Location: workspace.php?date='.$start->format('Y-m-d'));
      exit;
    }
    $error_messages[] = $error;
  }
}
?>

<?php
$page_title = "Book a Desk";
$page_styles = ['styles/workspace.css'];
$page_scripts = ['javascript/workspace_booking.js'];
include 'templates/main_header.php';
?>

<section class="content">
  <header class="space-betwen">
    <h1>Book a Desk</h1>
    <a href="workspace.php?date=<?php echo htmlspecialchars($date) ?>">Back to workspace</a>
  </header>

  <?php if (!$desks): ?>
    <p>There are no desks yet. <a href="workspace.php">Add one in the workspace page.</a></p>
  <?php else: ?>
  <div class="booking-layout">
    <form method="POST" class="booking-form">
      <label>Desk: <b class="red">*</b>
        <select name="desk_id" id="desk_id" required>
          <option value="">-- choose a desk --</option>
          <?php foreach ($desks as $d): ?>
            <option value="<?php echo $d['desk_id'] ?>" <?php if ($d['desk_id'] == $desk_id) echo 'selected' ?>>
              <?php echo htmlspecialchars($d['name']) ?><?php if ($d['location']) echo ' — '.htmlspecialchars($d['location']) ?>
            </option>
          <?php endforeach ?>
        </select>
      </label>

      <label>Day: <b class="red">*</b>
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

      <button class="btn" type="submit">Book desk</button>

      <?php include 'templates/form_error.php'; ?>
    </form>

    <aside class="busy-list" data-busy-list data-type="desk"
           data-resource="#desk_id" data-date="#date" data-start="#start_time" data-end="#end_time"></aside>
  </div>
  <?php endif ?>
</section>

<?php
include 'templates/main_footer.php'
?>

