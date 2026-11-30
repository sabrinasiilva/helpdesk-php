<?php
require __DIR__ . '/../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    sair();
}

redirecionar('login.php');
