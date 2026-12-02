<?php
require_once 'includes/session.php';
require_once 'includes/db_workspace.php';

ensureLoggedIn();

$meeting_id = (int)($_GET['meeting_id'] ?? 0);
$meeting = getMeetingById($meeting_id);
if (!$meeting) {
  header("Location: workspace.php");
  exit;
}

$is_organizer = $meeting['organizer_id'] == $user['id'];
$invites = getMeetingInvites($meeting_id);

$my_invite = null;
foreach ($invites as $i) {
  if ($i['user_id'] == $user['id']) $my_invite = $i;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['respond_invite']) && $my_invite) {
    respondToInvite($meeting_id, $user['id'], $_POST['status'] ?? '');
  }

  if ($is_organizer) {
    if (isset($_POST['cancel_meeting'])) {
      deleteMeeting($meeting_id);
      header('Location: workspace.php?date='.date('Y-m-d', strtotime($meeting['start_time'])));
      exit;
    }
    if (isset($_POST['add_invites'])) {
      addMeetingInvites($meeting_id, $user['id'], $_POST['invitees'] ?? []);
    }
    if (isset($_POST['remove_invite'])) {
      removeMeetingInvite($meeting_id, (int)$_POST['user_id']);
    }
  }

  header('Location: '.$_SERVER['REQUEST_URI']);
  exit;
}

$counts = ['accepted' => 0, 'pending' => 0, 'declined' => 0];
foreach ($invites as $i) $counts[$i['status']]++;

$status_labels = ['pending' => 'Awaiting reply', 'accepted' => 'Going', 'declined' => 'Declined'];
$day = date('Y-m-d', strtotime($meeting['start_time']));
$is_past = strtotime($meeting['end_time']) < time();
?>

<?php
$page_title = "Meeting";
$page_styles = ['styles/workspace.css'];
include 'templates/select_dynamic.php';
include 'templates/main_header.php';
?>

<section class="content workspace">
  <header class="space-betwen">
    <div>
      <h1><?php echo htmlspecialchars($meeting['title']) ?></h1>
      <p>
        <strong><?php echo date('l, d F Y', strtotime($meeting['start_time'])) ?></strong>,
        <?php echo date('H:i', strtotime($meeting['start_time'])) ?>–<?php echo date('H:i', strtotime($meeting['end_time'])) ?>
        · Room <strong><?php echo htmlspecialchars($meeting['room_name']) ?></strong>
        (<?php echo (int)$meeting['room_capacity'] ?> seats)
      </p>
      <p>Organized by <a href="user.php?id=<?php echo $meeting['organizer_id'] ?>"><?php echo htmlspecialchars($meeting['organizer_username']) ?></a></p>
      <?php if ($is_past): ?><p class="badge">This meeting has ended.</p><?php endif ?>
    </div>
    <div class="actions">
      <a class="btn alt" href="workspace.php?date=<?php echo $day ?>">Back to workspace</a>
      <?php if ($is_organizer): ?>
        <form method="POST" onsubmit="return confirm('Cancel this meeting? Invitees will no longer see it.')">
          <button class="btn delete" type="submit" name="cancel_meeting" value="1">Cancel Meeting</button>
        </form>
      <?php endif ?>
    </div>
  </header>

  <?php if ($meeting['description']): ?>
    <p class="description"><?php echo nl2br(htmlspecialchars($meeting['description'])) ?></p>
  <?php endif ?>

  <?php if ($my_invite && !$is_past): ?>
    <form method="POST" class="rsvp">
      <input type="hidden" name="respond_invite" value="1">
      <span>You are invited. Your answer: <strong><?php echo $status_labels[$my_invite['status']] ?></strong></span>
      <button class="btn create small" name="status" value="accepted" <?php if ($my_invite['status'] === 'accepted') echo 'disabled' ?>>Accept</button>
      <button class="btn delete small" name="status" value="declined" <?php if ($my_invite['status'] === 'declined') echo 'disabled' ?>>Decline</button>
    </form>
  <?php endif ?>

  <h2>Invited people
    <small>(<?php echo $counts['accepted'] ?> going, <?php echo $counts['pending'] ?> awaiting, <?php echo $counts['declined'] ?> declined)</small>
  </h2>

  <?php if (count($invites) + 1 > $meeting['room_capacity']): ?>
    <p class="error">Warning: more people are invited than the room has seats.</p>
  <?php endif ?>

  <?php if ($invites): ?>
    <ul class="booking-list">
    <?php foreach ($invites as $i): ?>
      <li class="status-<?php echo $i['status'] ?>">
        <a href="user.php?id=<?php echo $i['user_id'] ?>"><?php echo htmlspecialchars($i['username']) ?></a>
        <div class="row-actions">
          <span class="badge"><?php echo $status_labels[$i['status']] ?></span>
          <?php if ($is_organizer): ?>
            <form method="POST">
              <input type="hidden" name="user_id" value="<?php echo $i['user_id'] ?>">
              <button class="btn alt small" name="remove_invite" value="1" title="Remove invitation">✖</button>
            </form>
          <?php endif ?>
        </div>
      </li>
    <?php endforeach ?>
    </ul>
  <?php else: ?>
    <p>No one is invited yet.</p>
  <?php endif ?>

  <?php if ($is_organizer && !$is_past): ?>
    <form method="POST" class="booking-form">
      <label>Invite more people:
        <?php select_dynamic('invitees', 'api/users_select.php', []) ?>
      </label>
      <button class="btn" type="submit" name="add_invites" value="1">Send invitations</button>
    </form>
  <?php endif ?>
</section>

<?php
include 'templates/main_footer.php'
?>

