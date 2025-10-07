<?php
// エラー表示設定
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// セッション開始
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ログイン確認
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// DB接続


$message = "";
$message_type = ""; // 'success' or 'error'

try {
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (PDOException $e) {
    die("DB接続エラー: " . $e->getMessage());
}

$user_id = $_SESSION['user_id'];

// 感謝日記の保存処理
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'save_gratitude') {
    $entry_date = trim($_POST['entry_date'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $emotion_color = trim($_POST['emotion_color'] ?? '#fef7cd');
    $emotion_name = trim($_POST['emotion_name'] ?? '穏やか');

    if (empty($entry_date) || empty($content)) {
        $message = "日付と感謝の内容を入力してください。";
        $message_type = "error";
    } else {
        try {
            // 既存のエントリーがあるかチェック（同じ日付で重複投稿を防ぐ）
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM sns_gratitude_entries WHERE user_id = :user_id AND entry_date = :entry_date");
            $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->bindValue(':entry_date', $entry_date, PDO::PARAM_STR);
            $stmt->execute();
            $count = $stmt->fetchColumn();

            if ($count > 0) {
                $stmt = $pdo->prepare("UPDATE sns_gratitude_entries SET content = :content, emotion_color = :emotion_color, emotion_name = :emotion_name, updated_at = NOW() WHERE user_id = :user_id AND entry_date = :entry_date");
                $stmt->bindValue(':content', $content, PDO::PARAM_STR);
                $stmt->bindValue(':emotion_color', $emotion_color, PDO::PARAM_STR);
                $stmt->bindValue(':emotion_name', $emotion_name, PDO::PARAM_STR);
                $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
                $stmt->bindValue(':entry_date', $entry_date, PDO::PARAM_STR);
                $stmt->execute();
                $message = "感謝日記を更新しました！";
                $message_type = "success";
            } else {
                $stmt = $pdo->prepare("INSERT INTO sns_gratitude_entries (user_id, entry_date, content, emotion_color, emotion_name) VALUES (:user_id, :entry_date, :content, :emotion_color, :emotion_name)");
                $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
                $stmt->bindValue(':entry_date', $entry_date, PDO::PARAM_STR);
                $stmt->bindValue(':content', $content, PDO::PARAM_STR);
                $stmt->bindValue(':emotion_color', $emotion_color, PDO::PARAM_STR);
                $stmt->bindValue(':emotion_name', $emotion_name, PDO::PARAM_STR);
                $stmt->execute();
                $message = "感謝日記が保存されました！";
                $message_type = "success";
            }
        } catch (PDOException $e) {
            $message = "感謝日記の保存中にエラーが発生しました: " . $e->getMessage();
            $message_type = "error";
        }
    }
    // リダイレクトしてPOSTリクエストをクリア
    header("Location: diary.php?message=" . urlencode($message) . "&type=" . $message_type);
    exit();
}

// 感謝日記の削除処理
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    try {
        $stmt = $pdo->prepare("DELETE FROM sns_gratitude_entries WHERE id = :id AND user_id = :user_id");
        $stmt->bindValue(':id', $delete_id, PDO::PARAM_INT);
        $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        if ($stmt->rowCount() > 0) {
            $message = "感謝日記を削除しました。";
            $message_type = "success";
        } else {
            $message = "感謝日記の削除に失敗しました。";
            $message_type = "error";
        }
    } catch (PDOException $e) {
        $message = "感謝日記の削除中にエラーが発生しました: " . $e->getMessage();
        $message_type = "error";
    }
    header("Location: diary.php?message=" . urlencode($message) . "&type=" . $message_type);
    exit();
}

// 感謝日記の一覧取得
$stmt = $pdo->prepare("SELECT * FROM sns_gratitude_entries WHERE user_id = :user_id ORDER BY entry_date DESC");
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$gratitude_entries = $stmt->fetchAll(PDO::FETCH_ASSOC);

// URLパラメータからのメッセージ取得
if (isset($_GET['message']) && isset($_GET['type'])) {
    $message = htmlspecialchars($_GET['message']);
    $message_type = htmlspecialchars($_GET['type']);
}
?>

<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>感謝日記 | ココベース</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            /* デフォルトテーマ */
            --bg-primary: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
            --bg-card: #ffffff;
            --text-primary: #1f2937;
            --text-secondary: #6b7280;
            --accent-primary: linear-gradient(45deg, #ff6b6b, #ffa726);
            --accent-secondary: linear-gradient(45deg, #f472b6, #fb923c);
            --border-color: #e5e7eb;
            --shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        /* ダークモード */
        [data-theme="dark"] {
            --bg-primary: linear-gradient(135deg, #1f2937 0%, #111827 100%);
            --bg-card: #374151;
            --text-primary: #f9fafb;
            --text-secondary: #d1d5db;
            --accent-primary: linear-gradient(45deg, #8b5cf6, #06b6d4);
            --accent-secondary: linear-gradient(45deg, #ec4899, #8b5cf6);
            --border-color: #4b5563;
            --shadow: 0 4px 15px rgba(0,0,0,0.3);
        }

        /* 春テーマ */
        [data-theme="spring"] {
            --bg-primary: linear-gradient(135deg, #fce7f3 0%, #fbcfe8 100%);
            --bg-card: #ffffff;
            --text-primary: #1f2937;
            --text-secondary: #6b7280;
            --accent-primary: linear-gradient(45deg, #f472b6, #ec4899);
            --accent-secondary: linear-gradient(45deg, #a78bfa, #f472b6);
            --border-color: #f3e8ff;
            --shadow: 0 4px 15px rgba(244, 114, 182, 0.2);
        }

        /* 夏テーマ */
        [data-theme="summer"] {
            --bg-primary: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            --bg-card: #ffffff;
            --text-primary: #1e40af;
            --text-secondary: #3730a3;
            --accent-primary: linear-gradient(45deg, #06b6d4, #0ea5e9);
            --accent-secondary: linear-gradient(45deg, #10b981, #06b6d4);
            --border-color: #dbeafe;
            --shadow: 0 4px 15px rgba(6, 182, 212, 0.2);
        }

        /* 秋テーマ */
        [data-theme="autumn"] {
            --bg-primary: linear-gradient(135deg, #fed7aa 0%, #fdba74 100%);
            --bg-card: #ffffff;
            --text-primary: #92400e;
            --text-secondary: #b45309;
            --accent-primary: linear-gradient(45deg, #f59e0b, #d97706);
            --accent-secondary: linear-gradient(45deg, #dc2626, #f59e0b);
            --border-color: #fed7aa;
            --shadow: 0 4px 15px rgba(245, 158, 11, 0.2);
        }

        /* 冬テーマ */
        [data-theme="winter"] {
            --bg-primary: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            --bg-card: #ffffff;
            --text-primary: #0c4a6e;
            --text-secondary: #0369a1;
            --accent-primary: linear-gradient(45deg, #0ea5e9, #0284c7);
            --accent-secondary: linear-gradient(45deg, #8b5cf6, #0ea5e9);
            --border-color: #e0f2fe;
            --shadow: 0 4px 15px rgba(14, 165, 233, 0.2);
        }

        body { 
            font-family: 'Noto Sans JP', sans-serif; 
            background: var(--bg-primary);
            color: var(--text-primary);
            min-height: 100vh;
            transition: all 0.3s ease;
            padding-bottom: 80px;
        }
        
        .card-shadow {
            box-shadow: var(--shadow);
            background: var(--bg-card);
            color: var(--text-primary);
        }
        
        .logo-text {
            background: var(--accent-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .diary-entry-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        
        .diary-entry-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .theme-selector {
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 1000;
        }

        .theme-button {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            border: 2px solid var(--border-color);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .theme-button:hover {
            transform: scale(1.1);
        }

        .theme-button.active {
            border: 3px solid var(--text-primary);
        }

        /* ナビゲーションバー */
        .navbar {
            background: var(--bg-card);
            box-shadow: var(--shadow);
            border-bottom: 1px solid var(--border-color);
        }

        .logo-icon {
            animation: heartbeat 2s ease-in-out infinite;
        }

        @keyframes heartbeat {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .emotion-diagnosis-modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .emotion-diagnosis-content {
            background: var(--bg-card);
            border-radius: 1rem;
            padding: 2rem;
            max-width: 500px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
        }

        .emotion-result {
            text-align: center;
            padding: 1rem;
            border-radius: 0.5rem;
            margin: 1rem 0;
        }

        .emotion-color-preview {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            margin: 0 auto 1rem;
            border: 3px solid white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }

        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: var(--bg-card);
            box-shadow: 0 -4px 15px rgba(0,0,0,0.1);
            border-top: 1px solid var(--border-color);
            z-index: 1000;
            transition: opacity 0.3s ease;
        }

        .bottom-nav.scrolling {
            opacity: 0.85;
        }

        .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 0.75rem;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .nav-item:hover {
            transform: translateY(-2px);
        }

        .nav-item.active {
            color: var(--accent-primary);
        }

        .nav-icon {
            width: 24px;
            height: 24px;
            margin-bottom: 0.25rem;
        }

        .nav-label {
            font-size: 0.75rem;
            font-weight: 500;
        }

        .fab {
            position: fixed;
            bottom: 90px;
            right: 20px;
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: var(--accent-primary);
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            z-index: 999;
        }

        .fab:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 20px rgba(0,0,0,0.4);
        }

        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 1001; /* 投稿モーダルのz-index */
            padding: 1rem;
        }

        .modal-overlay.active {
            display: flex;
        }

        .modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 2000; /* 感情診断モーダルのz-index */
        }

        .modal-content {
            background: var(--bg-card);
            border-radius: 1.5rem;
            padding: 1.5rem;
            max-width: 600px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: var(--shadow);
        }

        .logo-link {
            cursor: pointer;
            transition: transform 0.3s ease;
        }

        .logo-link:hover {
            transform: scale(1.05);
        }
    </style>
</head>
<body>
    <div class="min-h-screen">
        <div class="max-w-4xl mx-auto">
            <!-- 簡単なヘッダー -->
            <header class="fixed top-0 left-0 right-0 z-50 card-shadow">
                <div class="max-w-4xl mx-auto px-4 py-3 flex items-center justify-between">
                    <a href="home.php" class="flex items-center space-x-3 logo-link">
                        <div class="inline-flex items-center justify-center w-10 h-10 rounded-xl logo-icon relative" style="background: var(--accent-primary);">
                            <svg class="w-5 h-5 text-white absolute" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/>
                            </svg>
                            <svg class="w-3 h-3 text-white absolute top-0.5 right-0.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"></path>
                            </svg>
                        </div>
                        <div class="text-xl font-bold logo-text">ココベース</div>
                    </a>
                    <a href="logout.php" class="text-sm text-red-500 hover:text-red-700 transition-colors">ログアウト</a>
                </div>
            </header>
            <div class="mt-16"></div> <!-- ヘッダー分の余白を確保 -->

            <!-- テーマセレクター -->
            <div class="theme-selector">
                <div class="flex flex-col space-y-2">
                    <button class="theme-button" data-theme="default" style="background: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);" title="デフォルト"></button>
                    <button class="theme-button" data-theme="dark" style="background: linear-gradient(135deg, #1f2937 0%, #111827 100%);" title="ダークモード"></button>
                    <button class="theme-button" data-theme="spring" style="background: linear-gradient(135deg, #fce7f3 0%, #fbcfe8 100%);" title="春テーマ"></button>
                    <button class="theme-button" data-theme="summer" style="background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);" title="夏テーマ"></button>
                    <button class="theme-button" data-theme="autumn" style="background: linear-gradient(135deg, #fed7aa 0%, #fdba74 100%);" title="秋テーマ"></button>
                    <button class="theme-button" data-theme="winter" style="background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);" title="冬テーマ"></button>
                </div>
            </div>

            <div class="p-4 md:p-6">
                <!-- ヘッダー -->
                <div class="card-shadow rounded-2xl p-6 mb-6 text-center">
                    <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl mb-4" style="background: var(--accent-primary); opacity: 0.8;">
                        <svg class="w-8 h-8 text-white" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M19 4H5a2 2 0 00-2 2v12a2 2 0 002 2h14a2 2 0 002-2V6a2 2 0 00-2-2zm-7 0c.55 0 1 .45 1 1s-.45 1-1 1-1-.45-1-1 .45-1 1-1zm2 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z"/>
                        </svg>
                    </div>
                    <h1 class="text-2xl font-bold logo-text mb-2">感謝日記</h1>
                    <p class="text-sm" style="color: var(--text-secondary);">今日あった感謝したいことを記録しましょう。</p>
                </div>

                <?php if ($message): ?>
                    <div class="p-4 rounded-lg mb-6 
                        <?= $message_type === 'success' ? 'bg-green-50 border-l-4 border-green-400 text-green-700' : 'bg-red-50 border-l-4 border-red-400 text-red-700' ?>">
                        <p class="text-sm"><?= htmlspecialchars($message) ?></p>
                    </div>
                <?php endif; ?>

                <!-- 感謝日記一覧 -->
                <div class="card-shadow rounded-2xl p-6">
                    <h2 class="text-lg font-semibold mb-4 flex items-center">
                        <svg class="w-5 h-5 mr-2" style="color: var(--text-secondary);" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M12 4v16m8-8H4"></path>
                        </svg>
                        あなたの感謝の記録
                    </h2>
                    
                    <?php if (!empty($gratitude_entries)): ?>
                        <div class="space-y-4">
                            <?php foreach ($gratitude_entries as $entry): ?>
                                <div class="diary-entry-card p-4 rounded-xl border-l-4" style="background: var(--bg-card); border-left-color: <?= htmlspecialchars($entry['emotion_color'] ?? '#10b981'); ?>;">
                                    <div class="flex justify-between items-center mb-2">
                                        <div class="flex items-center space-x-3">
                                            <p class="font-medium" style="color: var(--text-primary);">
                                                <?= date('Y年m月d日', strtotime($entry['entry_date'])); ?>
                                            </p>
                                            <div class="flex items-center space-x-2">
                                                <div class="w-4 h-4 rounded-full border border-white shadow-sm" style="background-color: <?= htmlspecialchars($entry['emotion_color'] ?? '#10b981'); ?>;"></div>
                                                <span class="text-sm" style="color: var(--text-secondary);"><?= htmlspecialchars($entry['emotion_name'] ?? '感謝'); ?></span>
                                            </div>
                                        </div>
                                        <div class="flex gap-2">
                                            <!-- 編集機能は今回は省略。必要であれば追加可能 -->
                                            <a href="diary.php?delete_id=<?= $entry['id']; ?>" 
                                               class="text-red-500 hover:text-red-700 text-sm"
                                               onclick="return confirm('この感謝日記を削除しますか？');">
                                                削除
                                            </a>
                                        </div>
                                    </div>
                                    <p class="leading-relaxed" style="color: var(--text-primary);"><?= nl2br(htmlspecialchars($entry['content'])); ?></p>
                                    <p class="text-xs text-right mt-2" style="color: var(--text-secondary);">
                                        記録日: <?= date('Y年m月d日 H:i', strtotime($entry['created_at'])); ?>
                                    </p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-8">
                            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl mb-4" style="background: var(--accent-secondary); opacity: 0.6;">
                                <svg class="w-8 h-8 text-white" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z"></path>
                                </svg>
                            </div>
                            <h3 class="text-lg font-semibold mb-2" style="color: var(--text-primary);">まだ感謝日記がありません</h3>
                            <p class="text-sm" style="color: var(--text-secondary);">最初の感謝を記録してみましょう。</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- 感情診断モーダル -->
    <div id="emotionModal" class="modal" style="z-index: 2000;">
        <div class="modal-content">
            <!-- home.phpの感情診断機能に統一 -->
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-lg font-semibold flex items-center">
                    <svg class="w-5 h-5 mr-2" style="color: var(--text-secondary);" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z"></path>
                    </svg>
                    今の気持ちを教えてください
                </h2>
                <button onclick="document.getElementById('emotionModal').style.display = 'none';" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 011.414 1.414L11.414 10l-4.293 4.293a1 1 0 01-1.414 1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                    </svg>
                </button>
            </div>
            
            <div id="question-container">
                <!-- 質問がここに表示されます -->
            </div>
            
            <div id="result-container" class="hidden">
                <div class="text-center">
                    <div id="result-color" class="w-20 h-20 rounded-full mx-auto mb-4 border-4 border-white shadow-lg"></div>
                    <h4 class="text-lg font-bold mb-2" style="color: var(--text-primary);" id="result-title"></h4>
                    <p class="text-sm mb-4" style="color: var(--text-secondary);" id="result-description"></p>
                    <div class="flex space-x-2">
                        <button onclick="applyEmotionColor()" class="flex-1 text-white px-4 py-2 rounded-lg font-medium transition-all" style="background: var(--accent-primary);">
                            この色を使う
                        </button>
                        <button onclick="restartDiagnosis()" class="flex-1 bg-gray-400 hover:bg-gray-500 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                            やり直す
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- フローティングアクションボタン -->
    <button class="fab" onclick="openGratitudeModal()">
        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
        </svg>
    </button>

    <!-- 感謝日記モーダル -->
    <div id="gratitudeModal" class="modal-overlay">
        <div class="modal-content">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-lg font-semibold flex items-center">
                    <svg class="w-5 h-5 mr-2" style="color: var(--text-secondary);" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z"></path>
                    </svg>
                    新しい感謝を記録
                </h2>
                <button onclick="closeGratitudeModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 011.414 1.414L11.414 10l-4.293 4.293a1 1 0 01-1.414 1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                    </svg>
                </button>
            </div>
            <form action="" method="POST" class="space-y-4" id="gratitudeForm">
                <input type="hidden" name="action" value="save_gratitude">
                <input type="hidden" name="emotion_color" id="emotionColor" value="#fef7cd">
                <input type="hidden" name="emotion_name" id="emotionName" value="穏やか">
                
                <div>
                    <label for="entry_date" class="block text-sm font-medium mb-2" style="color: var(--text-primary);">日付</label>
                    <input type="date" name="entry_date" id="entry_date" 
                           value="<?= date('Y-m-d'); ?>" 
                           class="w-full p-3 border-2 rounded-xl focus:outline-none transition-colors" 
                           style="border-color: var(--border-color); background: var(--bg-card); color: var(--text-primary);"
                           required>
                </div>
                
                <div>
                    <label for="content" class="block text-sm font-medium mb-2" style="color: var(--text-primary);">感謝の内容</label>
                    <textarea name="content" id="content" placeholder="今日感謝したことをここに書いてください..." 
                              class="w-full p-4 border-2 rounded-xl focus:outline-none transition-colors resize-none" 
                              style="border-color: var(--border-color); background: var(--bg-card); color: var(--text-primary);"
                              rows="5" required></textarea>
                </div>
                
                <div class="flex items-center space-x-3 p-3 border-2 rounded-xl mb-4" style="border-color: var(--border-color); background: var(--bg-card);">
                    <div id="currentEmotionColor" class="w-8 h-8 rounded-full border-2 border-white shadow-md" style="background-color: #fef7cd;"></div>
                    <span id="currentEmotionName" style="color: var(--text-primary);">穏やか</span>
                    <button type="button" id="emotionDiagnosisBtn" class="ml-auto px-4 py-2 text-sm rounded-lg text-white transition-all hover:scale-105" style="background: var(--accent-primary);">
                        感情診断
                    </button>
                </div>
                
                <button type="submit" class="w-full text-white p-3 rounded-xl font-medium transition-all transform hover:scale-105" style="background: var(--accent-primary);">
                    保存する
                </button>
            </form>
        </div>
    </div>

    <!-- ボトムナビゲーション -->
    <nav class="bottom-nav" id="bottomNav">
        <div class="max-w-4xl mx-auto flex justify-around">
            <a href="home.php" class="nav-item">
                <svg class="nav-icon" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/>
                </svg>
                <span class="nav-label">ホーム</span>
            </a>
            <a href="home.php?search=1" class="nav-item">
                <svg class="nav-icon" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M15.5 14h-.79l-.28-.27A6.471 6.471 0 0016 9.5 6.5 6.5 0 109.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/>
                </svg>
                <span class="nav-label">検索</span>
            </a>
            <a href="groups.php" class="nav-item">
                <svg class="nav-icon" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
                </svg>
                <span class="nav-label">グループ</span>
            </a>
            <a href="diary.php" class="nav-item active" style="color: rgba(255, 107, 107, 1);">
                <svg class="nav-icon" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M19 3h-4.18C14.4 1.84 13.3 1 12 1c-1.3 0-2.4.84-2.82 2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 0c.55 0 1 .45 1 1s-.45 1-1 1-1-.45-1-1 .45-1 1-1zm2 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z"/>
                </svg>
                <span class="nav-label">感謝日記</span>
            </a>
            <a href="profile.php" class="nav-item">
                <svg class="nav-icon" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                </svg>
                <span class="nav-label">マイページ</span>
            </a>
        </div>
    </nav>

    <script>
        // テーマ切り替え機能
        document.addEventListener('DOMContentLoaded', function() {
            const themeButtons = document.querySelectorAll('.theme-button');
            const body = document.body;
            
            // 保存されたテーマを読み込み
            const savedTheme = localStorage.getItem('theme') || 'default';
            body.setAttribute('data-theme', savedTheme);
            
            // アクティブなテーマボタンを設定
            themeButtons.forEach(button => {
                if (button.getAttribute('data-theme') === savedTheme) {
                    button.classList.add('active');
                }
                
                button.addEventListener('click', function() {
                    const theme = this.getAttribute('data-theme');
                    body.setAttribute('data-theme', theme);
                    localStorage.setItem('theme', theme);
                    
                    // アクティブ状態を更新
                    themeButtons.forEach(btn => btn.classList.remove('active'));
                    this.classList.add('active');
                });
            });
        });

        // 感情診断機能
        const emotionQuestions = [
            {
                question: "今日の気分はどうですか？",
                options: [
                    { text: "とても良い", score: { joy: 3, energy: 3 } },
                    { text: "まあまあ良い", score: { joy: 2, calm: 1 } },
                    { text: "普通", score: { calm: 2 } },
                    { text: "少し疲れている", score: { tired: 2, calm: 1 } },
                    { text: "とても疲れている", score: { tired: 3, sad: 1 } }
                ]
            },
            {
                question: "今一番感じている感情は？",
                options: [
                    { text: "喜び・幸せ", score: { joy: 3 } },
                    { text: "安らぎ・平穏", score: { calm: 3 } },
                    { text: "興奮・ワクワク", score: { energy: 3 } },
                    { text: "不安・心配", score: { anxious: 2, sad: 1 } },
                    { text: "悲しみ・寂しさ", score: { sad: 3 } }
                ]
            },
            {
                question: "今日のエネルギーレベルは？",
                options: [
                    { text: "とても元気", score: { energy: 3, joy: 1 } },
                    { text: "普通に元気", score: { energy: 2 } },
                    { text: "落ち着いている", score: { calm: 2 } },
                    { text: "少し疲れ気味", score: { tired: 2 } },
                    { text: "とても疲れている", score: { tired: 3, sad: 1 } }
                ]
            }
        ];

        const emotionColors = {
            joy: { color: "#FFD700", name: "喜びの黄金", description: "あなたの心は今、温かい喜びに満ちています。この黄金色は希望と幸せを表現しています。" },
            energy: { color: "#FF6B35", name: "活力のオレンジ", description: "エネルギッシュで前向きな気持ちが表れています。この色は情熱と活力を象徴しています。" },
            calm: { color: "#4ECDC4", name: "安らぎの青緑", description: "心が穏やかで平和な状態です。この色は安定と調和を表現しています。" },
            tired: { color: "#9B59B6", name: "休息の紫", description: "少し疲れを感じていますね。この紫色は休息と回復の時間を表しています。" },
            sad: { color: "#5DADE2", name: "癒しの青", description: "心に少し雲がかかっているようです。この青色は癒しと希望を運んでくれます。" },
            anxious: { color: "#F7DC6F", name: "希望の淡い黄", description: "不安な気持ちがありますが、この優しい黄色が安心感をもたらします。" }
        };

        let currentQuestion = 0;
        let emotionScores = { joy: 0, energy: 0, calm: 0, tired: 0, sad: 0, anxious: 0 };
        let selectedColor = "#fef7cd";
        let currentEmotionName = "穏やか";

        function startEmotionDiagnosis() {
            currentQuestion = 0;
            emotionScores = { joy: 0, energy: 0, calm: 0, tired: 0, sad: 0, anxious: 0 };
            document.getElementById('emotionModal').style.display = 'flex';
            document.getElementById('result-container').classList.add('hidden');
            showQuestion();
        }

        function showQuestion() {
            const question = emotionQuestions[currentQuestion];
            const container = document.getElementById('question-container');
            
            container.innerHTML = `
                <div class="mb-6">
                    <div class="flex justify-between items-center mb-4">
                        <span class="text-sm font-medium" style="color: var(--text-secondary);">質問 ${currentQuestion + 1} / ${emotionQuestions.length}</span>
                        <div class="w-24 bg-gray-200 rounded-full h-2">
                            <div class="h-2 rounded-full transition-all" style="background: var(--accent-primary); width: ${((currentQuestion + 1) / emotionQuestions.length) * 100}%"></div>
                        </div>
                    </div>
                    <h4 class="text-lg font-medium mb-4" style="color: var(--text-primary);">${question.question}</h4>
                    <div class="space-y-2">
                        ${question.options.map((option, index) => `
                            <button onclick="selectAnswer(${index})" class="w-full p-3 text-left rounded-lg border-2 transition-all hover:border-opacity-50" style="border-color: var(--border-color); background: var(--bg-card); color: var(--text-primary);">
                                ${option.text}
                            </button>
                        `).join('')}
                    </div>
                </div>
            `;
        }

        function selectAnswer(optionIndex) {
            const selectedOption = emotionQuestions[currentQuestion].options[optionIndex];
            
            for (const [emotion, score] of Object.entries(selectedOption.score)) {
                emotionScores[emotion] += score;
            }
            
            currentQuestion++;
            
            if (currentQuestion < emotionQuestions.length) {
                showQuestion();
            } else {
                showResult();
            }
        }

        function showResult() {
            let maxEmotion = 'calm';
            let maxScore = 0;
            
            for (const [emotion, score] of Object.entries(emotionScores)) {
                if (score > maxScore) {
                    maxScore = score;
                    maxEmotion = emotion;
                }
            }
            
            const result = emotionColors[maxEmotion];
            selectedColor = result.color;
            currentEmotionName = result.name;
            
            document.getElementById('question-container').innerHTML = '';
            document.getElementById('result-container').classList.remove('hidden');
            document.getElementById('result-color').style.backgroundColor = result.color;
            document.getElementById('result-title').textContent = result.name;
            document.getElementById('result-description').textContent = result.description;
        }

        function applyEmotionColor() {
            document.getElementById('emotionColor').value = selectedColor;
            document.getElementById('emotionName').value = currentEmotionName;
            document.getElementById('currentEmotionColor').style.backgroundColor = selectedColor;
            document.getElementById('currentEmotionName').textContent = currentEmotionName;
            document.getElementById('emotionModal').style.display = 'none';
        }

        function restartDiagnosis() {
            startEmotionDiagnosis();
        }

        // モーダル外クリックで閉じる
        document.getElementById('emotionModal').addEventListener('click', function(e) {
            if (e.target === this) {
                this.style.display = 'none';
            }
        });

        function openGratitudeModal() {
            document.getElementById('gratitudeModal').classList.add('active');
        }

        function closeGratitudeModal() {
            document.getElementById('gratitudeModal').classList.remove('active');
        }

        // モーダル外クリックで閉じる
        document.getElementById('gratitudeModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeGratitudeModal();
            }
        });

        // スクロール検出
        let lastScrollTop = 0;
        const bottomNav = document.getElementById('bottomNav');

        window.addEventListener('scroll', function() {
            const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
            
            if (scrollTop > lastScrollTop) {
                bottomNav.classList.add('scrolling');
            } else {
                bottomNav.classList.remove('scrolling');
            }
            
            lastScrollTop = scrollTop <= 0 ? 0 : scrollTop;
        });

        document.getElementById('emotionDiagnosisBtn').addEventListener('click', function() {
            startEmotionDiagnosis();
        });
    </script>
</body>
</html>
