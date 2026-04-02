<?php
declare(strict_types=1);
require_once "inc/database.php";
require_once "inc/auth.php";

if (!isAdmin()) {
    header("Location: index.php");
    exit;
}

$currentPage = 'admin_dashboard_messages.php';
$messages = getAllContactMessages();

function sanitizeMessageContent(string $message): string {
    $cleaned = preg_replace('/<body[^>]*>\s*<div[^>]*VIpgJd-ZVi9od-vH1Gmf[^>]*>.*?<\/div>\s*<\/body>/is', '', $message);
    if (!is_string($cleaned)) {
        $cleaned = $message;
    }
    $cleaned = strip_tags($cleaned);
    $cleaned = preg_replace('/\s+/', ' ', $cleaned);
    return trim((string) $cleaned);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Messages | InclusiveSpace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/main.css">
</head>
<body class="bg-light">

    <nav aria-label="Skip navigation">
        <a href="#mainContent" class="visually-hidden-focusable">Skip to main content</a>
    </nav>

    <?php include "inc/nav.inc.php"; ?>

    <main id="mainContent" class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0 text-gray-800">User Messages</h1>
            <span class="badge bg-primary rounded-pill"><?php echo count($messages); ?> Total Messages</span>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col" class="ps-4">Date</th>
                                <th scope="col">Name</th>
                                <th scope="col">Email</th>
                                <th scope="col">Subject</th>
                                <th scope="col">Message</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($messages) > 0): ?>
                                <?php foreach ($messages as $msg): ?>
                                    <tr>
                                        <td class="ps-4 text-nowrap text-muted small">
                                            <?php echo date('M d, Y H:i', strtotime($msg['created_at'])); ?>
                                        </td>
                                        <td class="fw-medium">
                                            <?php echo htmlspecialchars($msg['name']); ?>
                                        </td>
                                        <td>
                                            <a href="mailto:<?php echo htmlspecialchars($msg['email']); ?>" class="text-decoration-none">
                                                <?php echo htmlspecialchars($msg['email']); ?>
                                            </a>
                                        </td>
                                        <td class="fw-semibold">
                                            <?php echo htmlspecialchars($msg['subject']); ?>
                                        </td>
                                        <td style="max-width: 300px; white-space: normal; overflow-wrap: break-word;">
                                            <?php echo nl2br(htmlspecialchars(sanitizeMessageContent((string) $msg['message']))); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">
                                        No messages found.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <?php include "inc/footer.inc.php"; ?>
</body>
</html>
