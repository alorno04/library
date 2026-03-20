<?php
/**
 * BIBLIOTHÈQUE NUMÉRIQUE
 * Point d'entrée principal
 */

define('AKANATE_ACCESS', true);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Book.php';

include __DIR__ . '/views/header.php';
include __DIR__ . '/views/home.php';
include __DIR__ . '/views/footer.php';