<!DOCTYPE html>
<html lang="en">
<head>
    <title>Registration Results</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body>

<?php
include "../inc/nav.inc.php";
ini_set('display_errors', 1);
error_reporting(E_ALL);
?>

<main class="container">
<?php

    $email = $first_name = $last_name = $pwd = $pwd_confirm = $errorMsg = "";
    $pwd_hashed = "";
    $success = true;
// Only process if the form has been submitted via POST.
if ($_SERVER["REQUEST_METHOD"] == "POST")
{
    // First name
    if (!empty($_POST["first_name"]))
    {
        $first_name = sanitize_input($_POST["first_name"]);
    }

    // Last name
    if (empty($_POST["last_name"]))
    {
        $errorMsg .= "Last name is required.<br>";
        $success = false;
    }
    else
    {
        $last_name = sanitize_input($_POST["last_name"]);
    }

    // Email address
    if (empty($_POST["email"]))
    {
        $errorMsg .= "Email is required.<br>";
        $success = false;
    }
    else
    {
        $email = sanitize_input($_POST["email"]);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))
        {
        $errorMsg .= "Invalid email format.<br>";
        $success = false;
        }
    }

    // Make sure passwords match
   if (empty($_POST["password"]))
    {
        $errorMsg .= "Password is required.<br>";
        $success = false;
    }
    else if (empty($_POST["confirm_password"]))
    {
        $errorMsg .= "Please confirm your password.<br>";
        $success = false;
    }
    else if ($_POST["password"] != $_POST["confirm_password"])
    {
        $errorMsg .= "Passwords do not match.<br>";
        $success = false;
    }
    else
    {
        $pwd_hashed = password_hash($_POST["password"], PASSWORD_DEFAULT);
    }

    // Account type
    if (empty($_POST["account_type"])) {
        $errorMsg .= "Account type is required.<br>";
        $success = false;
    } else {
        $role = sanitize_input($_POST["account_type"]);
    }

    // Finally, if everything validated successfully, we can save the new user to our database.
    if ($success)
    {
        saveMemberToDB(); 
    }
    
    if ($success)
{
    echo '<div class="row justify-content-center mt-5">';
    echo '  <div class="col-lg-6">';
    echo '    <div class="card border-0 shadow-sm text-center p-5">';
    echo '      <h1 class="text-success mb-3">Registration successful!</h1>';
    echo '      <p class="lead">Thank you for signing up, <strong>' . $first_name . ' ' . $last_name . '</strong></p>';
    echo '      <p class="text-muted">You can now log in with your email.</p>';
    echo '      <a href="../login.php" class="btn btn-dark mt-3 px-4">Log In</a>';
    echo '    </div>';
    echo '  </div>';
    echo '</div>';
}
else 
{
    echo '<div class="row justify-content-center mt-5">';
    echo '  <div class="col-lg-6">';
    echo '    <div class="card border-0 shadow-sm p-5">';
    echo '      <h1 class="text-danger mb-3">Oops!</h1>';
    echo '      <h2>The following errors were detected:</h2>';
    echo '      <div class="alert alert-danger mt-3">' . $errorMsg . '</div>';
    echo '      <a href="../register.php" class="btn btn-warning mt-3 px-4">Return to Sign Up</a>';
    echo '    </div>';
    echo '  </div>';
    echo '</div>';
}
}

else
{
    echo "<h2>This page is not meant to be run directly.</h2>";
    echo "<p>You can register at the link below:</p>";
    echo "<a href='../register.php'>Go to Sign Up page...</a>";
    echo "<p>" . $errorMsg . "</p>";
    exit();
}

/*
 * Helper function that checks input for malicious or unwanted content.
 */
function sanitize_input($data)
{
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/*
 * Helper function to write the member data to the database.
 */
function saveMemberToDB()
{
    global $first_name, $last_name, $email, $pwd_hashed,$role, $errorMsg, $success;

    // Create database connection.
    $config = parse_ini_file('/var/www/private/db-config.ini');
    if (!$config)
    {
        $errorMsg = "Failed to read database config file.";
        $success = false;
    }
    else
    {
        $conn = new mysqli(
            $config['servername'],
            $config['username'],
            $config['password'],
            $config['dbname']
        );

       
        if ($conn->connect_error)
        {
            $errorMsg = "Connection failed: " . $conn->connect_error;
            $success = false;
        }
        else
        {
            $full_name = trim($first_name . " " . $last_name);
            $stmt = $conn->prepare("INSERT INTO Users
                (name, email, password, role) VALUES (?, ?, ?, ?)");

           
            $stmt->bind_param("ssss", $full_name, $email, $pwd_hashed, $role);
            try {
                $stmt->execute();
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() == 1062) {
                    $errorMsg = "This email is already registered. Please use a different email or log in.";
                } else {
                    $errorMsg = "Database error: " . $e->getMessage();
                }
                $success = false;
            }
            $stmt->close();
        }
        $conn->close();
    }
}
    
?>
</main>

<?php
include "../inc/footer.inc.php";
?>

</body>
</html>