<?php
require_once __DIR__ . '/includes/init.php';
logout();
session_start();
flash('info', 'Cerraste sesión. ¡Vuelve pronto!');
redirect('index.php');
