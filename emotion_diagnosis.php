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


try {
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (PDOException $e) {
    die("DB接続エラー: " . $e->getMessage());
}

// 診断結果保存処理
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['save_result'])) {
    $emotion_color = $_POST['emotion_color'] ?? '';
    $emotion_name = $_POST['emotion_name'] ?? '';
    $emotion_description = $_POST['emotion_description'] ?? '';
    $answers = $_POST['answers'] ?? '';

    try {
        $stmt = $pdo->prepare("INSERT INTO emotion_diagnosis (user_id, emotion_color, emotion_name, emotion_description, answers) 
                             VALUES (:user_id, :emotion_color, :emotion_name, :emotion_description, :answers)");
        $stmt->bindValue(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
        $stmt->bindValue(':emotion_color', $emotion_color, PDO::PARAM_STR);
        $stmt->bindValue(':emotion_name', $emotion_name, PDO::PARAM_STR);
        $stmt->bindValue(':emotion_description', $emotion_description, PDO::PARAM_STR);
        $stmt->bindValue(':answers', $answers, PDO::PARAM_STR);
        $stmt->execute();
        
        $_SESSION['diagnosis_success'] = '診断結果を保存しました！';
    } catch (PDOException $e) {
        $_SESSION['diagnosis_error'] = '保存に失敗しました: ' . $e->getMessage();
    }
}

// 過去の診断結果取得
$stmt = $pdo->prepare("SELECT * FROM emotion_diagnosis WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 5");
$stmt->bindValue(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
$stmt->execute();
$past_diagnoses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// メッセージの取得と削除
$success_message = $_SESSION['diagnosis_success'] ?? '';
$error_message = $_SESSION['diagnosis_error'] ?? '';
unset($_SESSION['diagnosis_success'], $_SESSION['diagnosis_error']);
?>

<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>感情カラー診断 | ココベース</title>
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

        /* 診断関連のスタイル */
        .question-card {
            transition: all 0.5s ease;
            transform: translateX(100%);
            opacity: 0;
        }

        .question-card.active {
            transform: translateX(0);
            opacity: 1;
        }

        .answer-option {
            transition: all 0.3s ease;
            cursor: pointer;
            border: 2px solid var(--border-color);
        }

        .answer-option:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        .answer-option.selected {
            border-color: var(--accent-primary);
            background: linear-gradient(135deg, rgba(255, 107, 107, 0.1), rgba(255, 167, 38, 0.1));
        }

        .progress-bar {
            background: var(--accent-primary);
            transition: width 0.5s ease;
        }

        .result-card {
            animation: fadeInUp 1s ease-out;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .color-preview {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            margin: 0 auto;
            box-shadow: 0 8px 32px rgba(0,0,0,0.2);
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
    </style>
</head>
<body>
    <div class="min-h-screen">
        <div class="max-w-4xl mx-auto">
            <!-- ナビゲーションバー -->
            <nav class="navbar fixed top-0 left-0 right-0 z-50 flex justify-between items-center px-4 py-3">
                <div class="flex items-center space-x-3">
                    <div class="inline-flex items-center justify-center w-10 h-10 rounded-xl logo-icon relative" style="background: var(--accent-primary);">
                        <!-- 家のベース -->
                        <svg class="w-5 h-5 text-white absolute" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/>
                        </svg>
                        <!-- ハート -->
                        <svg class="w-3 h-3 text-white absolute top-0.5 right-0.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"></path>
                        </svg>
                    </div>
                    <div class="text-xl font-bold logo-text">ココベース</div>
                </div>
                <div class="flex space-x-4">
                    <a href="home.php" class="px-3 py-2 rounded-lg font-medium transition-colors hover:bg-gray-100" style="color: var(--text-primary);">ホーム</a>
                    <a href="profile.php" class="px-3 py-2 rounded-lg font-medium transition-colors hover:bg-gray-100" style="color: var(--text-primary);">マイページ</a>
                    <a href="groups.php" class="px-3 py-2 rounded-lg font-medium transition-colors hover:bg-gray-100" style="color: var(--text-primary);">グループ</a>
                    <a href="diary.php" class="px-3 py-2 rounded-lg font-medium transition-colors hover:bg-gray-100" style="color: var(--text-primary);">感謝日記</a>
                    <a href="emotion_diagnosis.php" class="px-3 py-2 rounded-lg font-medium transition-colors" style="color: var(--accent-primary);">感情診断</a>
                    <a href="trash.php" class="px-3 py-2 rounded-lg font-medium transition-colors hover:bg-gray-100" style="color: var(--text-primary);">ゴミ箱</a>
                    <a href="logout.php" class="px-3 py-2 rounded-lg font-medium text-red-500 hover:bg-red-50 transition-colors">ログアウト</a>
                </div>
            </nav>
            <div class="mt-20"></div>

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
                    <div class="flex items-center justify-center mb-4">
                        <div class="w-16 h-16 rounded-full flex items-center justify-center mr-4" style="background: var(--accent-primary);">
                            <svg class="w-8 h-8 text-white" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
                            </svg>
                        </div>
                        <div>
                            <h1 class="text-3xl font-bold mb-2" style="color: var(--text-primary);">感情カラー診断</h1>
                            <p class="text-lg" style="color: var(--text-secondary);">今のあなたの心の色を見つけましょう</p>
                        </div>
                    </div>
                    <p class="text-sm" style="color: var(--text-secondary);">5つの質問に答えて、あなたの今の感情を美しい色で表現します</p>
                </div>

                <!-- メッセージ表示 -->
                <?php if ($success_message): ?>
                    <div class="bg-green-50 border-l-4 border-green-400 p-4 rounded-lg mb-6">
                        <p class="text-green-700 text-sm"><?= htmlspecialchars($success_message) ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($error_message): ?>
                    <div class="bg-red-50 border-l-4 border-red-400 p-4 rounded-lg mb-6">
                        <p class="text-red-700 text-sm"><?= htmlspecialchars($error_message) ?></p>
                    </div>
                <?php endif; ?>

                <!-- 診断エリア -->
                <div class="card-shadow rounded-2xl p-6 mb-6">
                    <!-- プログレスバー -->
                    <div class="mb-6">
                        <div class="flex justify-between items-center mb-2">
                            <span class="text-sm font-medium" style="color: var(--text-primary);">診断の進行状況</span>
                            <span class="text-sm" style="color: var(--text-secondary);"><span id="current-question">1</span> / 5</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div class="progress-bar h-2 rounded-full" style="width: 20%"></div>
                        </div>
                    </div>

                    <!-- 質問カード -->
                    <div id="question-container">
                        <!-- 質問1 -->
                        <div class="question-card active" data-question="1">
                            <h3 class="text-xl font-semibold mb-4" style="color: var(--text-primary);">今日の朝、目覚めた時の気分は？</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="answer-option p-4 rounded-xl" data-value="energetic" data-color="#FF6B6B">
                                    <div class="flex items-center">
                                        <div class="w-4 h-4 rounded-full mr-3" style="background-color: #FF6B6B;"></div>
                                        <span class="font-medium">エネルギッシュで活動的</span>
                                    </div>
                                </div>
                                <div class="answer-option p-4 rounded-xl" data-value="calm" data-color="#4ECDC4">
                                    <div class="flex items-center">
                                        <div class="w-4 h-4 rounded-full mr-3" style="background-color: #4ECDC4;"></div>
                                        <span class="font-medium">穏やかで落ち着いている</span>
                                    </div>
                                </div>
                                <div class="answer-option p-4 rounded-xl" data-value="dreamy" data-color="#A78BFA">
                                    <div class="flex items-center">
                                        <div class="w-4 h-4 rounded-full mr-3" style="background-color: #A78BFA;"></div>
                                        <span class="font-medium">夢見心地でふわふわ</span>
                                    </div>
                                </div>
                                <div class="answer-option p-4 rounded-xl" data-value="heavy" data-color="#6B7280">
                                    <div class="flex items-center">
                                        <div class="w-4 h-4 rounded-full mr-3" style="background-color: #6B7280;"></div>
                                        <span class="font-medium">少し重たい気持ち</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 質問2 -->
                        <div class="question-card" data-question="2">
                            <h3 class="text-xl font-semibold mb-4" style="color: var(--text-primary);">今、一番心に響く音楽は？</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="answer-option p-4 rounded-xl" data-value="upbeat" data-color="#FFA726">
                                    <div class="flex items-center">
                                        <div class="w-4 h-4 rounded-full mr-3" style="background-color: #FFA726;"></div>
                                        <span class="font-medium">アップテンポで明るい曲</span>
                                    </div>
                                </div>
                                <div class="answer-option p-4 rounded-xl" data-value="peaceful" data-color="#81C784">
                                    <div class="flex items-center">
                                        <div class="w-4 h-4 rounded-full mr-3" style="background-color: #81C784;"></div>
                                        <span class="font-medium">静かで平和な曲</span>
                                    </div>
                                </div>
                                <div class="answer-option p-4 rounded-xl" data-value="emotional" data-color="#F48FB1">
                                    <div class="flex items-center">
                                        <div class="w-4 h-4 rounded-full mr-3" style="background-color: #F48FB1;"></div>
                                        <span class="font-medium">感情的で深い曲</span>
                                    </div>
                                </div>
                                <div class="answer-option p-4 rounded-xl" data-value="nostalgic" data-color="#90A4AE">
                                    <div class="flex items-center">
                                        <div class="w-4 h-4 rounded-full mr-3" style="background-color: #90A4AE;"></div>
                                        <span class="font-medium">懐かしくて切ない曲</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 質問3 -->
                        <div class="question-card" data-question="3">
                            <h3 class="text-xl font-semibold mb-4" style="color: var(--text-primary);">理想的な休日の過ごし方は？</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="answer-option p-4 rounded-xl" data-value="adventure" data-color="#FF7043">
                                    <div class="flex items-center">
                                        <div class="w-4 h-4 rounded-full mr-3" style="background-color: #FF7043;"></div>
                                        <span class="font-medium">新しい場所を冒険する</span>
                                    </div>
                                </div>
                                <div class="answer-option p-4 rounded-xl" data-value="nature" data-color="#66BB6A">
                                    <div class="flex items-center">
                                        <div class="w-4 h-4 rounded-full mr-3" style="background-color: #66BB6A;"></div>
                                        <span class="font-medium">自然の中でリラックス</span>
                                    </div>
                                </div>
                                <div class="answer-option p-4 rounded-xl" data-value="creative" data-color="#AB47BC">
                                    <div class="flex items-center">
                                        <div class="w-4 h-4 rounded-full mr-3" style="background-color: #AB47BC;"></div>
                                        <span class="font-medium">創作活動に没頭する</span>
                                    </div>
                                </div>
                                <div class="answer-option p-4 rounded-xl" data-value="cozy" data-color="#8D6E63">
                                    <div class="flex items-center">
                                        <div class="w-4 h-4 rounded-full mr-3" style="background-color: #8D6E63;"></div>
                                        <span class="font-medium">家でゆっくり過ごす</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 質問4 -->
                        <div class="question-card" data-question="4">
                            <h3 class="text-xl font-semibold mb-4" style="color: var(--text-primary);">今、一番大切にしたい感情は？</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="answer-option p-4 rounded-xl" data-value="joy" data-color="#FFEB3B">
                                    <div class="flex items-center">
                                        <div class="w-4 h-4 rounded-full mr-3" style="background-color: #FFEB3B;"></div>
                                        <span class="font-medium">喜びと幸福感</span>
                                    </div>
                                </div>
                                <div class="answer-option p-4 rounded-xl" data-value="peace" data-color="#26C6DA">
                                    <div class="flex items-center">
                                        <div class="w-4 h-4 rounded-full mr-3" style="background-color: #26C6DA;"></div>
                                        <span class="font-medium">平和と安らぎ</span>
                                    </div>
                                </div>
                                <div class="answer-option p-4 rounded-xl" data-value="love" data-color="#EC407A">
                                    <div class="flex items-center">
                                        <div class="w-4 h-4 rounded-full mr-3" style="background-color: #EC407A;"></div>
                                        <span class="font-medium">愛と温かさ</span>
                                    </div>
                                </div>
                                <div class="answer-option p-4 rounded-xl" data-value="growth" data-color="#7E57C2">
                                    <div class="flex items-center">
                                        <div class="w-4 h-4 rounded-full mr-3" style="background-color: #7E57C2;"></div>
                                        <span class="font-medium">成長と変化</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 質問5 -->
                        <div class="question-card" data-question="5">
                            <h3 class="text-xl font-semibold mb-4" style="color: var(--text-primary);">今のあなたを一言で表すなら？</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="answer-option p-4 rounded-xl" data-value="bright" data-color="#FF9800">
                                    <div class="flex items-center">
                                        <div class="w-4 h-4 rounded-full mr-3" style="background-color: #FF9800;"></div>
                                        <span class="font-medium">明るく輝いている</span>
                                    </div>
                                </div>
                                <div class="answer-option p-4 rounded-xl" data-value="flowing" data-color="#00BCD4">
                                    <div class="flex items-center">
                                        <div class="w-4 h-4 rounded-full mr-3" style="background-color: #00BCD4;"></div>
                                        <span class="font-medium">流れるように自然体</span>
                                    </div>
                                </div>
                                <div class="answer-option p-4 rounded-xl" data-value="blooming" data-color="#E91E63">
                                    <div class="flex items-center">
                                        <div class="w-4 h-4 rounded-full mr-3" style="background-color: #E91E63;"></div>
                                        <span class="font-medium">花のように咲いている</span>
                                    </div>
                                </div>
                                <div class="answer-option p-4 rounded-xl" data-value="deep" data-color="#5E35B1">
                                    <div class="flex items-center">
                                        <div class="w-4 h-4 rounded-full mr-3" style="background-color: #5E35B1;"></div>
                                        <span class="font-medium">深く考えている</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ナビゲーションボタン -->
                    <div class="flex justify-between mt-6">
                        <button id="prev-btn" class="px-6 py-2 rounded-lg font-medium transition-colors" style="background: var(--border-color); color: var(--text-secondary);" disabled>
                            前へ
                        </button>
                        <button id="next-btn" class="px-6 py-2 rounded-lg font-medium text-white transition-all transform hover:scale-105" style="background: var(--accent-primary);" disabled>
                            次へ
                        </button>
                    </div>
                </div>

                <!-- 結果表示エリア -->
                <div id="result-area" class="hidden">
                    <div class="card-shadow rounded-2xl p-6 mb-6 result-card">
                        <div class="text-center">
                            <h2 class="text-2xl font-bold mb-4" style="color: var(--text-primary);">あなたの心の色</h2>
                            <div id="color-preview" class="color-preview mx-auto mb-4"></div>
                            <h3 id="emotion-name" class="text-xl font-semibold mb-2" style="color: var(--text-primary);"></h3>
                            <p id="emotion-description" class="text-lg leading-relaxed mb-6" style="color: var(--text-secondary);"></p>
                            
                            <!-- 結果保存フォーム -->
                            <form method="POST" class="mb-4">
                                <input type="hidden" name="emotion_color" id="result-color">
                                <input type="hidden" name="emotion_name" id="result-name">
                                <input type="hidden" name="emotion_description" id="result-description">
                                <input type="hidden" name="answers" id="result-answers">
                                <button type="submit" name="save_result" class="text-white px-8 py-3 rounded-full font-medium transition-all transform hover:scale-105" style="background: var(--accent-secondary);">
                                    結果を保存する
                                </button>
                            </form>
                            
                            <button onclick="restartDiagnosis()" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-2 rounded-lg font-medium transition-colors">
                                もう一度診断する
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 過去の診断結果 -->
                <?php if (!empty($past_diagnoses)): ?>
                    <div class="card-shadow rounded-2xl p-6">
                        <h2 class="text-lg font-semibold mb-4 flex items-center">
                            <svg class="w-5 h-5 mr-2" style="color: var(--text-secondary);" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"></path>
                            </svg>
                            過去の診断結果
                        </h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <?php foreach ($past_diagnoses as $diagnosis): ?>
                                <div class="p-4 rounded-xl border-2" style="border-color: var(--border-color); background: var(--bg-card);">
                                    <div class="flex items-center mb-3">
                                        <div class="w-8 h-8 rounded-full mr-3" style="background-color: <?= htmlspecialchars($diagnosis['emotion_color']); ?>;"></div>
                                        <div>
                                            <p class="font-medium" style="color: var(--text-primary);"><?= htmlspecialchars($diagnosis['emotion_name']); ?></p>
                                            <p class="text-xs" style="color: var(--text-secondary);"><?= date('m/d H:i', strtotime($diagnosis['created_at'])); ?></p>
                                        </div>
                                    </div>
                                    <p class="text-sm" style="color: var(--text-secondary);"><?= htmlspecialchars($diagnosis['emotion_description']); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // 診断システム
        let currentQuestion = 1;
        let answers = {};
        const totalQuestions = 5;

        // 感情と色のマッピング
        const emotionMapping = {
            // 活発・エネルギッシュ系
            'energetic_upbeat_adventure_joy_bright': {
                color: '#FF6B6B',
                name: '情熱の赤',
                description: 'あなたの心は今、燃えるような情熱に満ちています。エネルギッシュで前向きなあなたは、周りの人々にも活力を与える存在です。新しいことに挑戦する勇気と、困難を乗り越える強さを持っています。'
            },
            // 穏やか・平和系
            'calm_peaceful_nature_peace_flowing': {
                color: '#4ECDC4',
                name: '安らぎの青緑',
                description: 'あなたの心は穏やかな湖のように静かで美しい状態です。内なる平和を大切にし、周りの人々に安らぎを与える優しい存在です。自然体でいることの大切さを知っています。'
            },
            // 創造的・夢見がち系
            'dreamy_emotional_creative_growth_deep': {
                color: '#A78BFA',
                name: '創造の紫',
                description: 'あなたの心は豊かな想像力と深い感性に満ちています。芸術的な感覚を持ち、物事を深く考える知的な一面があります。内面の美しさが外にも現れる魅力的な人です。'
            },
            // 温かい・愛情系
            'calm_upbeat_cozy_love_blooming': {
                color: '#F48FB1',
                name: '愛情のピンク',
                description: 'あなたの心は温かい愛情に包まれています。人を思いやる優しさと、周りを幸せにする力を持っています。愛を与え、愛を受け取ることの喜びを知っている素敵な人です。'
            },
            // 成長・希望系
            'energetic_peaceful_adventure_growth_bright': {
                color: '#FFA726',
                name: '希望のオレンジ',
                description: 'あなたの心は希望の光に満ちています。前向きで楽観的な性格で、どんな困難も成長の機会として捉えることができます。明るい未来への確信を持っている人です。'
            },
            // 自然・調和系
            'calm_peaceful_nature_peace_flowing': {
                color: '#81C784',
                name: '調和の緑',
                description: 'あなたの心は自然のように調和がとれています。バランス感覚に優れ、周りとの調和を大切にする平和主義者です。癒しの力を持ち、人々に安心感を与えます。'
            },
            // 知的・深い思考系
            'heavy_nostalgic_deep_growth_deep': {
                color: '#6B7280',
                name: '思索のグレー',
                description: 'あなたの心は深い思考に満ちています。物事を慎重に考え、本質を見抜く洞察力を持っています。一見静かですが、内面には豊かな世界が広がっている知的な人です。'
            }
        };

        // デフォルトの感情（マッチしない場合）
        const defaultEmotion = {
            color: '#FFD93D',
            name: '輝きの黄色',
            description: 'あなたの心は太陽のように明るく輝いています。ユニークで個性的なあなたは、自分らしさを大切にしています。周りの人々に笑顔と元気を届ける特別な存在です。'
        };

        // テーマ管理
        const themeButtons = document.querySelectorAll('.theme-button');
        const body = document.body;

        // 保存されたテーマを読み込み
        const savedTheme = localStorage.getItem('theme') || 'default';
        setTheme(savedTheme);

        // テーマボタンのイベントリスナー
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
            
            // アクティブボタンの更新
            themeButtons.forEach(btn => btn.classList.remove('active'));
            document.querySelector(`[data-theme="${theme}"]`).classList.add('active');
        }

        // 季節に応じた自動テーマ設定（初回のみ）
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

        // 回答選択の処理
        document.addEventListener('click', function(e) {
            if (e.target.closest('.answer-option')) {
                const option = e.target.closest('.answer-option');
                const questionCard = option.closest('.question-card');
                const questionNum = questionCard.dataset.question;
                
                // 同じ質問の他の選択肢を非選択状態に
                questionCard.querySelectorAll('.answer-option').forEach(opt => {
                    opt.classList.remove('selected');
                });
                
                // 選択された選択肢をマーク
                option.classList.add('selected');
                
                // 回答を保存
                answers[questionNum] = {
                    value: option.dataset.value,
                    color: option.dataset.color
                };
                
                // 次へボタンを有効化
                document.getElementById('next-btn').disabled = false;
            }
        });

        // ナビゲーションボタンの処理
        document.getElementById('next-btn').addEventListener('click', function() {
            if (currentQuestion < totalQuestions) {
                // 次の質問へ
                document.querySelector(`[data-question="${currentQuestion}"]`).classList.remove('active');
                currentQuestion++;
                
                setTimeout(() => {
                    document.querySelector(`[data-question="${currentQuestion}"]`).classList.add('active');
                }, 300);
                
                // プログレスバー更新
                updateProgress();
                
                // ボタン状態更新
                updateButtons();
            } else {
                // 診断完了
                showResult();
            }
        });

        document.getElementById('prev-btn').addEventListener('click', function() {
            if (currentQuestion > 1) {
                document.querySelector(`[data-question="${currentQuestion}"]`).classList.remove('active');
                currentQuestion--;
                
                setTimeout(() => {
                    document.querySelector(`[data-question="${currentQuestion}"]`).classList.add('active');
                }, 300);
                
                updateProgress();
                updateButtons();
            }
        });

        function updateProgress() {
            const progress = (currentQuestion / totalQuestions) * 100;
            document.querySelector('.progress-bar').style.width = progress + '%';
            document.getElementById('current-question').textContent = currentQuestion;
        }

        function updateButtons() {
            const prevBtn = document.getElementById('prev-btn');
            const nextBtn = document.getElementById('next-btn');
            
            prevBtn.disabled = currentQuestion === 1;
            
            if (currentQuestion === totalQuestions) {
                nextBtn.textContent = '結果を見る';
                nextBtn.disabled = !answers[currentQuestion];
            } else {
                nextBtn.textContent = '次へ';
                nextBtn.disabled = !answers[currentQuestion];
            }
        }

        function showResult() {
            // 回答パターンを作成
            const pattern = Object.values(answers).map(a => a.value).join('_');
            
            // 最適な感情を検索
            let bestMatch = defaultEmotion;
            let maxMatches = 0;
            
            for (const [key, emotion] of Object.entries(emotionMapping)) {
                const keyWords = key.split('_');
                const patternWords = pattern.split('_');
                const matches = keyWords.filter(word => patternWords.includes(word)).length;
                
                if (matches > maxMatches) {
                    maxMatches = matches;
                    bestMatch = emotion;
                }
            }
            
            // 結果表示
            document.getElementById('color-preview').style.backgroundColor = bestMatch.color;
            document.getElementById('emotion-name').textContent = bestMatch.name;
            document.getElementById('emotion-description').textContent = bestMatch.description;
            
            // フォームに結果をセット
            document.getElementById('result-color').value = bestMatch.color;
            document.getElementById('result-name').value = bestMatch.name;
            document.getElementById('result-description').value = bestMatch.description;
            document.getElementById('result-answers').value = JSON.stringify(answers);
            
            // 診断エリアを隠して結果エリアを表示
            document.querySelector('.card-shadow').style.display = 'none';
            document.getElementById('result-area').classList.remove('hidden');
        }

        function restartDiagnosis() {
            // リセット
            currentQuestion = 1;
            answers = {};
            
            // UI リセット
            document.querySelectorAll('.question-card').forEach(card => {
                card.classList.remove('active');
                card.querySelectorAll('.answer-option').forEach(opt => {
                    opt.classList.remove('selected');
                });
            });
            
            document.querySelector('[data-question="1"]').classList.add('active');
            document.querySelector('.card-shadow').style.display = 'block';
            document.getElementById('result-area').classList.add('hidden');
            
            updateProgress();
            updateButtons();
        }
    </script>
</body>
</html>
