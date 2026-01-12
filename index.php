<?php
// index_all_in_one.php - 全機能統合版
// INSERT / SELECT / UPDATE / DELETE すべてを1ファイルで処理

date_default_timezone_set('Asia/Tokyo');

// 1. DB接続設定の読み込み
require_once('env.php');

// 2. DB接続
try {
    $pdo = new PDO('mysql:dbname=' . $db_name . ';charset=utf8;host=' . $db_host, $db_id, $db_pw);
} catch (PDOException $e) {
    exit('DB Connection Error:' . $e->getMessage());
}

// 3. 各種処理の振り分け
// 【DELETE処理】削除ボタンが押されたら
if (!empty($_POST["deleteButton"])) {
    $id = $_POST["deleteId"];

    $stmt = $pdo->prepare("DELETE FROM gs_bbs_table WHERE id = :id");
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// 【UPDATE処理】いいねボタンが押されたら
if (!empty($_POST["likeButton"])) {
    $id = $_POST["likeButton"];

    $stmt = $pdo->prepare("UPDATE gs_bbs_table SET likes = likes + 1 WHERE id = :id");
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $status = $stmt->execute();

    if ($status === false) {
        $error = $stmt->errorInfo();
        exit("QueryError:" . $error[2]);
    }

    header("Location: " . $_SERVER['PHP_SELF'] . "#post-" . $id);
    exit;
}

// 【UPDATE処理】編集ボタンが押されたら
if (!empty($_POST["updateButton"])) {
    $id = $_POST["updateId"];
    $new_comment = $_POST["new_comment"];

    // バリデーション
    if (empty($new_comment)) {
        $error_message = "コメントを入力してください！";
    } else {
        $stmt = $pdo->prepare("UPDATE gs_bbs_table SET comment = :comment WHERE id = :id");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':comment', $new_comment, PDO::PARAM_STR);
        $status = $stmt->execute();

        if ($status === false) {
            $error = $stmt->errorInfo();
            exit("QueryError:" . $error[2]);
        }

        header("Location: " . $_SERVER['PHP_SELF'] . "#post-" . $id);
        exit;
    }
}

// 【INSERT処理】投稿ボタンが押されたら
if (!empty($_POST["submitButton"]) || !empty($_POST["comment"])) {

    // バリデーション
    if (empty($_POST["username"])) {
        $error_message = "名前を入力してください！";
    } else if (empty($_POST["comment"])) {
        $error_message = "コメントを入力してください！";
    }
    // バリデーションOK → INSERT実行
    else {
        $username = $_POST["username"];
        $comment = $_POST["comment"];

        $stmt = $pdo->prepare("INSERT INTO gs_bbs_table(name, comment, indate) VALUES(:name, :comment, sysdate())");
        $stmt->bindValue(':name', $username, PDO::PARAM_STR);
        $stmt->bindValue(':comment', $comment, PDO::PARAM_STR);
        $status = $stmt->execute();

        if ($status === false) {
            $error = $stmt->errorInfo();
            exit("QueryError:" . $error[2]);
        }

        // 投稿成功後、名前をクッキーに保存（30日間有効）
        setcookie("saved_username", $username, time() + 60 * 60 * 24 * 30);

        // リダイレクトで二重送信防止
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// ==============================================
// 4. 【SELECT処理】全投稿データを取得
// ==============================================
$stmt = $pdo->prepare("SELECT * FROM gs_bbs_table ORDER BY id DESC");
$status = $stmt->execute();

if ($status === false) {
    $error = $stmt->errorInfo();
    exit("QueryError:" . $error[2]);
}

$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ==============================================
// 5. 【詳細表示モード】編集画面表示用
// ==============================================
$edit_mode = false;
$edit_post = null;

if (!empty($_GET["edit_id"])) {
    $edit_mode = true;
    $edit_id = $_GET["edit_id"];

    $stmt = $pdo->prepare("SELECT * FROM gs_bbs_table WHERE id = :id");
    $stmt->bindValue(':id', $edit_id, PDO::PARAM_INT);
    $stmt->execute();
    $edit_post = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <title>Gsちゃんねる掲示板へようこそ</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <h1 class="title">Gsちゃんねる掲示板（統合版）</h1>
    <hr>

    <!-- エラーメッセージ表示 -->
    <?php if (!empty($error_message)): ?>
        <script>
            alert("<?php echo $error_message; ?>");
        </script>
    <?php endif; ?>

    <div class="boardWrapper">

        <!-- ======================================== -->
        <!-- 編集モード -->
        <!-- ======================================== -->
        <?php if ($edit_mode && $edit_post): ?>
            <div style="background: #fff3cd; padding: 20px; margin-bottom: 20px; border: 2px solid #ffc107;">
                <h2>投稿を編集中</h2>
                <p><strong>名前:</strong> <?php echo htmlspecialchars($edit_post['name'], ENT_QUOTES); ?></p>
                <p><strong>投稿日:</strong> <?php echo $edit_post['indate']; ?></p>

                <form method="POST">
                    <input type="hidden" name="updateId" value="<?php echo $edit_post['id']; ?>">
                    <div>
                        <label>新しいコメント</label>
                        <textarea name="new_comment" class="commentTextArea"><?php echo htmlspecialchars($edit_post['comment'], ENT_QUOTES); ?></textarea>
                    </div>
                    <div style="margin-top: 10px;">
                        <input type="submit" name="updateButton" value="更新する">
                        <a href="<?php echo $_SERVER['PHP_SELF']; ?>" style="margin-left: 10px;">キャンセル</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <!-- ======================================== -->
        <!-- 投稿一覧 -->
        <!-- ======================================== -->
        <section>
            <?php foreach ($posts as $post): ?>
                <article id="post-<?php echo $post['id']; ?>">
                    <div class="nameArea">
                        <span>名前:</span>
                        <p class="username"><?php echo htmlspecialchars($post['name'], ENT_QUOTES); ?></p>
                        <time>:<?php echo $post['indate']; ?></time>
                    </div>
                    <p class="comment"><?php echo htmlspecialchars($post['comment'], ENT_QUOTES); ?></p>

                    <!-- いいねボタン -->
                    <form method="POST" style="display: inline;">
                        <div class="likeArea" style="display: inline;">
                            <button type="submit" name="likeButton" value="<?php echo $post['id']; ?>">👍 いいね！</button>
                            <span><?php echo $post['likes']; ?> 個</span>
                        </div>
                    </form>

                    <!-- 編集リンク -->
                    <a href="?edit_id=<?php echo $post['id']; ?>" style="margin-left:10px;">✏️ 編集</a>

                    <!-- 削除ボタン -->
                    <form method="POST" onsubmit="return confirm('本当に削除しますか？');" style="display: inline;">
                        <input type="hidden" name="deleteId" value="<?php echo $post['id']; ?>">
                        <button type="submit" name="deleteButton" style="background:none; border:none; cursor:pointer; color:red; margin-left:10px;">🗑 削除</button>
                    </form>

                </article>
            <?php endforeach; ?>
        </section>

        <!-- ======================================== -->
        <!-- 新規投稿フォーム -->
        <!-- ======================================== -->
        <form id="mainForm" class="formWrapper" method="POST">
            <div>
                <input type="submit" value="書き込む" name="submitButton">
                <label>名前</label>
                <input type="text" name="username" value="<?php echo $_COOKIE['saved_username'] ?? ''; ?>">
            </div>
            <div>
                <textarea class="commentTextArea" name="comment"></textarea>
            </div>
        </form>
    </div>
</body>

<script>
    window.onload = function() {
        const textarea = document.querySelector('.commentTextArea');
        const mainForm = document.getElementById('mainForm');

        if (!textarea || !mainForm) {
            console.error("エラー: 要素が見つかりません！");
            return;
        }

        textarea.addEventListener('keydown', function(e) {
            // Alt + Enter の判定
            if (e.altKey && e.code === 'Enter') {
                if (e.isComposing) return;
                console.log("Alt + Enter 成功！送信を開始します。");
                e.preventDefault();
                mainForm.submit();
            }
        });
    };
</script>

</html>