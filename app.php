<?php

use app\ContructApp;

require 'vendor/autoload.php';

/**
 * |- Rodar em ambiente wsl -|
*/

// Desenha menu
$interface = new ContructApp();
$saida = $interface->desenhaInterface();

// Imprime saida do programa
echo $saida;
exit;