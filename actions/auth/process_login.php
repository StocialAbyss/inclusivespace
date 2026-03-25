<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Login Results</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="/">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body>

<?php
include "../../inc/nav.inc.php";
?>

<main class="container">
<?php

    $email = $pwd = $errorMsg = "";
    $fname = $lname = $pwd_hashed = "";
    $success = true;

    function sanitize_input($data) {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data);
        return $data;
    }

    function authenticateUser() {
        global $fname, $lname, $email, $pwd_hashed, $errorMsg, $success, $user_row;

        $config = parse_ini_file('/var/www/private/db-config.ini');
        if (!$config) {
            $errorMsg = "Failed to read database config file.";
            $success = false;
        } else {
            $conn = new mysqli(
                $config['servername'],
                $config['username'],
                $config['password'],
                $config['dbname']
            );

            if ($conn->connect_error) {
                $errorMsg = "Connection failed: " . $conn->connect_error;
                $success = false;
            } else {
                $stmt = $conn->prepare("SELECT * FROM Users WHERE email=?");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $row = $result->fetch_assoc();
                    $user_row = $row;
                    $fname = $row["name"];
                    $lname = "";
                    $pwd_hashed = $row["password"];
                    
                    if (!password_verify($_POST["password"], $pwd_hashed)) {
                        $errorMsg = "Email not found or password doesn't match...";
                        $success = false;
                    }
                } else {
                    $errorMsg = "Email not found or password doesn't match...";
                    $success = false;
                }
                $stmt->close();
            }
            $conn->close();
        }
    }

if ($_SERVER["REQUEST_METHOD"] == "POST")
{
    if (empty($_POST["email"])) {
        $errorMsg .= "Email is required.<br>";
        $success = false;
    } else {
        $email = sanitize_input($_POST["email"]);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMsg .= "Invalid email format.<br>";
            $success = false;
        }
    }

    if (empty($_POST["password"])) {
        $errorMsg .= "Password is required.<br>";
        $success = false;
    } else {
        $pwd = $_POST["password"];
    }

    if ($success) {
        authenticateUser();
    }

    if ($success) {
    $_SESSION["user_id"] = $user_row["id"];
    $_SESSION["fname"] = $user_row["name"];
    $_SESSION["lname"] = "";
    $_SESSION["email"] = $email;
    $_SESSION["role"] = $user_row["role"];



        echo '<div class="row justify-content-center align-items-center" style="min-height:60vh;">';
        echo '  <div class="col-md-8 col-lg-5">';
        echo '    <div class="card border-0 shadow-sm text-center p-5">';
        echo '      <div class="mb-4"><svg xmlns="http://www.w3.org/2000/svg" width="60" height="60" fill="#198754" class="bi bi-check-circle-fill" viewBox="0 0 16 16"><path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zm-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/></svg></div>';
        echo '      <h1 class="h3 fw-bold mb-3">Login Successful</h1>';
        echo '      <p class="mb-1">Welcome back, <strong>' . htmlspecialchars($fname . ' ' . $lname) . '</strong>!</p>';
        echo '      <p class="text-muted small mb-4">Role: ' . htmlspecialchars(ucfirst($user_row["role"])) . '</p>';
        echo '      <a href="/index.php" class="btn btn-dark py-2 px-4">Continue to Dashboard</a>';
        echo '    </div>';
        echo '  </div>';
        echo '</div>';
    } else {
        
        echo '<div class="row justify-content-center align-items-center" style="min-height:60vh;">';
        echo '  <div class="col-md-8 col-lg-5">';
        echo '    <div class="card border-0 shadow-sm text-center p-5">';
        echo '      <div class="mb-4"><svg xmlns="http://www.w3.org/2000/svg" width="60" height="60" fill="#dc3545" class="bi bi-exclamation-circle-fill" viewBox="0 0 16 16"><path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zM8 4a.905.905 0 0 0-.9.995l.35 3.507a.552.552 0 0 0 1.1 0l.35-3.507A.905.905 0 0 0 8 4zm.002 6a1 1 0 1 0 0 2 1 1 0 0 0 0-2z"/></svg></div>';
        echo '      <h1 class="h3 fw-bold mb-2">Sign In Failed</h1>';
        echo '      <p class="text-muted small mb-4">We encountered a problem with your request.</p>';
        echo '      <div class="alert alert-danger small text-start mb-4">' . $errorMsg . '</div>';
        echo '      <a href="/login.php" class="btn btn-dark py-2 px-4">Return to Login</a>';
        echo '    </div>';
        echo '  </div>';
        echo '</div>';
    }
}
else
{
    echo '<div class="row justify-content-center align-items-center" style="min-height:60vh;">';
    echo '  <div class="col-md-8 col-lg-5">';
    echo '    <div class="card border-0 shadow-sm text-center p-5">';
    echo '      <h1 class="h3 fw-bold mb-3">Access Denied</h1>';
    echo '      <p class="text-muted small mb-4">This page is not meant to be run directly.</p>';
    echo '      <a href="/login.php" class="btn btn-dark py-2 px-4">Go to Login</a>';
    echo '    </div>';
    echo '  </div>';
    echo '</div>';

    exit();
}

?>
</main>

<?php
include "../../inc/footer.inc.php";
?>

</body>
</html>