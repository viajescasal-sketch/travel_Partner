<?php

declare(strict_types=1);

require __DIR__ . '/../app/Config/config.php';

use App\Core\Auth;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::verifyCsrf();
}

Auth::logout();
redirect('login.php');
