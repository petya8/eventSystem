<?php
require_once 'includes/config.php';

/**
 * Renders a one-day horizontal timeline between the configured workday hours.
 *
 * @param string $date   'Y-m-d'
 * @param array  $blocks each: ['start' => 'Y-m-d H:i:s', 'end' => 'Y-m-d H:i:s', 'label' => string,
 *                              'title' => string, 'href' => ?string, 'class' => ?string]
 */
function timeline($date, $blocks) {
  global $config;

  $dayStart = strtotime($date.' '.$config['workday_start']);
  $dayEnd = strtotime($date.' '.$config['workday_end']);
  $span = max($dayEnd - $dayStart, 1);
?>
  <div class="timeline">
    <?php for ($t = $dayStart; $t <= $dayEnd; $t += 3600): ?>
      <span class="tick" style="left: <?php echo round(($t - $dayStart) / $span * 100, 3) ?>%"></span>
    <?php endfor ?>
    <?php foreach ($blocks as $b):
      $s = max(strtotime($b['start']), $dayStart);
      $e = min(strtotime($b['end']), $dayEnd);
      if ($e <= $s) continue;
      $left = round(($s - $dayStart) / $span * 100, 3);
      $width = round(($e - $s) / $span * 100, 3);
      $tag = empty($b['href']) ? 'span' : 'a';
    ?>
      <<?php echo $tag ?> class="block <?php echo $b['class'] ?? '' ?>"
        <?php if (!empty($b['href'])) echo 'href="'.htmlspecialchars($b['href']).'"' ?>
        title="<?php echo htmlspecialchars($b['title'] ?? $b['label']) ?>"
        style="left: <?php echo $left ?>%; width: <?php echo $width ?>%">
        <?php echo htmlspecialchars($b['label']) ?>
      </<?php echo $tag ?>>
    <?php endforeach ?>
  </div>
<?php
}

function timeline_scale($date) {
  global $config;

  $dayStart = strtotime($date.' '.$config['workday_start']);
  $dayEnd = strtotime($date.' '.$config['workday_end']);
  $span = max($dayEnd - $dayStart, 1);
?>
  <div class="timeline-scale">
    <?php for ($t = $dayStart; $t <= $dayEnd; $t += 3600): ?>
      <span style="left: <?php echo round(($t - $dayStart) / $span * 100, 3) ?>%"><?php echo date('H', $t) ?></span>
    <?php endfor ?>
  </div>
<?php
}
?>

