<?php

declare(strict_types=1);

require __DIR__ . '/../app/Config/config.php';

use App\Core\Auth;

redirect(Auth::check() ? 'dashboard.php' : 'login.php');
