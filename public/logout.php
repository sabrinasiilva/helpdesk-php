<?php
require __DIR__ . '/../src/bootstrap.php';

// Logout só por POST com token, para um link externo não conseguir deslogar ninguém.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    sair();
}

redirecionar('login.php');
