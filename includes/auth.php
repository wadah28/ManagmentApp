<?php
// includes/auth.php
if (session_status() === PHP_SESSION_NONE) session_start();

function is_logged_in(): bool {
    return isset($_SESSION['user']) && is_array($_SESSION['user']);
}

function current_role(): string {
    return $_SESSION['user']['role'] ??" ";
}

function current_user_email(): string {
    return $_SESSION['user']['email'] ?? " ";
}

function require_login(string $redirect = 'anmelden.php') {
    if (!is_logged_in()) {
        header("Location: $redirect");
        exit;
    }
}

function require_role(string $role) {
    require_login();
    if (current_role() !== $role) {
        http_response_code(403);
        require __DIR__ . '/../public/errors/403.php'; // hübsche Seite (siehe unten)
        exit;
    }
}

function do_logout() {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}
?>