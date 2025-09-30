<?php
require_once 'config.php';
$pdo = getDbConnection();

// 委員会一覧取得
$committees = $pdo->query("SELECT * FROM committees ORDER BY id")->fetchAll();

// 選択された委員会
$selected_committee_id = isset($_GET['committee']) ? intval($_GET['committee']) : null;

// 議事録取得
$minutes = [];
if ($selected_committee_id) {
    $stmt = $pdo->prepare("
        SELECT m.*, c.name as committee_name, c.color 
        FROM minutes m 
        JOIN committees c ON m.committee_id = c.id 
        WHERE m.committee_id = ? 
        ORDER BY m.meeting_date DESC, m.uploaded_at DESC
    ");
    $stmt->execute([$selected_committee_id]);
    $minutes = $stmt->fetchAll();
}

// 月別グループ化
$minutes_by_month = [];
foreach ($minutes as $minute) {
    $month_key = date('Y年n月', strtotime($minute['meeting_date']));
    $minutes_by_month[$month_key][] = $minute;
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>委員会議事録管理システム</title>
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
            max-width: 1200px;
            margin: 0 auto;
        }

        header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            margin-bottom: 30px;
        }

        h1 {
            color: #333;
            font-size: 2em;
            margin-bottom: 10px;
        }

        .subtitle {
            color: #666;
            font-size: 1.1em;
        }

        .committee-tabs {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 30px;
        }

        .committee-tab {
            flex: 1;
            min-width: 180px;
            padding: 20px;
            background: white;
            border-radius: 12px;
            text-decoration: none;
            color: #333;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            border-left: 5px solid;
            position: relative;
            overflow: hidden;
        }

        .committee-tab:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }

        .committee-tab.active {
            background: linear-gradient(135deg, rgba(102,126,234,0.1), rgba(118,75,162,0.1));
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }

        .committee-tab h3 {
            font-size: 1.1em;
            margin-bottom: 5px;
        }

        .committee-tab .count {
            color: #666;
            font-size: 0.9em;
        }

        .upload-section {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .upload-btn {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            transition: all 0.3s ease;
        }

        .upload-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102,126,234,0.4);
        }

        .minutes-section {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .month-group {
            margin-bottom: 30px;
        }

        .month-header {
            font-size: 1.3em;
            color: #667eea;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
        }

        .minute-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
            transition: all 0.3s ease;
        }

        .minute-card:hover {
            background: #e9ecef;
            transform: translateX(5px);
        }

        .minute-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .minute-title {
            font-size: 1.2em;
            font-weight: bold;
            color: #333;
        }

        .minute-date {
            color: #666;
            font-size: 0.9em;
        }

        .minute-info {
            display: flex;
            gap: 20px;
            color: #666;
            font-size: 0.9em;
            margin-bottom: 15px;
        }

        .download-btn {
            display: inline-block;
            padding: 8px 20px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 0.9em;
            transition: all 0.3s ease;
        }

        .download-btn:hover {
            background: #764ba2;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .empty-state svg {
            width: 100px;
            height: 100px;
            margin-bottom: 20px;
            opacity: 0.3;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        @media (max-width: 768px) {
            .committee-tabs {
                flex-direction: column;
            }
            
            .minute-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>📋 委員会議事録管理システム</h1>
            <p class="subtitle">各委員会の議事録を一元管理</p>
        </header>

        <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            ✓ 議事録をアップロードしました
        </div>
        <?php endif; ?>

        <div class="committee-tabs">
            <?php foreach ($committees as $committee): ?>
                <?php
                $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM minutes WHERE committee_id = ?");
                $stmt->execute([$committee['id']]);
                $count = $stmt->fetch()['cnt'];
                ?>
                <a href="?committee=<?= $committee['id'] ?>" 
                   class="committee-tab <?= $selected_committee_id == $committee['id'] ? 'active' : '' ?>"
                   style="border-left-color: <?= htmlspecialchars($committee['color']) ?>">
                    <h3><?= htmlspecialchars($committee['name']) ?></h3>
                    <p class="count">議事録: <?= $count ?>件</p>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($selected_committee_id): ?>
            <div class="upload-section">
                <a href="upload.php?committee=<?= $selected_committee_id ?>" class="upload-btn">
                    ➕ 議事録をアップロード
                </a>
            </div>

            <div class="minutes-section">
                <?php if (empty($minutes_by_month)): ?>
                    <div class="empty-state">
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/>
                        </svg>
                        <h3>議事録がありません</h3>
                        <p>まだ議事録が登録されていません。<br>上部のボタンから議事録をアップロードしてください。</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($minutes_by_month as $month => $month_minutes): ?>
                        <div class="month-group">
                            <h2 class="month-header"><?= htmlspecialchars($month) ?></h2>
                            <?php foreach ($month_minutes as $minute): ?>
                                <div class="minute-card">
                                    <div class="minute-header">
                                        <div class="minute-title">
                                            <?= htmlspecialchars($minute['title']) ?>
                                        </div>
                                        <div class="minute-date">
                                            <?= date('Y年n月j日', strtotime($minute['meeting_date'])) ?>
                                        </div>
                                    </div>
                                    <div class="minute-info">
                                        <span>📎 <?= htmlspecialchars($minute['file_name']) ?></span>
                                        <span>📊 <?= number_format($minute['file_size'] / 1024, 1) ?> KB</span>
                                        <span>👤 <?= htmlspecialchars($minute['uploaded_by']) ?></span>
                                    </div>
                                    <a href="download.php?id=<?= $minute['id'] ?>" class="download-btn">
                                        ⬇️ ダウンロード
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="minutes-section">
                <div class="empty-state">
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <path d="M20 6h-2.18c.11-.31.18-.65.18-1 0-1.66-1.34-3-3-3-1.05 0-1.96.54-2.5 1.35l-.5.67-.5-.68C10.96 2.54 10.05 2 9 2 7.34 2 6 3.34 6 5c0 .35.07.69.18 1H4c-1.11 0-1.99.89-1.99 2L2 19c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V8c0-1.11-.89-2-2-2zm-5-2c.55 0 1 .45 1 1s-.45 1-1 1-1-.45-1-1 .45-1 1-1zM9 4c.55 0 1 .45 1 1s-.45 1-1 1-1-.45-1-1 .45-1 1-1zm11 15H4v-2h16v2zm0-5H4V8h5.08L7 10.83 8.62 12 11 8.76l1-1.36 1 1.36L15.38 12 17 10.83 14.92 8H20v6z"/>
                    </svg>
                    <h3>委員会を選択してください</h3>
                    <p>上部のタブから委員会を選択すると、<br>その委員会の議事録が表示されます。</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>