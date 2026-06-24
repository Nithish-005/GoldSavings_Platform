<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/session.php';

Session::requireAdmin();

$doc_id = $_GET['id'] ?? 0;

if (!$doc_id) {
    http_response_code(400);
    die('Invalid request');
}

$stmt = $conn->prepare("SELECT * FROM dg_kyc_documents WHERE id = ?");
$stmt->execute([$doc_id]);
$doc = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$doc || !$doc['doc_file_path']) {
    http_response_code(404);
    die('Document not found');
}

$file_path = realpath(__DIR__ . '/../' . $doc['doc_file_path']);

if (!$file_path || !file_exists($file_path)) {
    http_response_code(404);
    die('File not found');
}

$allowed_dir = realpath(__DIR__ . '/../uploads/dg_kyc');
if (strpos($file_path, $allowed_dir) !== 0) {
    http_response_code(403);
    die('Access denied');
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $file_path);
finfo_close($finfo);

header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="' . basename($doc['doc_file_path']) . '"');
header('Content-Length: ' . filesize($file_path));
readfile($file_path);
exit;