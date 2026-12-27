<?php
/**
 * functions.php
 * Small helper functions + shared "menu" data used by BOTH index.php and process.php.
 * (PHP concept: functions, arrays, include/require)
 */

// ---------------------------------------------------------------
// SAFE OUTPUT: stops users from injecting HTML/JavaScript (XSS).
// Every piece of user text must go through h() before it is printed.
// ---------------------------------------------------------------
function h($text): string
{
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

// Read one text field from $_POST safely (returns '' if missing or tampered with)
function post_str(string $key): string
{
    return (isset($_POST[$key]) && is_string($_POST[$key])) ? trim($_POST[$key]) : '';
}

// ---------------------------------------------------------------
// MENUS: associative arrays (key => label).
// index.php builds the form from these, process.php validates against them,
// so the two files can never disagree.
// ---------------------------------------------------------------
function hack_methods(): array
{
    return [
        'sudo'   => 'Type "sudo please"',
        'reboot' => 'Turn it off and on again',
        'guess'  => 'Guess "password123"',
        'yell'   => 'Yell at the router',
        'ram'    => 'Download more RAM',
    ];
}

function hack_moods(): array
{
    return [
        'chaotic'     => 'Chaotic',
        'sleepy'      => 'Sleepy',
        'caffeinated' => 'Caffeinated',
        'existential' => 'Existential dread',
    ];
}

function hack_tools(): array
{
    return [
        'hoodie'     => 'Black hoodie',
        'sunglasses' => 'Sunglasses (indoors)',
        'matrix'     => 'Falling green letters',
        'energy'     => 'Questionable energy drink',
        'duck'       => 'Rubber duck',
    ];
}

// ---------------------------------------------------------------
// SERVER MOOD: the more times you click, the angrier the server gets.
// Control structure: if / elseif / else
// ---------------------------------------------------------------
function anger_info(int $attempts): array
{
    if ($attempts <= 1) {
        return ['level' => 0, 'name' => 'CALM',     'note' => 'The server is relaxed. Enjoy it while it lasts.'];
    } elseif ($attempts == 2) {
        return ['level' => 1, 'name' => 'ANNOYED',  'note' => 'The server noticed you clicked again.'];
    } elseif ($attempts <= 4) {
        return ['level' => 2, 'name' => 'ANGRY',    'note' => 'The server is now typing in capital letters.'];
    } elseif ($attempts <= 6) {
        return ['level' => 3, 'name' => 'FURIOUS',  'note' => 'The server is shaking. One more click is a bad idea.'];
    } else {
        return ['level' => 4, 'name' => 'MELTDOWN', 'note' => 'The server has stopped talking to you.'];
    }
}

// Make a sentence sound as angry as the server currently is.
function shout(string $text, int $level): string
{
    if ($level >= 3) {
        return strtoupper(rtrim($text, '.!?')) . '!!!';
    } elseif ($level == 2) {
        return strtoupper($text);
    } elseif ($level == 1) {
        return rtrim($text, '.') . '...';
    }
    return $text;
}

// A fake IP address (always inside the private 10.x.x.x range, so it never points at a real machine).
// Seeded with the target name, so the same target always gets the same "IP".
function fake_ip(string $seed): string
{
    mt_srand(crc32($seed));
    $parts = [10];                       // array
    for ($i = 1; $i < 4; $i++) {         // loop: 3 more numbers
        $parts[] = mt_rand(0, 255);
    }
    return implode('.', $parts);
}
