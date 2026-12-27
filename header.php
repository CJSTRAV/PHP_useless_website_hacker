<?php
/**
 * header.php - top of every page (included by index.php and process.php)
 * Expects these variables to exist: $pageTitle (string), $anger (array), $attempts (int)
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($pageTitle) ?> | Hacker Typer 9000</title>
<link href="https://fonts.googleapis.com/css2?family=VT323&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body class="anger-<?= (int)$anger['level'] ?>">
<main class="screen">

<div class="ticker" aria-hidden="true"><span>WARNING: THIS SERVICE IS 100% FAKE * NO REAL COMPUTERS WERE HARMED * THE SERVER HAS FEELINGS * WARNING: THIS SERVICE IS 100% FAKE *</span></div>

<header>
  <h1>HACKER TYPER 9000<span class="cursor" aria-hidden="true">&#9608;</span></h1>
  <p class="tagline">Hack anything. Results not guaranteed. Honesty not included.</p>
  <p class="mood" role="status">
    Server mood: <strong><?= h($anger['name']) ?></strong>
    (clicks so far: <?= (int)$attempts ?>)
  </p>
  <p class="mood-note"><?= h($anger['note']) ?></p>
</header>
