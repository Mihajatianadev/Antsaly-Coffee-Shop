<?php $racine = htmlspecialchars((string)($baseUrl ?? ''), ENT_QUOTES, 'UTF-8'); ?>
<header class="top">
  <a class="brand" href="<?= $racine ?>/accueil">
    <img src="<?= $racine ?>/assets/images/logo.svg" alt="" width="48" height="48">
    <span>Antsaly<small>coffee shop</small></span>
  </a>
  <nav class="top-nav">
    <a class="top-link" href="<?= $racine ?>/accueil#carte">La carte</a>
    <a class="top-link" href="<?= $racine ?>/login">Espace équipe</a>
    <a class="cart-link" href="<?= $racine ?>/panier">Panier <span class="cart-count" data-panier-count><?= (int)($panierCount ?? 0) ?></span></a>
  </nav>
</header>
