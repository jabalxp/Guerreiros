<?php
/**
 * Guerreiros Offline - Header HTML
 * Incluir no início de todas as páginas
 * 
 * Variáveis esperadas antes do include:
 * $page_title (string) - Título da página
 * $page_description (string) - Meta description
 */

$page_title = isset($page_title) ? $page_title . ' | ' . SITE_NAME : SITE_NAME . ' - Luderia em Votuporanga-SP';
$page_description = isset($page_description) ? $page_description : 'Luderia especializada em jogos de tabuleiro, card games e RPG de mesa em Votuporanga-SP.';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= esc($page_description) ?>">
  <meta name="author" content="Guerreiros Offline">
  <meta name="robots" content="index, follow">

  <title><?= esc($page_title) ?></title>

  <!-- Favicon -->
  <link rel="icon" type="image/png" href="<?= base_url('assets/img/guerreiros_logo.png') ?>">

  <!-- CSS -->
  <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=1.1') ?>">

  <!-- Preconnect Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
</head>
<body>
