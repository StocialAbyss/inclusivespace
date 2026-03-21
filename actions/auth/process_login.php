<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Login Results</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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


    echo '<div class="row justify-content-center mt-5">';
    echo '  <div class="col-lg-6">';
    echo '    <div class="card border-0 shadow-sm text-center p-5">';
    echo '      <h1 class="text-success mb-3">Login successful!</h1>';
    echo '      <p class="lead">Welcome back, <strong>' . $fname . ' ' . $lname . '</strong></p>';
    echo '      <p class="text-muted">Role: ' . ucfirst($user_row["role"]) . '</p>';
    echo '      <a href="/index.php" class="btn btn-dark mt-3 px-4">Return to Home</a>';
    echo '    </div>';
    echo '  </div>';
    echo '</div>';
} else {
    echo '<div class="row justify-content-center mt-5">';
    echo '  <div class="col-lg-6">';
    echo '    <div class="card border-0 shadow-sm p-5">';
    echo '      <h1 class="text-danger mb-3">Oops!</h1>';
    echo '      <h2>The following errors were detected:</h2>';
    echo '      <div class="alert alert-danger mt-3">' . $errorMsg . '</div>';
    echo '      <a href="/login.php" class="btn btn-warning mt-3 px-4">Return to Login</a>';
    echo '    </div>';
    echo '  </div>';
    echo '</div>';
}
}
else
{
    echo "<h2>This page is not meant to be run directly.</h2>";
    echo "<p>You can log in at the link below:</p>";
    echo "<a href='/login.php'>Go to Login page...</a>";
    exit();
}

?>
</main>

<?php
include "../../inc/footer.inc.php";
?>

</body>
</html>