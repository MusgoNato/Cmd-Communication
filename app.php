<?php

use app\ConstructApp;

require 'vendor/autoload.php';

/**
 * |- Rodar em ambiente wsl -|
*/

// Desenha menu
$interface = new ConstructApp();
$saida = $interface->desenhaInterface();

// Imprime saida do programa
echo $saida;
exit;