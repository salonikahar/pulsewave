<?php
require_once 'auth_check.php';
require_once '../config/db.php';

/* ✅ getID3 */
require_once __DIR__ . '/../lib/getid3/getid3/getid3.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $artist_id = (int) ($_POST['artist_id'] ?? 0);
    $album_id = !empty($_POST['album_id']) ? (int) $_POST['album_id'] : null;

    $file_path = '';
    $image_path = '';
    $duration = '0:00';

    /* ================= VALIDATION ================= */
    if ($title === '') {
        $error = "Song title is required.";
    } elseif ($artist_id === 0) {
        $error = "Please select an artist.";
    }

    /* ================= AUDIO UPLOAD + DURATION ================= */
    if (!$error && !empty($_FILES['audio_file']['name'])) {

        $uploadDir = '../uploads/songs/';
        $webPath = '/uploads/songs/';

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        if ($_FILES['audio_file']['error'] !== UPLOAD_ERR_OK) {
            $error = "Audio upload failed.";
        } else {

            $ext = strtolower(pathinfo($_FILES['audio_file']['name'], PATHINFO_EXTENSION));
            $allowed = ['mp3', 'wav', 'ogg'];

            if (!in_array($ext, $allowed)) {
                $error = "Only MP3, WAV or OGG files allowed.";
            } else {

                $filename = uniqid('song_') . '.' . $ext;
                $fullPath = $uploadDir . $filename;

                if (move_uploaded_file($_FILES['audio_file']['tmp_name'], $fullPath)) {

                    /* ✅ Web path for DB */
                    $file_path = $webPath . $filename;

                    /* ✅ READ DURATION USING getID3 */
                    $getID3 = new getID3;
                    $info = $getID3->analyze($fullPath);

                    if (!empty($info['playtime_seconds'])) {
                        $seconds = (int) $info['playtime_seconds'];
                        $minutes = floor($seconds / 60);
                        $remaining = $seconds % 60;
                        $duration = $minutes . ':' . str_pad($remaining, 2, '0', STR_PAD_LEFT);
                    }

                } else {
                    $error = "Failed to save audio file.";
                }
            }
        }

    } elseif (!$error) {
        $error = "Audio file is required.";
    }

    /* ================= OPTIONAL COVER IMAGE ================= */
    if (!$error && !empty($_FILES['cover_image']['name'])) {

        $imgDir = '../uploads/song-covers/';
        $imgWeb = '/uploads/song-covers/';

        if (!is_dir($imgDir)) {
            mkdir($imgDir, 0777, true);
        }

        $ext = strtolower(pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION));
        $allowedImg = ['jpg', 'jpeg', 'png'];

        if (in_array($ext, $allowedImg)) {
            $imgName = uniqid('cover_') . '.' . $ext;
            if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $imgDir . $imgName)) {
                $image_path = $imgWeb . $imgName;
            }
        }
    }

    /* ================= INSERT ================= */
    if (!$error) {

        $stmt = $pdo->prepare("
            INSERT INTO songs
            (title, artist_id, album_id, file_path, duration, image_path)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $title,
            $artist_id,
            $album_id,
            $file_path,
            $duration,
            $image_path
        ]);

        header('Location: songs.php?msg=added');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Add Song</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin-theme.css">
    <link rel="stylesheet" href="../assets/css/notification.css">
    <script src="../assets/js/notification.js"></script>
    <style>
        .main-content {
            margin-left: 240px;
            padding: 30px;
            min-height: 100vh;
        }

        .song-page {
            max-width: 980px;
        }

        .song-header {
            margin-bottom: 18px;
        }

        .song-header h2 {
            margin: 0;
            font-size: clamp(1.8rem, 2.8vw, 2.5rem);
            font-weight: 700;
            letter-spacing: 0.01em;
        }

        .song-subtitle {
            margin-top: 8px;
            color: var(--admin-text-muted);
        }

        .song-form-card {
            background: linear-gradient(140deg, rgba(21, 29, 49, 0.94), rgba(19, 26, 44, 0.9));
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            box-shadow: 0 14px 32px rgba(3, 7, 18, 0.42);
            padding: 22px;
        }

        .form-label {
            font-weight: 600;
            color: #f4f8ff;
            margin-bottom: 8px;
        }

        .form-control,
        .form-select {
            min-height: 46px;
            background: rgba(255, 255, 255, 0.04) !important;
            border: 1px solid rgba(255, 255, 255, 0.16) !important;
            color: #f4f8ff !important;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #ff8a2d !important;
            box-shadow: 0 0 0 3px rgba(255, 138, 45, 0.18) !important;
        }

        .form-control::placeholder {
            color: #9da8c9;
        }

        .form-select option {
            background: #0f1628;
            color: #f4f8ff;
        }

        input[type="file"].form-control {
            padding-top: 8px;
            min-height: 52px;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 20px;
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.12);
            color: #fff;
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.14);
            border-color: rgba(255, 255, 255, 0.2);
            color: #fff;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 16px;
            }

            .song-form-card {
                padding: 16px;
            }
        }
    </style>
</head>

<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="song-page">
            <div class="song-header">
                <h2>Add New Song</h2>
                <div class="song-subtitle">Upload audio, connect artist/album, and publish it instantly.</div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        showNotification('error', '<?= addslashes(htmlspecialchars($error)) ?>');
                    });
                </script>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="song-form-card">

                <!-- TITLE -->
                <div class="mb-3">
                    <label class="form-label">Title *</label>
                    <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" placeholder="Enter song title" required>
                </div>

                <!-- ARTIST -->
                <div class="mb-3">
                    <label class="form-label">Artist *</label>
                    <select name="artist_id" class="form-select" required>
                        <option value="">Select artist</option>
                        <?php
                        $artists = $pdo->query("SELECT id, name FROM artists ORDER BY name")->fetchAll();
                        foreach ($artists as $a):
                            ?>
                            <option value="<?= $a['id'] ?>" <?= ((int) ($_POST['artist_id'] ?? 0) === (int) $a['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($a['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- ALBUM -->
                <div class="mb-3">
                    <label class="form-label">Album (Optional)</label>
                    <select name="album_id" class="form-select">
                        <option value="">None</option>
                        <?php
                        $albums = $pdo->query("SELECT id, name FROM albums ORDER BY name")->fetchAll();
                        foreach ($albums as $al):
                            ?>
                            <option value="<?= $al['id'] ?>" <?= ((int) ($_POST['album_id'] ?? 0) === (int) $al['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($al['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- AUDIO -->
                <div class="mb-3">
                    <label class="form-label">Audio File *</label>
                    <input type="file" name="audio_file" class="form-control" accept="audio/*" required>
                </div>

                <!-- COVER -->
                <div class="mb-3">
                    <label class="form-label">Song Cover Image (Optional)</label>
                    <input type="file" name="cover_image" class="form-control" accept="image/*">
                </div>

                <div class="actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check2-circle me-1"></i> Save Song
                    </button>
                    <a href="songs.php" class="btn btn-secondary">
                        <i class="bi bi-x-circle me-1"></i> Cancel
                    </a>
                </div>

            </form>
        </div>
    </div>

</body>

</html>


