<?php
require_once 'config.php';
$pdo = getDbConnection();

$committee_id = isset($_GET['committee']) ? intval($_GET['committee']) : 0;

// 委員会情報取得
$stmt = $pdo->prepare("SELECT * FROM committees WHERE id = ?");
$stmt->execute([$committee_id]);
$committee = $stmt->fetch();

if (!$committee) {
    header('Location: index.php');
    exit;
}

$errors = [];
$success = false;

// フォーム送信処理
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $meeting_date = $_POST['meeting_date'] ?? '';
    $uploaded_by = trim($_POST['uploaded_by'] ?? '');

    // バリデーション
    if (empty($title)) {
        $errors[] = 'タイトルを入力してください';
    }
    if (empty($meeting_date)) {
        $errors[] = '会議日を選択してください';
    }
    if (empty($uploaded_by)) {
        $errors[] = '登録者名を入力してください';
    }
    if (!isset($_FILES['file']) || $_FILES['file']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'ファイルを選択してください';
    }

    // ファイルチェック
    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['file'];
        
        if ($file['size'] > MAX_FILE_SIZE) {
            $errors[] = 'ファイルサイズは10MB以下にしてください';
        }

        $allowed_extensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($file_extension, $allowed_extensions)) {
            $errors[] = '許可されていないファイル形式です（PDF, Word, Excel, PowerPointのみ）';
        }
    }

    // エラーがなければ保存
    if (empty($errors)) {
        $file = $_FILES['file'];
        $original_name = $file['name'];
        $file_size = $file['size'];
        
        // ファイル名生成（重複防止）
        $unique_name = date('YmdHis') . '_' . uniqid() . '.' . $file_extension;
        $file_path = UPLOAD_DIR . $unique_name;

        if (move_uploaded_file($file['tmp_name'], $file_path)) {
            // データベースに保存
            $stmt = $pdo->prepare("
                INSERT INTO minutes (committee_id, title, meeting_date, file_path, file_name, file_size, uploaded_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $committee_id,
                $title,
                $meeting_date,
                $unique_name,
                $original_name,
                $file_size,
                $uploaded_by
            ]);

            header('Location: index.php?committee=' . $committee_id . '&success=1');
            exit;
        } else {
            $errors[] = 'ファイルのアップロードに失敗しました';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>議事録アップロード - <?= htmlspecialchars($committee['name']) ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
        }

        .back-link {
            display: inline-block;
            color: white;
            text-decoration: none;
            margin-bottom: 20px;
            padding: 10px 20px;
            background: rgba(255,255,255,0.2);
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .back-link:hover {
            background: rgba(255,255,255,0.3);
        }

        .upload-card {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .header {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 3px solid #667eea;
        }

        h1 {
            color: #333;
            font-size: 2em;
            margin-bottom: 10px;
        }

        .committee-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: bold;
            color: white;
        }

        .form-group {
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: bold;
        }

        .required {
            color: #EF4444;
            margin-left: 4px;
        }

        input[type="text"],
        input[type="date"],
        input[type="file"] {
            width: 100%;
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 1em;
            transition: all 0.3s ease;
        }

        input[type="text"]:focus,
        input[type="date"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }

        .file-upload-area {
            border: 2px dashed #d1d5db;
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            background: #f9fafb;
            transition: all 0.3s ease;
        }

        .file-upload-area:hover {
            border-color: #667eea;
            background: #f3f4f6;
        }

        .file-upload-area svg {
            width: 64px;
            height: 64px;
            margin-bottom: 15px;
            color: #9ca3af;
        }

        .file-info {
            margin-top: 15px;
            padding: 15px;
            background: #e0e7ff;
            border-radius: 8px;
            color: #4338ca;
        }

        .help-text {
            font-size: 0.9em;
            color: #666;
            margin-top: 5px;
        }

        .error-messages {
            background: #fee2e2;
            border-left: 4px solid #ef4444;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .error-messages ul {
            list-style: none;
        }

        .error-messages li {
            color: #991b1b;
            margin-bottom: 5px;
        }

        .error-messages li:before {
            content: "⚠️ ";
            margin-right: 8px;
        }

        .button-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        .btn {
            flex: 1;
            padding: 15px;
            border: none;
            border-radius: 8px;
            font-size: 1em;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.4);
        }

        .btn-secondary {
            background: #e5e7eb;
            color: #333;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-secondary:hover {
            background: #d1d5db;
        }

        @media (max-width: 768px) {
            .button-group {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php?committee=<?= $committee_id ?>" class="back-link">
            ← 戻る
        </a>

        <div class="upload-card">
            <div class="header">
                <h1>📤 議事録アップロード</h1>
                <span class="committee-badge" style="background: <?= htmlspecialchars($committee['color']) ?>">
                    <?= htmlspecialchars($committee['name']) ?>
                </span>
            </div>

            <?php if (!empty($errors)): ?>
            <div class="error-messages">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>
                        議事録タイトル
                        <span class="required">*</span>
                    </label>
                    <input type="text" name="title" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" 
                           placeholder="例：第5回 感染対策委員会 議事録" required>
                </div>

                <div class="form-group">
                    <label>
                        会議日
                        <span class="required">*</span>
                    </label>
                    <input type="date" name="meeting_date" value="<?= htmlspecialchars($_POST['meeting_date'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>
                        登録者名
                        <span class="required">*</span>
                    </label>
                    <input type="text" name="uploaded_by" value="<?= htmlspecialchars($_POST['uploaded_by'] ?? '') ?>" 
                           placeholder="例：山田太郎" required>
                </div>

                <div class="form-group">
                    <label>
                        議事録ファイル
                        <span class="required">*</span>
                    </label>
                    <div class="file-upload-area">
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm4 18H6V4h7v5h5v11z"/>
                        </svg>
                        <p style="font-weight: bold; margin-bottom: 5px;">ファイルを選択</p>
                        <input type="file" name="file" id="file" required onchange="updateFileName(this)">
                        <div id="file-info" class="file-info" style="display: none;"></div>
                    </div>
                    <p class="help-text">
                        対応形式: PDF, Word, Excel, PowerPoint（最大10MB）
                    </p>
                </div>

                <div class="button-group">
                    <button type="submit" class="btn btn-primary">
                        ✓ アップロード
                    </button>
                    <a href="index.php?committee=<?= $committee_id ?>" class="btn btn-secondary">
                        キャンセル
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        function updateFileName(input) {
            const fileInfo = document.getElementById('file-info');
            if (input.files && input.files[0]) {
                const file = input.files[0];
                const size = (file.size / 1024).toFixed(1);
                fileInfo.innerHTML = `<strong>選択されたファイル:</strong> ${file.name} (${size} KB)`;
                fileInfo.style.display = 'block';
            } else {
                fileInfo.style.display = 'none';
            }
        }
    </script>
</body>
</html