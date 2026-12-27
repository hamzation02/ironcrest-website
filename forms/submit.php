<?php
declare(strict_types=1);
// Receives quote and contact forms. Validates on the server, stores the enquiry privately and emails staff.
$cfg = require __DIR__ . '/config.php';
// Private data folder: outside public_html when possible, so site updates (Git deployments) never touch it.
$priv = (string)($cfg['private_dir'] ?? '');
if ($priv === '') {
    $outside = dirname(__DIR__, 2) . '/ironcrest-private';
    if (@is_dir($outside) || @mkdir($outside, 0750, true)) { $priv = $outside; }
    else { $priv = dirname(__DIR__) . '/private'; }
}

function wants_json(): bool {
    return (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);
}
function out(int $code, array $data): void {
    http_response_code($code);
    if (wants_json()) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        if (!empty($data['ok'])) {
            header('Location: ../thank-you/?ref=' . rawurlencode($data['reference']));
        } else {
            $m = htmlspecialchars($data['message'] ?? 'The form could not be sent.', ENT_QUOTES, 'UTF-8');
            echo '<!doctype html><meta charset="utf-8"><title>Form not sent</title><p>' . $m . '</p><p><a href="javascript:history.back()">Go back</a></p>';
        }
    }
    exit;
}
function clean(string $v, int $max): string {
    $v = trim(str_replace("\0", '', $v));
    $v = strip_tags($v);
    return mb_substr($v, 0, $max);
}
function logerr(string $priv, string $msg): void {
    @file_put_contents($priv . '/error.log', date('c') . ' ' . $msg . "\n", FILE_APPEND | LOCK_EX);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { out(405, ['ok' => false, 'message' => 'Method not allowed.']); }

// Same-site check
$host = $_SERVER['HTTP_HOST'] ?? '';
foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $h) {
    if (!empty($_SERVER[$h])) {
        $p = parse_url($_SERVER[$h], PHP_URL_HOST);
        $port = parse_url($_SERVER[$h], PHP_URL_PORT);
        $hh = $p . ($port ? ':' . $port : '');
        if ($hh !== $host) { out(403, ['ok' => false, 'message' => 'Request not allowed.']); }
        break;
    }
}

foreach (['enquiries', 'uploads', 'rate'] as $d) {
    if (!is_dir("$priv/$d")) { @mkdir("$priv/$d", 0750, true); }
}

// Honeypot and timing
if (!empty($_POST['website_url'])) { out(200, ['ok' => true, 'reference' => 'PC-OK']); } // pretend success to bots
$ts = (int)($_POST['ts'] ?? 0);
$now = (int)round(microtime(true) * 1000);
if ($ts > 0 && ($now - $ts) < ($cfg['min_seconds'] * 1000)) {
    out(429, ['ok' => false, 'message' => 'Please wait a few seconds and send the form again.']);
}

// Rate limit
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rk = $priv . '/rate/' . hash('sha256', $ip . date('YmdH'));
$count = is_file($rk) ? (int)file_get_contents($rk) : 0;
if ($count >= $cfg['rate_per_hour']) {
    out(429, ['ok' => false, 'message' => 'Too many requests from this connection. Please try again later or call us.']);
}

$type = ($_POST['form_type'] ?? '') === 'contact' ? 'contact' : 'quote';
$f = [
    'name'  => clean((string)($_POST['name'] ?? ''), 120),
    'email' => clean((string)($_POST['email'] ?? ''), 160),
    'phone' => clean((string)($_POST['phone'] ?? ''), 30),
];
$errors = [];
if ($f['name'] === '') $errors['name'] = 'Enter your name.';
if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $f['email'])) $errors['email'] = 'Enter a valid email address.';
if (($_POST['consent'] ?? '') !== 'yes') $errors['consent'] = 'Tick the box to continue.';

$services = ['construction', 'woodworks', 'furniture', 'interiors', 'supplies', 'procurement-contracting', 'engineering', 'not-sure'];
$timelines = ['asap', '1m', '1-3m', '3-6m', 'flexible'];
$budgets = ['', 'lt1m', '1-5m', '5-20m', 'gt20m', 'discuss'];

if ($type === 'quote') {
    $f['organisation'] = clean((string)($_POST['organisation'] ?? ''), 160);
    $f['service'] = (string)($_POST['service'] ?? '');
    $f['location'] = clean((string)($_POST['location'] ?? ''), 200);
    $f['description'] = clean((string)($_POST['description'] ?? ''), 4000);
    $f['timeline'] = (string)($_POST['timeline'] ?? '');
    $f['budget'] = (string)($_POST['budget'] ?? '');
    if (!preg_match('/^[0-9+()\-\s]{7,20}$/', $f['phone'])) $errors['phone'] = 'Enter a valid telephone number.';
    if (!in_array($f['service'], $services, true)) $errors['service'] = 'Choose a service category.';
    if ($f['location'] === '') $errors['location'] = 'Enter the project location.';
    if ($f['description'] === '') $errors['description'] = 'Describe the project.';
    if (!in_array($f['timeline'], $timelines, true)) $errors['timeline'] = 'Choose a timeline.';
    if (!in_array($f['budget'], $budgets, true)) $f['budget'] = '';
} else {
    $f['message'] = clean((string)($_POST['message'] ?? ''), 4000);
    if ($f['message'] === '') $errors['message'] = 'Enter your message.';
    if ($f['phone'] !== '' && !preg_match('/^[0-9+()\-\s]{7,20}$/', $f['phone'])) $errors['phone'] = 'Enter a valid telephone number.';
}

// Files (quote form only)
$saved = [];
$pending = [];
if ($type === 'quote' && !empty($_FILES['files']) && is_array($_FILES['files']['name'])) {
    $n = count($_FILES['files']['name']);
    $real = 0;
    for ($i = 0; $i < $n; $i++) { if ($_FILES['files']['error'][$i] !== UPLOAD_ERR_NO_FILE) $real++; }
    if ($real > (int)$cfg['max_files']) {
        $errors['files'] = 'Attach no more than ' . $cfg['max_files'] . ' files.';
    } else {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $ext = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
        for ($i = 0; $i < $n; $i++) {
            $e = $_FILES['files']['error'][$i];
            if ($e === UPLOAD_ERR_NO_FILE) continue;
            $tmp = $_FILES['files']['tmp_name'][$i];
            if ($e !== UPLOAD_ERR_OK || !is_uploaded_file($tmp) || $_FILES['files']['size'][$i] > $cfg['max_file_mb'] * 1048576) {
                $errors['files'] = 'Each file must be ' . $cfg['max_file_mb'] . ' MB or smaller.'; break;
            }
            $mime = $finfo->file($tmp);
            if (!isset($ext[$mime])) { $errors['files'] = 'Only PDF, JPG and PNG files are accepted.'; break; }
            $pending[] = [$tmp, $ext[$mime], clean((string)$_FILES['files']['name'][$i], 80)];
        }
    }
}

if ($errors) { out(422, ['ok' => false, 'errors' => $errors, 'message' => 'Check the highlighted fields.']); }

// Reference number
$year = date('Y');
$cf = "$priv/counter-$year.txt";
$fh = fopen($cf, 'c+');
if (!$fh) { logerr($priv, 'cannot open counter'); out(500, ['ok' => false, 'message' => 'The form could not be saved. Please call or email us.']); }
flock($fh, LOCK_EX);
$num = (int)stream_get_contents($fh) + 1;
ftruncate($fh, 0); rewind($fh); fwrite($fh, (string)$num); fflush($fh); flock($fh, LOCK_UN); fclose($fh);
$ref = sprintf('IC-%s-%s-%04d', $type === 'quote' ? 'ENQ' : 'MSG', $year, $num);

// Save files
if ($pending) {
    $dir = "$priv/uploads/$ref";
    @mkdir($dir, 0750, true);
    foreach ($pending as $k => [$tmp, $x, $orig]) {
        $dest = $dir . '/' . bin2hex(random_bytes(8)) . '.' . $x;
        if (move_uploaded_file($tmp, $dest)) { $saved[] = ['file' => basename($dest), 'original' => $orig]; }
    }
}

$record = ['reference' => $ref, 'type' => $type, 'received' => date('c'), 'fields' => $f, 'files' => $saved, 'status' => 'New'];
if (@file_put_contents("$priv/enquiries/$ref.json", json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX) === false) {
    logerr($priv, "cannot save $ref");
    out(500, ['ok' => false, 'message' => 'The form could not be saved. Please call or email us.']);
}
file_put_contents($rk, (string)($count + 1), LOCK_EX);

// Emails
$domain = preg_replace('/^www\./', '', preg_replace('/:\d+$/', '', $host));
$from = $cfg['from_email'] !== '' ? $cfg['from_email'] : 'noreply@' . $domain;
$lines = [];
foreach ($f as $k => $v) { $lines[] = ucfirst($k) . ': ' . $v; }
$body = "New " . ($type === 'quote' ? 'quote request' : 'message') . " $ref\n\n" . implode("\n", $lines) . "\n\nFiles saved on the server: " . count($saved) . "\n";
$hdr = "From: {$cfg['company']} <$from>\r\nReply-To: {$f['email']}\r\nContent-Type: text/plain; charset=UTF-8\r\nX-Mailer: PHP\r\n";
$subj = '=?UTF-8?B?' . base64_encode("[IRONCREST] New " . ($type === 'quote' ? 'quote request ' : 'message ') . $ref) . '?=';
if (!@mail($cfg['to_email'], $subj, $body, $hdr)) { logerr($priv, "mail to staff failed for $ref"); }
if (!empty($cfg['send_ack'])) {
    $ack = "Dear {$f['name']},\n\nThank you for contacting {$cfg['company']}. We have received your " . ($type === 'quote' ? 'quote request' : 'message') . " and your reference is $ref.\n\nWe will respond using the details you gave.\n\n{$cfg['company']}\n";
    $h2 = "From: {$cfg['company']} <$from>\r\nContent-Type: text/plain; charset=UTF-8\r\n";
    @mail($f['email'], '=?UTF-8?B?' . base64_encode("We received your enquiry $ref") . '?=', $ack, $h2);
}
out(200, ['ok' => true, 'reference' => $ref]);
