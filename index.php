<?php
declare(strict_types=1);

// Compatibilidade com hospedagens que apontam o domínio para a raiz do projeto.
// Se o docroot já aponta para public/, este arquivo simplesmente não é usado.
require __DIR__ . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'index.php';
