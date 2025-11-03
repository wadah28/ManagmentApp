<?php

// includes/config.php
// Zentrale Konfiguration
//define('USERS_FILE', __DIR__ . '/../data/users.json');

// Optional: Pepper aus ENV (nicht ins Repo!)
define('PASSWORD_PEPPER', getenv('PASSWORD_PEPPER') ?: '');
define('UPLOAD_DIR_IMG', __DIR__ . '/../public/uploads')


?>