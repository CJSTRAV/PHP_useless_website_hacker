<?php
/**
 * index.php - THE FRONTEND
 * Shows the HTML form that collects the user's input.
 * A little PHP is mixed in to: build the menus, remember old answers, and show the server's mood.
 */
session_start();
require 'functions.php';

// Presenter backdoor: index.php?reset=1 wipes the session (this uses $_GET)
if (isset($_GET['reset'])) {
    $_SESSION = [];
    header('Location: index.php');
    exit;
}

$attempts = (int)($_SESSION['attempts'] ?? 0);      // how many times the user clicked
$locked   = (bool)($_SESSION['locked'] ?? false);   // is the server refusing to talk?
$old      = $_SESSION['old'] ?? [];                 // answers from the last try (so the form refills)
$anger    = anger_info($attempts);
$pageTitle = 'Mission briefing';

include 'header.php';
?>

<?php if ($locked): ?>

  <!-- ===== LOCKED STATE: the server is in meltdown, only an apology works ===== -->
  <section>
    <h2>The server is not talking to you.</h2>
    <p>You clicked too many times. Write an apology to continue. It must contain the word "sorry" and be at least 25 characters long.</p>

    <form method="post" action="process.php">
      <input type="hidden" name="action" value="apologize">
      <label for="apology">Your apology</label>
      <textarea id="apology" name="apology" rows="4" placeholder="Dear server..."></textarea>
      <div class="buttons">
        <button type="submit" class="btn-go">Send apology</button>
      </div>
    </form>
  </section>

<?php else: ?>

  <!-- ===== NORMAL STATE: the mission form ===== -->
  <!-- novalidate = the browser will NOT check anything, so PHP does all the yelling -->
  <form method="post" action="process.php" novalidate>

    <fieldset>
      <legend>Who are you?</legend>

      <label for="hacker_name">Your hacker alias <small>(not your real name)</small></label>
      <!-- text input. maxlength is 40 here, but PHP only accepts 20: never trust the browser -->
      <input type="text" id="hacker_name" name="hacker_name" maxlength="40"
             placeholder="e.g. Zero_Cool" value="<?= h($old['hacker_name'] ?? '') ?>">

      <label for="target">What do you want to hack?</label>
      <input type="text" id="target" name="target"
             placeholder="e.g. my school's wifi, the moon, Mom's laptop" value="<?= h($old['target'] ?? '') ?>">
    </fieldset>

    <fieldset>
      <legend>Your hacking stats</legend>

      <label for="skill">Skill level <small>(0 = genius, 100 = beginner. Yes, really.)</small></label>
      <!-- number input: PHP receives it as a STRING and must convert it -->
      <input type="number" id="skill" name="skill" min="0" max="100"
             value="<?= h($old['skill'] ?? '') ?>">

      <label for="coffee">Cups of coffee today</label>
      <input type="number" id="coffee" name="coffee" min="0" step="0.5"
             value="<?= h($old['coffee'] ?? '') ?>">

      <label for="method">Hacking method</label>
      <!-- the <option> list is built by a PHP foreach loop from hack_methods() -->
      <select id="method" name="method">
        <option value="">-- pick your weapon --</option>
        <?php foreach (hack_methods() as $key => $label): ?>
          <option value="<?= h($key) ?>" <?= (($old['method'] ?? '') === $key) ? 'selected' : '' ?>><?= h($label) ?></option>
        <?php endforeach; ?>
      </select>
    </fieldset>

    <fieldset>
      <legend>Your vibe</legend>

      <p class="group-label">Current mood <small>(pick one)</small></p>
      <!-- radio buttons: only one value is sent -->
      <?php foreach (hack_moods() as $key => $label): ?>
        <label class="opt">
          <input type="radio" name="mood" value="<?= h($key) ?>" <?= (($old['mood'] ?? '') === $key) ? 'checked' : '' ?>>
          <?= h($label) ?>
        </label>
      <?php endforeach; ?>

      <p class="group-label">Equipment <small>(pick any)</small></p>
      <!-- checkboxes named tools[] arrive in PHP as an ARRAY -->
      <?php foreach (hack_tools() as $key => $label): ?>
        <label class="opt">
          <input type="checkbox" name="tools[]" value="<?= h($key) ?>"
                 <?= in_array($key, $old['tools'] ?? [], true) ? 'checked' : '' ?>>
          <?= h($label) ?>
        </label>
      <?php endforeach; ?>
    </fieldset>

    <!-- hard-to-read legal text on purpose -->
    <label class="opt legal">
      <input type="checkbox" name="promise" value="yes" <?= isset($old['promise']) ? 'checked' : '' ?>>
      I pinky promise that everything above is true, legal, and not my homework.
    </label>

    <!--
      INTENTIONALLY BAD UX:
      The button that says CANCEL actually starts the hack (value="hack").
      The giant button that says HACK NOW actually cancels (value="cancel").
      CSS flips their visual order, so pressing Enter triggers the small grey one.
    -->
    <div class="buttons">
      <button type="submit" name="action" value="hack" class="btn-cancel">Cancel</button>
      <button type="submit" name="action" value="cancel" class="btn-go">HACK NOW!!!</button>
    </div>

  </form>

<?php endif; ?>

<?php include 'footer.php'; ?>
