<?php
// エラー表示
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ログイン確認
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// DB接続
$dsn  = 'mysql:dbname=gs-deploy_gakusyoku_db;host=mysql3108.db.sakura.ne.jp;charset=utf8mb4';
$user = 'gs-deploy_gakusyoku_db';
$pass = 'yui1901TO';

try {
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (PDOException $e) {
    die("DB接続エラー: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nickname = $_POST['nickname'] ?? '';
    $bio = $_POST['bio'] ?? '';
    $profile_image = null;
    
    // プロフィール画像のアップロード処理
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/profiles/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array(strtolower($file_extension), $allowed_extensions)) {
            $new_filename = 'profile_' . $_SESSION['user_id'] . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
                $profile_image = $upload_path;
            }
        }
    }
    
    // プロフィール情報を更新
    if ($profile_image) {
        $stmt = $pdo->prepare("UPDATE sns_users SET nickname = :nickname, bio = :bio, profile_image = :profile_image WHERE id = :user_id");
        $stmt->execute([
            ':nickname' => $nickname,
            ':bio' => $bio,
            ':profile_image' => $profile_image,
            ':user_id' => $_SESSION['user_id']
        ]);
    } else {
        $stmt = $pdo->prepare("UPDATE sns_users SET nickname = :nickname, bio = :bio WHERE id = :user_id");
        $stmt->execute([
            ':nickname' => $nickname,
            ':bio' => $bio,
            ':user_id' => $_SESSION['user_id']
        ]);
    }
    
    header("Location: profile.php?updated=1");
    exit();
}
?>
