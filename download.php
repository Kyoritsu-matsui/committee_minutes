<?php
require_once 'config.php';
$pdo = getDbConnection();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// 議事録情報取得
$stmt = $pdo->prepare("SELECT * FROM minutes WHERE id = ?");
$stmt->execute([$id]);
$minute = $stmt->fetch();

if (!$minute) {
    die('議事録が見つかりません');
}

$file_path = UPLOAD_DIR . $minute['file_path'];

if (!file_exists($file_path)) {
    die('ファイルが見つかりません');
}

// MIMEタイプ判定
$extension = strtolower(pathinfo($minute['file_name'], PATHINFO_EXTENSION));
$mime_types = [
    'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'xls' => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'ppt' => 'application/vnd.ms-powerpoint',
    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation'
];

$mime_type = $mime_types[$extension] ?? 'application/octet-stream';

// ダウンロード
header('Content-Type: ' . $mime_type);
header('Content-Disposition: attachment; filename="' . $minute['file_name'] . '"');
header('Content-Length: ' . filesize($file_path));
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: public');

readfile($file_path);
exit;
?>