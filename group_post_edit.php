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
$group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;

if ($group_id === 0) {
    header("Location: groups.php?message=" . urlencode("グループが指定されていません。") . "&type=error");
    exit();
}

// グループ情報を取得
$stmt = $pdo->prepare("SELECT sg.*, su.username as creator_username
                       FROM sns_groups sg
                       JOIN sns_users su ON sg.creator_id = su.id
                       WHERE sg.id = :group_id");
$stmt->bindValue(':group_id', $group_id, PDO::PARAM_INT);
$stmt->execute();
$group = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$group) {
    header("Location: groups.php?message=" . urlencode("指定されたグループが見つかりません。") . "&type=error");
    exit();
}

// ユーザーがグループのメンバーであるかチェック
$stmt = $pdo->prepare("SELECT COUNT(*) FROM sns_group_members WHERE group_id = :group_id AND user_id = :user_id");
$stmt->bindValue(':group_id', $group_id, PDO::PARAM_INT);
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$is_member = $stmt->fetchColumn() > 0;

// 非公開グループの場合、メンバーでなければアクセス拒否
if ($group['is_private'] && !$is_member) {
    header("Location: groups.php?message=" . urlencode("このグループは非公開です。メンバーのみアクセスできます。") . "&type=error");
    exit();
}

// グループメンバーを取得
$stmt = $pdo->prepare("SELECT sgm.*, su.username
                       FROM sns_group_members sgm
                       JOIN sns_users su ON sgm.user_id = su.id
                       WHERE sgm.group_id = :group_id
                       ORDER BY sgm.joined_at ASC");
$stmt->bindValue(':group_id', $group_id, PDO::PARAM_INT);
$stmt->execute();
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

// グループ内の投稿を取得（コメント数も含む）
$sql = "SELECT p.*, u.username, 
        (SELECT COUNT(*) FROM sns_comments c WHERE c.post_id = p.id AND c.is_deleted = 0) as comment_count
        FROM sns_posts p 
        JOIN sns_users u ON p.user_id = u.id 
        WHERE p.group_id = :group_id AND p.is_deleted = 0
        ORDER BY p.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':group_id', $group_id, PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 各投稿のコメントを取得
$posts_with_comments = [];
foreach ($posts as $post) {
    $stmt = $pdo->prepare("SELECT c.*, u.username 
                           FROM sns_comments c 
                           JOIN sns_users u ON c.user_id = u.id 
                           WHERE c.post_id = :post_id AND c.is_deleted = 0 
                           ORDER BY c.created_at ASC");
    $stmt->bindValue(':post_id', $post['id'], PDO::PARAM_INT);
    $stmt->execute();
    $post['comments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $posts_with_comments[] = $post;
}
$posts = $posts_with_comments;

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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($group['name']); ?> | ココベース</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-primary: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
            --bg-card: #ffffff;
            --text-primary: #1f2937;
            --text-secondary: #6b7280;
            --accent-primary: linear-gradient(45deg, #ff6b6b, #ffa726);
            --accent-secondary: linear-gradient(45deg, #f472b6, #fb923c);
            --border-color: #e5e7eb;
            --shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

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
        
        .post-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        
        .post-card:hover {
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

        /* 新しいヘッダースタイル - 簡略化 */
        .header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: var(--bg-card);
            box-shadow: var(--shadow);
            padding: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo-icon {
            animation: heartbeat 2s ease-in-out infinite;
        }

        @keyframes heartbeat {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        /* 画面下部の固定フッターナビゲーション */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: var(--bg-card);
            box-shadow: 0 -4px 15px rgba(0,0,0,0.1);
            padding: 0.75rem 0;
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
            gap: 0.25rem;
            color: var(--text-secondary);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .nav-item:hover, .nav-item.active {
            color: var(--text-primary);
            transform: translateY(-2px);
        }

        .nav-item svg {
            width: 24px;
            height: 24px;
        }

        .nav-item span {
            font-size: 0.7rem;
        }

        /* 右下の投稿ボタン（FAB） */
        .fab {
            position: fixed;
            bottom: 90px;
            right: 20px;
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: var(--accent-primary);
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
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

        /* モーダルスタイル */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(5px);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: var(--bg-card);
            border-radius: 1.5rem;
            padding: 2rem;
            max-width: 600px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: var(--shadow);
        }

        .comment-section {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 12px;
            margin-top: 12px;
            padding: 12px;
        }

        .comment-item {
            background: rgba(255, 255, 255, 0.5);
            border-radius: 8px;
            padding: 8px 12px;
            margin-bottom: 8px;
            border-left: 3px solid var(--accent-secondary);
        }

        .comment-form {
            background: rgba(255, 255, 255, 0.4);
            border-radius: 8px;
            padding: 12px;
            margin-top: 8px;
        }

        .comment-toggle {
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .comment-toggle:hover {
            transform: scale(1.05);
        }

        /* 感情診断モーダル */
        #emotion-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(5px);
            z-index: 3000;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        #emotion-modal.active {
            display: flex;
        }

        #emotion-modal .card-shadow {
            background: var(--bg-card);
            border-radius: 1.5rem;
            padding: 2rem;
            max-width: 600px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: var(--shadow);
        }
    </style>
</head>
<body>
    <!-- 簡略化されたヘッダー -->
    <div class="header">
        <a href="home.php" class="flex items-center space-x-3">
            <div class="inline-flex items-center justify-center w-10 h-10 rounded-xl logo-icon relative" style="background: var(--accent-primary);">
                <svg class="w-5 h-5 text-white absolute" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/>
                </svg>
                <svg class="w-3 h-3 text-white absolute top-0.5 right-0.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                </svg>
            </div>
            <div class="text-xl font-bold logo-text">ココベース</div>
        </a>
        <a href="logout.php" class="px-4 py-2 rounded-lg font-medium text-red-500 hover:bg-red-50 transition-colors">ログアウト</a>
    </div>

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

    <div class="min-h-screen">
        <div class="max-w-4xl mx-auto">
            <div class="mt-20"></div>

            <div class="p-4 md:p-6">
                <!-- グループヘッダー -->
                <div class="card-shadow rounded-2xl p-6 mb-6 text-center">
                    <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl mb-4" style="background: var(--accent-secondary); opacity: 0.8;">
                        <svg class="w-8 h-8 text-white" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2L2 7v10l10 5 10-5V7L12 2zm0 2.31L18.6 7 12 9.69 5.4 7 12 4.31zM4 9.5l8 4 8-4V17l-8 4-8-4V9.5z"/>
                        </svg>
                    </div>
                    <h1 class="text-2xl font-bold logo-text mb-2"><?= htmlspecialchars($group['name']); ?></h1>
                    <p class="text-sm" style="color: var(--text-secondary);"><?= nl2br(htmlspecialchars($group['description'])); ?></p>
                    <p class="text-xs mt-2" style="color: var(--text-secondary);">作成者: <?= htmlspecialchars($group['creator_username']); ?> | 作成日: <?= date('Y年m月d日', strtotime($group['created_at'])); ?></p>
                    <?php if ($group['is_private']): ?>
                        <span class="bg-gray-500 text-white text-xs px-2 py-1 rounded-full mt-2 inline-block">非公開グループ</span>
                    <?php else: ?>
                        <span class="bg-blue-500 text-white text-xs px-2 py-1 rounded-full mt-2 inline-block">公開グループ</span>
                    <?php endif; ?>
                </div>

                <?php if ($message): ?>
                    <div class="p-4 rounded-lg mb-6 
                        <?= $message_type === 'success' ? 'bg-green-50 border-l-4 border-green-400 text-green-700' : 'bg-red-50 border-l-4 border-red-400 text-red-700' ?>">
                        <p class="text-sm"><?= htmlspecialchars($message) ?></p>
                    </div>
                <?php endif; ?>

                <!-- グループメンバー一覧 -->
                <div class="card-shadow rounded-2xl p-6 mb-6">
                    <h2 class="text-lg font-semibold mb-4 flex items-center">
                        <svg class="w-5 h-5 mr-2" style="color: var(--text-secondary);" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"></path>
                        </svg>
                        メンバー (<?= count($members); ?>人)
                    </h2>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach ($members as $member): ?>
                            <span class="bg-gray-100 text-gray-800 text-sm px-3 py-1 rounded-full flex items-center">
                                <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"></path>
                                </svg>
                                <?= htmlspecialchars($member['username']); ?>
                                <?php if ($member['role'] === 'admin'): ?>
                                    <span class="ml-1 text-xs bg-blue-200 text-blue-800 px-1.5 py-0.5 rounded-full">管理者</span>
                                <?php endif; ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                    <div class="flex justify-end mt-4">
                        <?php if ($is_member): ?>
                            <?php if ($group['creator_id'] !== $user_id): ?>
                                <a href="groups.php?leave_group_id=<?= $group['id']; ?>" 
                                   class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-full text-sm transition-colors"
                                   onclick="return confirm('このグループから脱退しますか？');">
                                    グループを脱退する
                                </a>
                            <?php else: ?>
                                <span class="bg-gray-300 text-gray-700 px-4 py-2 rounded-full text-sm">あなたが作成したグループです</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php if ($group['is_private'] == 0): ?>
                                <a href="groups.php?join_group_id=<?= $group['id']; ?>" 
                                   class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-full text-sm transition-colors"
                                   onclick="return confirm('このグループに参加しますか？');">
                                    グループに参加する
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- グループ内投稿一覧 -->
                <div class="card-shadow rounded-2xl p-6">
                    <h2 class="text-lg font-semibold mb-4 flex items-center">
                        <svg class="w-5 h-5 mr-2" style="color: var(--text-secondary);" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        グループの投稿
                    </h2>
                    
                    <?php if (!empty($posts)): ?>
                        <div class="space-y-6">
                            <?php foreach ($posts as $post): ?>
                                <div class="post-card p-4 rounded-xl border-l-4 border-pink-300" style="background-color: <?= htmlspecialchars($post['color']); ?>;">
                                    <div class="flex items-center mb-2">
                                        <div class="w-8 h-8 rounded-full flex items-center justify-center mr-3" style="background: var(--accent-secondary);">
                                            <span class="text-white text-sm font-bold"><?= mb_substr(htmlspecialchars($post['username']), 0, 1); ?></span>
                                        </div>
                                        <div class="flex-1">
                                            <p class="font-medium" style="color: var(--text-primary);"><?= htmlspecialchars($post['username']); ?></p>
                                            <p class="text-xs" style="color: var(--text-secondary);"><?= date('Y年m月d日 H:i', strtotime($post['created_at'])); ?></p>
                                        </div>
                                    </div>
                                    <p class="leading-relaxed mb-3" style="color: var(--text-primary);"><?= nl2br(htmlspecialchars($post['content'])); ?></p>
                                    <?php if ($post['image_path']): ?>
                                        <img src="<?= htmlspecialchars($post['image_path']); ?>" class="rounded-lg max-h-60 object-cover mb-3">
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($post['tags'])): ?>
                                        <div class="mb-3">
                                            <?php 
                                            $tagList = explode(',', $post['tags']);
                                            foreach ($tagList as $tag): 
                                                $trimmed = trim($tag);
                                                if ($trimmed !== ''): ?>
                                                    <span class="inline-block bg-blue-100 text-blue-700 text-xs px-2 py-1 rounded-full mr-1 mb-1">
                                                       #<?= htmlspecialchars($trimmed); ?>
                                                    </span>
                                                <?php endif; 
                                            endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($post['user_id'] == $_SESSION['user_id']): ?>
                                        <div class="flex gap-2 justify-end mt-3">
                                            <a href="group_post_edit.php?post_id=<?= $post['id']; ?>&group_id=<?= $group['id']; ?>" 
                                               class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded-full text-sm transition-colors">
                                                編集
                                            </a>
                                            <a href="group_post_delete.php?post_id=<?= $post['id']; ?>&group_id=<?= $group['id']; ?>" 
                                               class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded-full text-sm transition-colors"
                                               onclick="return confirm('この投稿をゴミ箱に移動しますか？');">
                                                削除
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="comment-section">
                                        <div class="flex items-center justify-between mb-3">
                                            <button class="comment-toggle flex items-center space-x-2 text-sm font-medium" 
                                                    style="color: var(--text-primary);" 
                                                    onclick="toggleComments(<?= $post['id']; ?>)">
                                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                                                </svg>
                                                <span><?= $post['comment_count']; ?>件のコメント</span>
                                                <svg class="w-4 h-4 transform transition-transform" id="arrow-<?= $post['id']; ?>" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                                                </svg>
                                            </button>
                                        </div>

                                        <div id="comments-<?= $post['id']; ?>" class="hidden">
                                            <?php if (!empty($post['comments'])): ?>
                                                <div class="space-y-2 mb-3">
                                                    <?php foreach ($post['comments'] as $comment): ?>
                                                        <div class="comment-item">
                                                            <div class="flex items-center justify-between mb-1">
                                                                <div class="flex items-center space-x-2">
                                                                    <div class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold text-white" style="background: var(--accent-primary);">
                                                                        <?= mb_substr(htmlspecialchars($comment['username']), 0, 1); ?>
                                                                    </div>
                                                                    <span class="text-sm font-medium" style="color: var(--text-primary);"><?= htmlspecialchars($comment['username']); ?></span>
                                                                </div>
                                                                <div class="flex items-center space-x-2">
                                                                    <span class="text-xs" style="color: var(--text-secondary);"><?= date('m/d H:i', strtotime($comment['created_at'])); ?></span>
                                                                    <?php if ($comment['user_id'] == $_SESSION['user_id']): ?>
                                                                        <a href="comment_delete.php?comment_id=<?= $comment['id']; ?>&redirect_url=<?= urlencode($_SERVER['REQUEST_URI']); ?>" 
                                                                           class="text-red-500 hover:text-red-700 text-xs"
                                                                           onclick="return confirm('このコメントを削除しますか？');">削除</a>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </div>
                                                            <p class="text-sm leading-relaxed" style="color: var(--text-primary);"><?= nl2br(htmlspecialchars($comment['content'])); ?></p>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>

                                            <div class="comment-form">
                                                <form action="comment_insert.php" method="POST" class="flex gap-2">
                                                    <input type="hidden" name="post_id" value="<?= $post['id']; ?>">
                                                    <input type="hidden" name="redirect_url" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']); ?>">
                                                    <textarea name="content" placeholder="温かいコメントを残しませんか..." 
                                                              class="flex-1 p-2 border rounded-lg resize-none text-sm" 
                                                              style="border-color: var(--border-color); background: var(--bg-card); color: var(--text-primary);"
                                                              rows="2" required></textarea>
                                                    <button type="submit" class="text-white px-4 py-2 rounded-lg text-sm font-medium transition-all transform hover:scale-105" style="background: var(--accent-secondary);">
                                                        送信
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-8">
                            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl mb-4" style="background: var(--accent-primary); opacity: 0.3;">
                                <svg class="w-8 h-8 text-white" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/>
                                </svg>
                            </div>
                            <p style="color: var(--text-secondary);">
                                まだこのグループに投稿がありません。
                            </p>
                            <?php if ($is_member): ?>
                                <p class="text-sm" style="color: var(--text-secondary);">最初の投稿をしてみませんか？</p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- 右下の投稿ボタン（FAB） - メンバーのみ表示 -->
    <?php if ($is_member): ?>
        <div class="fab" onclick="openPostModal()">
            <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd"></path>
            </svg>
        </div>
    <?php endif; ?>

    <!-- 投稿モーダル -->
    <div id="postModal" class="modal">
        <div class="modal-content">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold logo-text">グループに投稿する</h2>
                <button onclick="closePostModal()" class="text-gray-500 hover:text-gray-700">
                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414z" clip-rule="evenodd"></path>
                    </svg>
                </button>
            </div>
            <form action="group_post_insert.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="group_id" value="<?= $group['id']; ?>">
                
                <!-- 感情診断ボタンをテキストエリアの上に移動 -->
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">今の気持ち</label>
                    <div class="flex items-center space-x-3 p-3 border-2 rounded-xl mb-4" style="border-color: var(--border-color); background: var(--bg-card);">
                        <div id="currentEmotionColorGroup" class="w-8 h-8 rounded-full border-2 border-white shadow-md" style="background-color: #fef7cd;"></div>
                        <span id="currentEmotionNameGroup" style="color: var(--text-primary);">穏やか</span>
                        <button type="button" onclick="startEmotionDiagnosis()" class="ml-auto px-4 py-2 text-sm rounded-lg text-white transition-all hover:scale-105" style="background: var(--accent-primary);">
                            感情診断
                        </button>
                    </div>
                    <input type="hidden" name="color" id="groupPostColor" value="#fef7cd">
                </div>

                <textarea name="content" placeholder="このグループでシェアしたいことを投稿しましょう..." 
                          class="w-full p-4 border-2 rounded-xl focus:outline-none transition-colors resize-none" 
                          style="border-color: var(--border-color); background: var(--bg-card); color: var(--text-primary);"
                          rows="4" required></textarea>
                
                <div class="flex items-center space-x-2">
                    <label class="text-sm font-medium" style="color: var(--text-primary);">画像:</label>
                    <input type="file" name="image" accept="image/*" class="text-sm" style="color: var(--text-secondary);">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">タグ（カンマ区切り）:</label>
                    <input type="text" name="tags" placeholder="例: 趣味, イベント, 雑談" 
                           class="w-full p-3 border-2 rounded-xl focus:outline-none transition-colors"
                           style="border-color: var(--border-color); background: var(--bg-card); color: var(--text-primary);">
                </div>
                
                <div class="flex items-center justify-end gap-3">
                    <button type="button" onclick="closePostModal()" class="px-6 py-2 rounded-full font-medium transition-colors" style="color: var(--text-secondary);">
                        キャンセル
                    </button>
                    <button type="submit" class="text-white px-6 py-2 rounded-full font-medium transition-all transform hover:scale-105" style="background: var(--accent-primary);">
                        投稿する
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 感情診断モーダル -->
    <div id="emotion-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden" style="z-index: 3000;">
        <div class="card-shadow rounded-2xl p-6 max-w-md w-full mx-4">
            <!-- home.phpの感情診断機能に統一 -->
            <div class="text-center mb-6">
                <h3 class="text-xl font-bold mb-2" style="color: var(--text-primary);">今の気持ちを教えてください</h3>
                <p class="text-sm" style="color: var(--text-secondary);">簡単な質問で、あなたの感情を色で表現します</p>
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
            
            <button onclick="closeEmotionModal()" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/>
                </svg>
            </button>
        </div>
    </div>

    <!-- 画面下部の固定フッターナビゲーション -->
    <div class="bottom-nav" id="bottomNav">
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
            <a href="groups.php" class="nav-item active" style="color: rgba(255, 107, 107, 1);">
                <svg class="nav-icon" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
                </svg>
                <span class="nav-label">グループ</span>
            </a>
            <a href="diary.php" class="nav-item">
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
    </div>

    <script>
        // テーマ管理
        const themeButtons = document.querySelectorAll('.theme-button');
        const body = document.body;

        const savedTheme = localStorage.getItem('theme') || 'default';
        setTheme(savedTheme);

        themeButtons.forEach(button => {
            button.addEventListener('click', () => {
                const theme = button.getAttribute('data-theme');
                setTheme(theme);
                localStorage.setItem('theme', theme);
            });
        });

        function setTheme(theme) {
            if (theme === 'default') {
                body.removeAttribute('data-theme');
            } else {
                body.setAttribute('data-theme', theme);
            }
            
            themeButtons.forEach(btn => btn.classList.remove('active'));
            document.querySelector(`[data-theme="${theme}"]`).classList.add('active');
        }

        if (!localStorage.getItem('theme')) {
            const month = new Date().getMonth() + 1;
            let autoTheme = 'default';
            
            if (month >= 3 && month <= 5) autoTheme = 'spring';
            else if (month >= 6 && month <= 8) autoTheme = 'summer';
            else if (month >= 9 && month <= 11) autoTheme = 'autumn';
            else if (month === 12 || month <= 2) autoTheme = 'winter';
            
            setTheme(autoTheme);
            localStorage.setItem('theme', autoTheme);
        }

        let scrollTimeout;
        window.addEventListener('scroll', () => {
            const bottomNav = document.getElementById('bottomNav');
            bottomNav.classList.add('scrolling');
            
            clearTimeout(scrollTimeout);
            scrollTimeout = setTimeout(() => {
                bottomNav.classList.remove('scrolling');
            }, 150);
        });

        function openPostModal() {
            document.getElementById('postModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closePostModal() {
            document.getElementById('postModal').classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        // モーダル外クリックで閉じる
        document.getElementById('postModal').addEventListener('click', (e) => {
            if (e.target.id === 'postModal') {
                closePostModal();
            }
        });

        // コメント表示・非表示の切り替え
        function toggleComments(postId) {
            const commentsDiv = document.getElementById('comments-' + postId);
            const arrow = document.getElementById('arrow-' + postId);
            
            if (commentsDiv.classList.contains('hidden')) {
                commentsDiv.classList.remove('hidden');
                arrow.style.transform = 'rotate(180deg)';
            } else {
                commentsDiv.classList.add('hidden');
                arrow.style.transform = 'rotate(0deg)';
            }
        }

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
            document.getElementById('emotion-modal').classList.add('active');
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
            document.getElementById('groupPostColor').value = selectedColor;
            document.getElementById('currentEmotionColorGroup').style.backgroundColor = selectedColor;
            document.getElementById('currentEmotionNameGroup').textContent = currentEmotionName;
            closeEmotionModal();
        }

        function restartDiagnosis() {
            startEmotionDiagnosis();
        }

        function closeEmotionModal() {
            document.getElementById('emotion-modal').classList.remove('active');
        }

        // モーダル外クリックで閉じる
        document.getElementById('emotion-modal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeEmotionModal();
            }
        });

    </script>
</body>
</html>
