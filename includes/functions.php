<?php
// includes/functions.php
function redirect(string $url) {
    header("Location: $url");
    exit;
}

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
?>