<?php
/**
 * process.php - THE BACKEND
 * Receives the form from index.php, validates it, runs the (confidently wrong) hacking
 * logic, and prints the result.
 *
 * Sections:
 *   1. Only accept POST
 *   2. Variables: read the form data
 *   3. Decide what to do (switch on the button + the server's mood)
 *   4. Validation
 *   5. The hacking logic: variables, data types, if/else, switch, for, foreach, while, do-while
 *   6. HTML output (one template, several "views")
 */
session_start();
require 'functions.php';

// ============================================================
// 1. Only accept form submissions. Typing process.php in the URL just sends you home.
// ============================================================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// ============================================================
// 2. VARIABLES: grab the form data.
//    Everything in $_POST arrives as a STRING (or an array for tools[]).
// ============================================================
$action    = post_str('action');                    // string: which button was pressed
$name      = post_str('hacker_name');               // string
$target    = post_str('target');                    // string
$skillRaw  = post_str('skill');                     // string (a number typed by the user is still text!)
$coffeeRaw = post_str('coffee');                    // string
$method    = post_str('method');                    // string
$mood      = post_str('mood');                      // string
$apology   = post_str('apology');                   // string
$tools     = (isset($_POST['tools']) && is_array($_POST['tools'])) ? array_values(array_filter($_POST['tools'], 'is_string')) : [];   // array (keeps only text values)
$promised  = isset($_POST['promise']);              // boolean: was the checkbox ticked?

// Session = the server's memory between page loads.
$_SESSION['attempts'] = $_SESSION['attempts'] ?? 0;
$_SESSION['locked']   = $_SESSION['locked'] ?? false;
$locked = (bool)$_SESSION['locked'];

// Variables the views will use. Setting defaults first avoids "undefined variable" warnings.
$view      = 'errors';     // which screen to show at the end
$errors    = [];           // array of error messages
$log       = [];           // array of fake hacking log lines
$trace     = [];           // array of [label, points] so we can SHOW how the score was built
$loopCount = ['for' => 0, 'foreach' => 0, 'while' => 0, 'do-while' => 0];

// ============================================================
// 3. DECIDE WHAT TO DO
// ============================================================
if ($action === 'apologize') {

    // ---------- The user is apologizing to a furious server ----------
    if (!$locked) {
        header('Location: index.php');
        exit;
    }
    $minLength   = 25;
    $hasSorry    = (stripos($apology, 'sorry') !== false);   // bool
    $longEnough  = (strlen($apology) >= $minLength);          // bool

    if ($hasSorry && $longEnough) {
        $_SESSION['attempts'] = 0;          // server forgives you
        $_SESSION['locked']   = false;
        $view = 'apology_ok';
    } else {
        $missingChars = max(0, $minLength - strlen($apology));
        $view = 'apology_fail';
    }

} elseif ($locked) {

    // ---------- Server is in meltdown, ignore everything except apologies ----------
    $view = 'locked';

} else {

    // ---------- A real click: the server's patience goes down by one ----------
    $_SESSION['attempts']++;
    $attempts = (int)$_SESSION['attempts'];
    $anger    = anger_info($attempts);

    // Remember the answers so index.php can refill the form
    $_SESSION['old'] = [
        'hacker_name' => $name, 'target' => $target, 'skill' => $skillRaw, 'coffee' => $coffeeRaw,
        'method' => $method, 'mood' => $mood, 'tools' => array_map('strval', $tools),
    ];
    if ($promised) {
        $_SESSION['old']['promise'] = 'yes';
    }

    if ($attempts >= 7) {

        // ---------- 7th click: meltdown ----------
        $_SESSION['locked'] = true;
        $view = 'meltdown';

    } else {

        // The decoy buttons: "HACK NOW" sends action=cancel, "Cancel" sends action=hack.
        switch ($action) {

            case 'cancel':
                $view = 'cancelled';
                break;

            case 'hack':
                // ============================================================
                // 4. VALIDATION: collect every problem into the $errors array
                // ============================================================
                $allowedMethods = hack_methods();
                $allowedMoods   = hack_moods();
                $allowedTools   = hack_tools();

                if ($name === '') {
                    $errors[] = 'You forgot your hacker alias. Even ninjas have names.';
                } elseif (strlen($name) > 20) {
                    $errors[] = 'Alias is ' . strlen($name) . ' characters long. The maximum is 20. Mysterious people are brief.';
                }

                if ($target === '') {
                    $errors[] = 'You have to hack something. "Nothing" is not a target.';
                }

                if ($skillRaw === '' || !is_numeric($skillRaw)) {
                    $errors[] = 'Skill level must be a number.';
                } elseif ($skillRaw < 0 || $skillRaw > 100) {
                    $errors[] = 'Skill level must be between 0 and 100.';
                }

                if ($coffeeRaw === '' || !is_numeric($coffeeRaw)) {
                    $errors[] = 'Coffee must be a number. Even zero counts.';
                } elseif ($coffeeRaw < 0 || $coffeeRaw > 20) {
                    $errors[] = 'Coffee must be between 0 and 20 cups. Above 20 you are legally a hummingbird.';
                }

                if (!array_key_exists($method, $allowedMethods)) {
                    $errors[] = 'Pick a hacking method from the list.';
                }

                if (!array_key_exists($mood, $allowedMoods)) {
                    $errors[] = 'Pick a mood. The server needs to know how you feel.';
                }

                if (!$promised) {
                    $errors[] = 'You did not pinky promise. The server does not trust you.';
                }

                if (count($errors) > 0) {
                    $view = 'errors';
                    break;
                }

                // ============================================================
                // 5. THE HACKING LOGIC
                //    Every step adds or removes points and writes a line to $trace,
                //    so the "Teacher mode" panel can explain the final score.
                // ============================================================

                // --- convert strings to real numbers (type casting) ---
                $skillInput = (int)$skillRaw;        // string -> integer
                $realSkill  = 100 - $skillInput;     // the form's scale is reversed on purpose
                $coffee     = (float)$coffeeRaw;     // string -> float

                $score   = 40;                       // integer: everyone starts at 40
                $trace[] = ['Starting score', 40];

                // --- skill: 30% of the real skill ---
                $pts      = (int)round($realSkill * 0.3);
                $score   += $pts;
                $trace[]  = ["Skill (you typed $skillInput, real skill is $realSkill, x 0.3)", $pts];

                // --- coffee: if / elseif / else ---
                if ($coffee <= 0) {
                    $pts = -10;
                    $note = 'No coffee: hacker is asleep';
                } elseif ($coffee <= 4) {
                    $pts = (int)round($coffee * 5);
                    $note = "$coffee cups, 5 points per cup";
                } else {
                    $pts = -(int)round(($coffee - 4) * 8);
                    $note = 'More than 4 cups: the jitters (-8 per extra cup)';
                }
                $score   += $pts;
                $trace[]  = ["Coffee: $note", $pts];

                // --- method: switch ---
                switch ($method) {
                    case 'sudo':
                        $pts = 15;  $note = 'Politeness works on computers';
                        break;
                    case 'reboot':
                        $pts = 20;  $note = 'The oldest trick in IT';
                        break;
                    case 'guess':
                        $pts = 10;  $note = 'Somebody out there uses it';
                        break;
                    case 'yell':
                        $pts = -5;  $note = 'The router is not impressed';
                        break;
                    case 'ram':
                        $pts = -20; $note = 'That website is a scam';
                        break;
                    default:
                        $pts = 0;   $note = 'Unknown method';
                }
                $score   += $pts;
                $trace[]  = ["Method: $note", $pts];

                // --- mood: another switch, one case uses the target's length ---
                switch ($mood) {
                    case 'chaotic':
                        $len = strlen($target);
                        if ($len % 2 === 0) {
                            $pts = 10;  $note = "Chaotic: target has $len letters (even)";
                        } else {
                            $pts = -10; $note = "Chaotic: target has $len letters (odd)";
                        }
                        break;
                    case 'sleepy':
                        $pts = -8;  $note = 'Sleepy: typed half the commands in a dream';
                        break;
                    case 'caffeinated':
                        $pts = 12;  $note = 'Caffeinated: fast but sloppy';
                        break;
                    case 'existential':
                        $pts = 0;   $note = 'Existential dread: why hack? why anything?';
                        break;
                    default:
                        $pts = 0;   $note = 'Unknown mood';
                }
                $score   += $pts;
                $trace[]  = [$note, $pts];

                // --- tools: foreach over the checkbox ARRAY ---
                $toolPoints = ['hoodie' => 8, 'sunglasses' => 6, 'matrix' => 10, 'energy' => 4, 'duck' => 3];
                foreach ($tools as $tool) {
                    $loopCount['foreach']++;
                    if (isset($toolPoints[$tool])) {
                        $score   += $toolPoints[$tool];
                        $trace[]  = ['Equipment: ' . $allowedTools[$tool], $toolPoints[$tool]];
                    }
                }

                // --- the server's mood hurts you: -5 per anger level ---
                $pts = -5 * $anger['level'];
                if ($pts !== 0) {
                    $score   += $pts;
                    $trace[]  = ['Server is ' . $anger['name'] . ' (-5 per anger level)', $pts];
                }

                // --- keep the score between 0 and 100 ---
                $rawScore = $score;
                $score    = max(0, min(100, $score));
                if ($score !== $rawScore) {
                    $trace[] = ["Clamped to stay between 0 and 100 (it was $rawScore)", $score - $rawScore];
                }

                // --- PLOT TWIST: some targets are cursed. crc32() turns the text into a number. ---
                $twist     = false;     // boolean
                $twistNote = null;      // NULL until something happens
                if (crc32($target) % 5 === 0) {
                    $twist     = true;
                    $twistNote = 'A cat walked across the keyboard. Your score is now flipped (100 minus score).';
                    $before    = $score;
                    $score     = 100 - $score;
                    $trace[]   = ["Plot twist: cat on keyboard ($before becomes $score)", $score - $before];
                }

                // --- verdict: confidently wrong messages ---
                if ($score >= 85) {
                    $rank    = 'ELITE HACKER';
                    $verdict = sprintf('You successfully hacked "%s". Unfortunately, it was your own computer.', $target);
                } elseif ($score >= 65) {
                    $rank    = 'PRO HACKER';
                    $verdict = sprintf('"%s" has been hacked! The only damage: it now plays elevator music.', $target);
                } elseif ($score >= 45) {
                    $rank    = 'MEDIOCRE HACKER';
                    $verdict = sprintf('You hacked "%s"... we think. Nobody can confirm. Nobody asked.', $target);
                } elseif ($score >= 25) {
                    $rank    = 'SCRIPT KIDDIE';
                    $verdict = sprintf('You accidentally hacked the thing next to "%s". It was a toaster.', $target);
                } else {
                    $rank    = 'DISASTER';
                    $verdict = sprintf('"%s" hacked YOU back. Your wallpaper is now a cat in a tiny hat.', $target);
                }

                // --- the loot (float) and the sentence (integer) ---
                $btc       = $score * 0.00000001;        // float
                $jailYears = intdiv(100 - $score, 10);   // integer division
                $caught    = ($jailYears > 5);           // boolean

                // ---------- Build the fake hacking log (all loops live here) ----------
                $log[] = "[*] Booting Hacker Typer 9000 for user: $name";

                // for loop: the server sighs once per anger level
                for ($i = 0; $i < $anger['level']; $i++) {
                    $log[] = '[!] ' . ($anger['level'] >= 3 ? 'The server screams.' : 'The server sighs.');
                    $loopCount['for']++;
                }

                $log[] = '[*] Locking onto target: ' . strtoupper($target) . ' at ' . fake_ip($target);

                // foreach loop: equip every tool that was ticked
                foreach ($tools as $tool) {
                    $loopCount['foreach']++;
                    if (isset($allowedTools[$tool])) {
                        $log[] = '[*] Equipping: ' . $allowedTools[$tool];
                    }
                }

                // do-while loop: always buffers at least once, then once per cup of coffee (max 3)
                $buffer = 0;
                do {
                    $buffer++;
                    $log[] = "[~] Buffering... ($buffer)";
                    $loopCount['do-while']++;
                } while ($buffer < min(3, (int)ceil($coffee)));

                // while loop: the worse your score, the more wrong passwords it tries
                $guesses       = ['123456', 'qwerty', 'letmein', 'hunter2', 'admin', 'iloveyou', 'trustno1'];
                $failedGuesses = intdiv(100 - $score, 15);
                $tries = 0;
                while ($tries < $failedGuesses) {
                    $log[] = '[-] Guess #' . ($tries + 1) . ": '" . $guesses[$tries] . "' ... DENIED";
                    $tries++;
                    $loopCount['while']++;
                }

                // for loop: a progress bar that goes 0, 25, 50, 75, 100
                for ($pct = 0; $pct <= 100; $pct += 25) {
                    $filled = intdiv($pct, 5);   // 20 characters wide
                    $log[]  = '[' . str_repeat('#', $filled) . str_repeat('.', 20 - $filled) . "] $pct%";
                    $loopCount['for']++;
                }

                if ($twist) {
                    $log[] = '[!] ' . $twistNote;
                }
                $log[] = ($score >= 25) ? '[+] ACCESS GRANTED (probably)' : '[x] ACCESS DENIED. The target laughed.';

                // ---------- Data for the Teacher Mode panel ----------
                $debug = [
                    '$name'       => $name,
                    '$target'     => $target,
                    '$skillInput' => $skillInput,
                    '$realSkill'  => $realSkill,
                    '$coffee'     => $coffee,
                    '$tools'      => $tools,
                    '$promised'   => $promised,
                    '$score'      => $score,
                    '$btc'        => $btc,
                    '$jailYears'  => $jailYears,
                    '$caught'     => $caught,
                    '$twist'      => $twist,
                    '$twistNote'  => $twistNote,
                ];

                $view = 'result';
                break;

            default:
                $errors[] = 'Unknown button. How did you even click that?';
                $view = 'errors';
        }
    }
}

// ============================================================
// 6. OUTPUT: pick the mood, then print the right "view"
// ============================================================
$attempts  = (int)$_SESSION['attempts'];
$anger     = anger_info($attempts);
$level     = $anger['level'];
$pageTitle = 'Mission report';

include 'header.php';
?>

<?php if ($view === 'result'): ?>

  <section>
    <h2>Mission report for <?= h($name) ?></h2>

    <div id="log" class="log">
      <?php foreach ($log as $line): ?>
        <div><?= h($line) ?></div>
      <?php endforeach; ?>
    </div>

    <div id="after">
      <div class="verdict">
        <h2><?= h($rank) ?> | score <?= (int)$score ?>/100</h2>
        <p><?= h(shout($verdict, $level)) ?></p>
        <ul class="loot">
          <li>Bitcoin stolen: <?= number_format($btc, 8) ?> BTC (about one pebble)</li>
          <li>Jail time: <?= $jailYears ?> year<?= $jailYears === 1 ? '' : 's' ?><?= $caught ? ' (you got caught)' : ' (you got away with it)' ?></li>
        </ul>
      </div>

      <details class="nerd">
        <summary>Teacher mode: show me how PHP did that</summary>

        <h3>How the score was built</h3>
        <table>
          <thead><tr><th>Step</th><th>Points</th></tr></thead>
          <tbody>
            <?php foreach ($trace as $row): ?>
              <tr><td><?= h($row[0]) ?></td><td><?= ($row[1] > 0 ? '+' : '') . (int)$row[1] ?></td></tr>
            <?php endforeach; ?>
            <tr class="total"><td>Final score</td><td><?= (int)$score ?></td></tr>
          </tbody>
        </table>

        <h3>Variables and their data types</h3>
        <table>
          <thead><tr><th>Variable</th><th>Type (gettype)</th><th>Value</th></tr></thead>
          <tbody>
            <?php foreach ($debug as $varName => $value): ?>
              <tr>
                <td><?= h($varName) ?></td>
                <td><?= h(gettype($value)) ?></td>
                <td>
                  <?php
                  if (is_array($value)) {
                      echo h(count($value) > 0 ? implode(', ', $value) : '(empty array)');
                  } elseif (is_bool($value)) {
                      echo $value ? 'true' : 'false';
                  } elseif (is_null($value)) {
                      echo 'NULL';
                  } elseif (is_float($value)) {
                      echo h(var_export($value, true));   // shows 2.0 instead of 2, so the float is visible
                  } else {
                      echo h($value);
                  }
                  ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <p class="small">"double" is PHP's old word for float.</p>

        <h3>How many times each loop ran</h3>
        <table>
          <thead><tr><th>Loop</th><th>Iterations</th></tr></thead>
          <tbody>
            <?php foreach ($loopCount as $loopName => $times): ?>
              <tr><td><?= h($loopName) ?></td><td><?= (int)$times ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </details>

      <div class="buttons">
        <a class="btn-go" href="index.php">Hack something else</a>
      </div>
    </div>
  </section>

  <script>
  // Cosmetic only: types the log out line by line. All the real work was done by PHP.
  (function () {
    var lines = document.querySelectorAll('#log > div');
    var after = document.getElementById('after');
    if (!lines.length || window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
    var i;
    for (i = 0; i < lines.length; i++) { lines[i].hidden = true; }
    after.hidden = true;
    var n = 0;
    function showAll() {
      clearInterval(timer);
      for (var k = 0; k < lines.length; k++) { lines[k].hidden = false; }
      after.hidden = false;
    }
    var timer = setInterval(function () {
      if (n < lines.length) { lines[n].hidden = false; n++; }
      else { showAll(); }
    }, 110);
    document.addEventListener('click', showAll);
  })();
  </script>

<?php elseif ($view === 'errors'): ?>

  <section>
    <h2><?= h(shout('Access denied', $level)) ?></h2>
    <p>The server found <?= count($errors) ?> problem<?= count($errors) === 1 ? '' : 's' ?>:</p>
    <ul class="errors">
      <?php foreach ($errors as $error): ?>
        <li><?= h(shout($error, $level)) ?></li>
      <?php endforeach; ?>
    </ul>
    <div class="buttons"><a class="btn-go" href="index.php">Go back and try again</a></div>
  </section>

<?php elseif ($view === 'cancelled'): ?>

  <section>
    <h2><?= h(shout('Operation cancelled', $level)) ?></h2>
    <p><?= h(shout('You pressed the button labelled HACK NOW. As everyone knows, that means cancel.', $level)) ?></p>
    <p>Refund: 0 bitcoin.</p>
    <div class="buttons"><a class="btn-go" href="index.php">Try the other button</a></div>
  </section>

<?php elseif ($view === 'meltdown'): ?>

  <section>
    <h2>SERVER MELTDOWN</h2>
    <p>That was click number <?= $attempts ?>. The server has had enough and has locked you out.</p>
    <p>Go back and write an apology.</p>
    <div class="buttons"><a class="btn-go" href="index.php">Apologize</a></div>
  </section>

<?php elseif ($view === 'locked'): ?>

  <section>
    <h2>The server is not listening.</h2>
    <p>It will only accept an apology.</p>
    <div class="buttons"><a class="btn-go" href="index.php">Apologize</a></div>
  </section>

<?php elseif ($view === 'apology_ok'): ?>

  <section>
    <h2>Apology accepted</h2>
    <p>The server has calmed down. Its patience is back to zero clicks. Do not abuse it again.</p>
    <div class="buttons"><a class="btn-go" href="index.php">Back to hacking</a></div>
  </section>

<?php elseif ($view === 'apology_fail'): ?>

  <section>
    <h2>Not sorry enough</h2>
    <ul class="errors">
      <?php if (!$hasSorry): ?>
        <li>Your apology does not contain the word "sorry".</li>
      <?php endif; ?>
      <?php if (!$longEnough): ?>
        <li>It is too short. Add <?= (int)$missingChars ?> more character<?= $missingChars === 1 ? '' : 's' ?>.</li>
      <?php endif; ?>
    </ul>
    <div class="buttons"><a class="btn-go" href="index.php">Try again</a></div>
  </section>

<?php endif; ?>

<?php include 'footer.php'; ?>
