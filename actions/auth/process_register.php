<?php
require_once "../../inc/auth.php";
require_once "../../inc/mailer.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Registration Results</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="/">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body>


<main class="container">
<?php
    $email = $first_name = $last_name = $pwd = $pwd_confirm = $errorMsg = "";
    $accessibility_profile = "none";
    $a11y_settings_json = "";
    $pwd_hashed = "";
    $success = true;
// Only process if the form has been submitted via POST.
if ($_SERVER["REQUEST_METHOD"] == "POST")
{
    requireCsrfToken("../../register.php");
    
    if (!empty($_POST["first_name"]))
    {
        $first_name = sanitize_input($_POST["first_name"]);
        if (strlen($first_name) > 45) {
            $errorMsg .= "First name must be 45 characters or less.<br>";
            $success = false;
        }
        if (!preg_match('/^[a-zA-Z0-9\s\-]+$/', $first_name)) {
            $errorMsg .= "First name can only contain letters, spaces, and hyphens.<br>";
            $success = false;
        }
    }
    

   
    if (empty($_POST["last_name"]))
    {
        $errorMsg .= "Last name is required.<br>";
        $success = false;
    }
    else
    {
        $last_name = sanitize_input($_POST["last_name"]);
        if (strlen($last_name) > 45) {
            $errorMsg .= "Last name must be 45 characters or less.<br>";
            $success = false;
        }
       if (!preg_match('/^[a-zA-Z0-9\s\-]+$/', $last_name)) {
            $errorMsg .= "Last name can only contain letters, numbers, spaces, and hyphens.<br>";
            $success = false;
        }
    }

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

    $allowedProfiles = ["none", "vision", "adhd", "motor", "color_blind", "blind", "dyslexic"];
    if (!empty($_POST["accessibility_profile"])) {
        $candidateProfile = sanitize_input($_POST["accessibility_profile"]);
        if (in_array($candidateProfile, $allowedProfiles, true)) {
            $accessibility_profile = $candidateProfile;
        } else {
            $errorMsg .= "Invalid accessibility profile selected.<br>";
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
    // Only strong password is accepted
    else
    {
        $pwd = $_POST["password"];
        if (strlen($pwd) < 8 ||
            !preg_match('/[A-Z]/', $pwd) ||
            !preg_match('/[a-z]/', $pwd) ||
            !preg_match('/[0-9]/', $pwd) ||
            !preg_match('/[^a-zA-Z0-9]/', $pwd)) {
            $errorMsg .= "Password must have at least 8 characters with uppercase, lowercase, number, and special character.<br>";
            $success = false;
        } else {
            $pwd_hashed = password_hash($pwd, PASSWORD_DEFAULT);
        }
    }

    $role = "user";

    
    if ($success)
    {
        $a11y_settings_json = buildDefaultAccessibilitySettings($accessibility_profile);
        saveMemberToDB(); 
    }
    
    if ($success)
{
    sendWelcomeEmail($email, $first_name . " " . $last_name);
    
    echo '<div class="row justify-content-center align-items-center" style="min-height:60vh;">';
    echo '  <div class="col-md-8 col-lg-5">';
    echo '    <div class="card border-0 shadow-sm text-center p-5">';
    echo '      <div class="mb-4"><svg xmlns="http://www.w3.org/2000/svg" width="60" height="60" fill="#198754" class="bi bi-check-circle-fill" viewBox="0 0 16 16"><path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zm-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/></svg></div>';
    echo '      <h1 class="h3 fw-bold mb-3">Registration Successful</h1>';
    echo '      <p class="mb-1">Thank you for signing up, <strong>' . htmlspecialchars($first_name . ' ' . $last_name) . '</strong>!</p>';
    echo '      <p class="text-muted small mb-4">You can now log in with your new account.</p>';
    echo '      <a href="/login.php" class="btn btn-dark py-2 px-4">Go to Login</a>';
    echo '    </div>';
    echo '  </div>';
    echo '</div>';
}
else 
{
    echo '<div class="row justify-content-center align-items-center" style="min-height:60vh;">';
    echo '  <div class="col-md-8 col-lg-5">';
    echo '    <div class="card border-0 shadow-sm text-center p-5">';
    echo '      <div class="mb-4"><svg xmlns="http://www.w3.org/2000/svg" width="60" height="60" fill="#dc3545" class="bi bi-exclamation-circle-fill" viewBox="0 0 16 16"><path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zM8 4a.905.905 0 0 0-.9.995l.35 3.507a.552.552 0 0 0 1.1 0l.35-3.507A.905.905 0 0 0 8 4zm.002 6a1 1 0 1 0 0 2 1 1 0 0 0 0-2z"/></svg></div>';
    echo '      <h1 class="h3 fw-bold mb-2">Sign Up Failed</h1>';
    echo '      <p class="text-muted small mb-4">We encountered a problem with your registration.</p>';
    echo '      <div class="alert alert-danger small text-start mb-4">' . $errorMsg . '</div>';
    echo '      <a href="/register.php" class="btn btn-dark py-2 px-4">Return to Sign Up</a>';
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
    echo '      <a href="/register.php" class="btn btn-dark py-2 px-4">Go to Sign Up</a>';
    if (!empty($errorMsg)) echo '<div class="alert alert-danger small text-start mt-3">' . $errorMsg . '</div>';
    echo '    </div>';
    echo '  </div>';
    echo '</div>';
    exit();
}


function sanitize_input($data)
{
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}


function saveMemberToDB()
{
    global $first_name, $last_name, $email, $pwd_hashed, $role, $errorMsg, $success, $accessibility_profile, $a11y_settings_json;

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
            $checkStmt = $conn->prepare("SELECT id FROM Users WHERE LOWER(email) = LOWER(?) LIMIT 1");
            $checkStmt->bind_param("s", $email);
            $checkStmt->execute();
            $existing = $checkStmt->get_result();
            if ($existing && $existing->num_rows > 0) {
                $errorMsg = "This email is already registered. Please use a different email or log in.";
                $success = false;
                $checkStmt->close();
                $conn->close();
                return;
            }
            $checkStmt->close();

            $full_name = trim($first_name . " " . $last_name);
            $dbProfile = normalizeProfileForDb($accessibility_profile);
            $stmt = $conn->prepare("INSERT INTO Users
                (name, email, password, role, accessibility_profile, a11y_settings_json) VALUES (?, ?, ?, ?, ?, ?)");


            $stmt->bind_param("ssssss", $full_name, $email, $pwd_hashed, $role, $dbProfile, $a11y_settings_json);
            try {
                $stmt->execute();
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() == 1062) {
                    $msg = (string) $e->getMessage();
                    if (stripos($msg, "email") !== false) {
                        $errorMsg = "This email is already registered. Please use a different email or log in.";
                    } else {
                        $errorMsg = "Duplicate record detected. Please review your input and try again.";
                    }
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

function buildDefaultAccessibilitySettings(string $profile): string
{
    $settings = [
        "contrastMode" => "normal",
        "profile" => $profile,
        "dyslexia" => false,
        "screenReader" => false,
        "language" => "en",
        "placement" => "br",
        "cursorMode" => "medium",
        "fontScale" => 1,
        "speechRate" => 1.1
    ];

    if ($profile === "vision") {
        $settings["contrastMode"] = "dark";
        $settings["fontScale"] = 1.35;
        $settings["screenReader"] = true;
        $settings["cursorMode"] = "large";
    }

    if ($profile === "motor") {
        $settings["cursorMode"] = "large";
    }

    if ($profile === "blind") {
        $settings["contrastMode"] = "normal";
        $settings["screenReader"] = true;
        $settings["cursorMode"] = "large";
        $settings["fontScale"] = 1.2;
    }

    if ($profile === "dyslexic") {
        $settings["dyslexia"] = true;
        $settings["fontScale"] = 1.15;
    }

    return json_encode($settings, JSON_UNESCAPED_UNICODE) ?: "{}";
}

function normalizeProfileForDb(string $profile): string
{
    $supported = ["none", "vision", "blind", "adhd", "motor", "color_blind", "dyslexic"];
    return in_array($profile, $supported, true) ? $profile : "none";
}
    
?>
</main>

<?php
include "../../inc/footer.inc.php";
?>

</body>
</html>
