<?php $racine = htmlspecialchars((string)($baseUrl ?? ''), ENT_QUOTES, 'UTF-8'); ?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($titre ?? 'Antsaly', ENT_QUOTES, 'UTF-8') ?> · Antsaly Coffee Shop</title>
  <meta name="theme-color" content="#2A160E">
  <link rel="icon" type="image/svg+xml" href="<?= $racine ?>/assets/images/logo.svg">
  <link rel="preload" href="<?= $racine ?>/assets/fonts/switzer-800.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= $racine ?>/assets/css/antsaly.css">
</head>
