<?php
session_start();
$_SESSION = array();

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

session_destroy();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Signing out - CineSpots</title>
  <script>
    try {
      localStorage.removeItem('cinespots_user');
      sessionStorage.removeItem('cinespots_user');
      localStorage.removeItem('cinespots_provider_active_cinema');
    } catch (e) {}
    window.location.replace('../pages/login.php');
  </script>
</head>
<body style="font-family: sans-serif; text-align: center; padding-top: 50px;">
  <p>Signing out... Redirecting to <a href="../pages/login.php">login</a>.</p>
</body>
</html>
