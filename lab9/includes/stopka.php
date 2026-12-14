<?php

declare(strict_types=1);

require_once __DIR__ . '/projekt.php';
?>
    <footer>
      <p>&copy; 2026 <?php echo htmlspecialchars(PROJEKT_AUTOR, ENT_QUOTES, 'UTF-8'); ?>
        <?php echo htmlspecialchars(PROJEKT_ID, ENT_QUOTES, 'UTF-8'); ?>
        <?php echo htmlspecialchars(PROJEKT_WERSJA, ENT_QUOTES, 'UTF-8'); ?>
      </p>
    </footer>
