<?php
/**
 * Fee Summary SMS — cron script
 *
 * Sends one SMS per branch to the branch owner with the current-session
 * fee collection summary (Total Invoiced / Collected / Outstanding).
 *
 * Schedule (cPanel Cron Jobs):
 *   Monday  13:00  →  0 13 * * 1  /usr/bin/php /home/<user>/public_html/schoolvault/cron_fee_sms.php
 *   Friday  15:00  →  0 15 * * 5  /usr/bin/php /home/<user>/public_html/schoolvault/cron_fee_sms.php
 *
 * -----------------------------------------------------------------------
 * CONFIGURE: match your production database.php values
 * -----------------------------------------------------------------------
 */
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'schoolvault-4-jul-26'); // change to production DB name

define('LOG_FILE', __DIR__ . '/cron_fee_sms.log');
// -----------------------------------------------------------------------

date_default_timezone_set('Africa/Lagos');

function log_msg(string $msg): void
{
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
    file_put_contents(LOG_FILE, $line, FILE_APPEND);
}

function fmt(float $amount): string
{
    return 'NGN ' . number_format($amount, 0);
}

function termii_send(string $api_key, string $sender_id, string $channel, string $to, string $message): bool
{
    // Normalise Nigerian numbers: 0812... → 234812...
    $to = preg_replace('/^\+/', '', $to);
    $to = preg_replace('/^0/', '234', $to);

    $payload = json_encode([
        'api_key' => $api_key,
        'to'      => $to,
        'from'    => $sender_id,
        'sms'     => $message,
        'type'    => 'plain',
        'channel' => $channel ?: 'generic',
    ]);

    $ch = curl_init('https://api.ng.termii.com/api/sms/send');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($payload),
        ],
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    $response = curl_exec($ch);
    $err      = curl_error($ch);
    curl_close($ch);

    if ($err) {
        log_msg("  cURL error: $err");
        return false;
    }

    $data = json_decode($response, true);
    $ok   = isset($data['message_id']) || (isset($data['code']) && $data['code'] === 'ok');
    log_msg('  Termii response: ' . $response);
    return $ok;
}

// -----------------------------------------------------------------------
// Connect
// -----------------------------------------------------------------------
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    log_msg('DB connection failed: ' . $e->getMessage());
    exit(1);
}

// -----------------------------------------------------------------------
// Current session
// -----------------------------------------------------------------------
$row = $pdo->query('SELECT session_id FROM global_settings LIMIT 1')->fetch(PDO::FETCH_ASSOC);
if (!$row) {
    log_msg('Could not read session_id from global_settings');
    exit(1);
}
$sessionId = (int) $row['session_id'];
log_msg("Running fee SMS for session_id=$sessionId");

// -----------------------------------------------------------------------
// Active branches
// -----------------------------------------------------------------------
$branches = $pdo->query('SELECT id, name, mobileno FROM branch WHERE status = 1')->fetchAll(PDO::FETCH_ASSOC);
if (empty($branches)) {
    log_msg('No active branches found');
    exit(0);
}

// -----------------------------------------------------------------------
// Fee queries (prepared once, executed per branch)
// -----------------------------------------------------------------------
$stmtInvoiced = $pdo->prepare('
    SELECT COALESCE(SUM(fgd.amount), 0) AS invoiced
    FROM fee_allocation fa
    JOIN fee_groups_details fgd ON fgd.fee_groups_id = fa.group_id
    WHERE fa.branch_id = :branch AND fa.session_id = :session
');

$stmtCollected = $pdo->prepare('
    SELECT COALESCE(SUM(fph.amount), 0) AS collected
    FROM fee_payment_history fph
    JOIN fee_allocation fa ON fa.id = fph.allocation_id
    WHERE fa.branch_id = :branch AND fa.session_id = :session
      AND fph.status = \'paid\'
');

$stmtCred = $pdo->prepare('
    SELECT field_one, field_two, field_three
    FROM sms_credential
    WHERE sms_api_id = 9 AND branch_id = :branch AND is_active = 1
    LIMIT 1
');

// -----------------------------------------------------------------------
// Process each branch
// -----------------------------------------------------------------------
$label = date('D d M Y');  // e.g. "Mon 05 Oct 2026"

foreach ($branches as $branch) {
    $branchId   = (int) $branch['id'];
    $branchName = $branch['name'];
    $phone      = trim($branch['mobileno'] ?? '');

    log_msg("Branch $branchId ($branchName)");

    if (empty($phone)) {
        log_msg('  No phone number — skipped');
        continue;
    }

    // Termii credentials for this branch
    $stmtCred->execute([':branch' => $branchId]);
    $cred = $stmtCred->fetch(PDO::FETCH_ASSOC);
    if (!$cred || empty($cred['field_one'])) {
        log_msg('  No Termii credentials configured — skipped');
        continue;
    }
    $apiKey   = $cred['field_one'];
    $senderId = $cred['field_two'];
    $channel  = $cred['field_three'] ?: 'generic';

    // Fee totals
    $stmtInvoiced->execute([':branch' => $branchId, ':session' => $sessionId]);
    $invoiced = (float) $stmtInvoiced->fetchColumn();

    $stmtCollected->execute([':branch' => $branchId, ':session' => $sessionId]);
    $collected = (float) $stmtCollected->fetchColumn();

    $outstanding = max(0, $invoiced - $collected);
    $rate        = $invoiced > 0 ? round(($collected / $invoiced) * 100) : 0;

    // Build message (kept under 160 chars)
    $message = implode("\n", [
        "SchoolVault Report - $label",
        $branchName,
        'Invoiced:    ' . fmt($invoiced),
        'Collected:   ' . fmt($collected) . " ({$rate}%)",
        'Outstanding: ' . fmt($outstanding),
    ]);

    log_msg("  Message:\n$message");

    $sent = termii_send($apiKey, $senderId, $channel, $phone, $message);
    log_msg($sent ? '  SMS sent successfully' : '  SMS failed');
}

log_msg('Done');
