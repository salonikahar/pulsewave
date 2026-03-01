<?php
session_start();
require_once 'config/db.php';
require_once 'config/razorpay.php';
require_once 'includes/premium_check.php';
require_once __DIR__ . '/includes/url_helper.php';

$BASE_URL = getBaseUrl();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Check if already premium - redirect to download
if (isPremiumUser($_SESSION['user_id'])) {
    $songId = isset($_GET['song_id']) ? (int) $_GET['song_id'] : 0;
    if ($songId > 0) {
        header('Location: ' . $BASE_URL . '/api/download.php?song_id=' . $songId);
    } else {
        header('Location: ' . $BASE_URL . '/index.php');
    }
    exit;
}

$userId = $_SESSION['user_id'];
$songId = isset($_GET['song_id']) ? (int) $_GET['song_id'] : 0;

if ($songId <= 0) {
    die('Invalid song ID');
}

// Get song details
$stmt = $pdo->prepare("SELECT title FROM songs WHERE id = ?");
$stmt->execute([$songId]);
$song = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$song) {
    die('Song not found');
}

$userStmt = $pdo->prepare("SELECT username, email FROM users WHERE id = ?");
$userStmt->execute([$userId]);
$userDetails = $userStmt->fetch(PDO::FETCH_ASSOC) ?: ['username' => 'PulseWave User', 'email' => ''];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Premium Upgrade - PulseWave</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/sidebar.css">
    <link rel="stylesheet" href="assets/css/notification.css">
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script src="assets/js/notification.js"></script>
    <style>
        :root {
            --accent: #ff8a2d;
            --accent-soft: #ffb067;
            --text: #f4f8ff;
        }

        body {
            margin: 0;
            min-height: 100vh;
            color: #f4f8ff;
            font-family: "Space Grotesk", "Segoe UI", sans-serif;
            background:
                radial-gradient(1000px 400px at 85% 0%, rgba(255, 138, 45, 0.2), transparent 65%),
                radial-gradient(900px 380px at 0% 15%, rgba(55, 201, 255, 0.14), transparent 60%),
                linear-gradient(180deg, #090d19, #10182d);
        }

        .main-content {
            margin-left: 280px;
            padding: 96px 28px 30px;
            min-height: 100vh;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }

        .upgrade-wrap {
            max-width: 1100px;
            margin: 0 auto;
        }

        .upgrade-header {
            margin-bottom: 20px;
        }

        .upgrade-header h1 {
            margin: 0;
            font-size: clamp(1.8rem, 2.8vw, 2.5rem);
            font-weight: 700;
        }

        .upgrade-header p {
            margin-top: 8px;
            color: #b8c2de;
        }

        .premium-card,
        .benefits-card {
            background: linear-gradient(145deg, rgba(20, 29, 51, 0.96), rgba(14, 22, 40, 0.92));
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 18px;
            box-shadow: 0 16px 34px rgba(4, 8, 20, 0.45);
            height: 100%;
        }

        .premium-card {
            padding: 26px;
            box-shadow: 0 18px 34px rgba(2, 8, 26, 0.45), inset 0 0 0 1px rgba(61, 99, 156, 0.1);
        }

        .song-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 138, 45, 0.14);
            border: 1px solid rgba(255, 138, 45, 0.32);
            color: #ffd9b7;
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 0.8rem;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            margin-bottom: 14px;
        }

        .premium-card h2 {
            margin: 0 0 12px;
            font-weight: 700;
            font-size: 1.8rem;
        }

        .premium-card p {
            color: #b8c2de;
            font-size: 1rem;
            margin-bottom: 10px;
        }

        .song-title {
            color: #fff;
        }

        .pricing-strip {
            margin-top: 16px;
            margin-bottom: 20px;
            padding: 16px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            text-align: center;
        }

        .price-main {
            font-size: 2.3rem;
            font-weight: 700;
            color: #fff;
            line-height: 1.1;
            margin: 0;
        }

        .price-sub {
            margin: 8px 0 0;
            color: #b8c2de;
        }

        .pay-btn {
            width: 100%;
            border: 0;
            border-radius: 12px;
            padding: 14px 20px;
            font-size: 1.15rem;
            font-weight: 700;
            color: #130d06;
            background: linear-gradient(135deg, #ff8a2d, #ffb067);
            box-shadow: 0 12px 24px rgba(255, 138, 45, 0.25);
            transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
        }

        .pay-btn:hover {
            transform: translateY(-2px);
            filter: brightness(1.03);
            box-shadow: 0 14px 28px rgba(255, 138, 45, 0.35);
        }

        .pay-btn:active {
            transform: translateY(0);
        }

        .benefits-card {
            padding: 24px;
            min-height: 100%;
        }

        .benefits-card h3 {
            margin: 0 0 14px;
            font-size: 1.25rem;
            color: #fff;
        }

        .benefits-list {
            list-style: none;
            margin: 0;
            padding: 0;
            display: grid;
            gap: 12px;
        }

        .benefits-list li {
            display: flex;
            align-items: start;
            gap: 10px;
            color: #b8c2de;
            line-height: 1.45;
        }

        .benefits-list i {
            color: #ffb067;
            margin-top: 2px;
        }

        @media (max-width: 992px) {
            .main-content {
                margin-left: 0;
                padding: 88px 16px 20px;
                border-top: none;
            }
        }
    </style>
</head>
<body>
    <?php include 'partials/header.php'; ?>
    <?php include 'partials/sidebar.php'; ?>

    <div class="main-content">
        <div class="upgrade-wrap">
            <div class="upgrade-header">
                <h1>Upgrade to Premium</h1>
                <p>Complete one secure payment and unlock instant downloads for this track.</p>
            </div>

            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="premium-card">
                        <span class="song-badge">
                            <i class="bi bi-music-note-beamed"></i> Download locked
                        </span>

                        <h2>Download <span class="song-title">"<?= htmlspecialchars($song['title']) ?>"</span></h2>

                        <p>You're one step away from premium access. Get unlimited downloads and ad-free listening.</p>

                        <div class="pricing-strip">
                            <p class="price-main">&#8377;99<span style="font-size:1.15rem;font-weight:600;">/month</span></p>
                            <p class="price-sub">Cancel anytime</p>
                        </div>

                        <button id="rzp-button1" class="pay-btn">
                            <i class="bi bi-credit-card me-2"></i> Pay with Razorpay
                        </button>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="benefits-card">
                        <h3>What you get</h3>
                        <ul class="benefits-list">
                            <li><i class="bi bi-check-circle-fill"></i> Unlimited song downloads</li>
                            <li><i class="bi bi-check-circle-fill"></i> Ad-free music experience</li>
                            <li><i class="bi bi-check-circle-fill"></i> Full library and premium-only features</li>
                            <li><i class="bi bi-check-circle-fill"></i> Fast support and secure checkout</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('rzp-button1').onclick = function(e) {
            e.preventDefault();

            // Create order first
            fetch('payment/create_order.php')
                .then(response => response.json())
                .then(orderData => {
                    var options = {
                        "key": "<?= RAZORPAY_KEY_ID ?>",
                        "amount": orderData.amount,
                        "currency": "INR",
                        "name": "PulseWave",
                        "description": "Premium Subscription",
                        "image": "assets/default-playlist.png",
                        "order_id": orderData.order_id,
                        "handler": function(response) {
                            // Payment success callback
                            fetch('payment/verify_payment.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                },
                                body: JSON.stringify({
                                    razorpay_order_id: response.razorpay_order_id,
                                    razorpay_payment_id: response.razorpay_payment_id,
                                    razorpay_signature: response.razorpay_signature
                                })
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    showNotification('success', 'Payment successful! You are now a Premium member.');
                                    window.location.href = 'api/download.php?song_id=<?= $songId ?>';
                                } else {
                                    showNotification('error', 'Payment verification failed: ' + (data.error || 'Please contact support.'));
                                }
                            });
                        },
                        "prefill": {
                            "name": <?= json_encode($userDetails['username']) ?>,
                            "email": <?= json_encode($userDetails['email']) ?>
                        },
                        "theme": {
                            "color": "#ff8a2d"
                        }
                    };

                    var rzp1 = new Razorpay(options);
                    rzp1.open();
                })
                .catch(error => {
                    console.error('Error creating order:', error);
                    showNotification('error', 'Error creating payment order. Please try again.');
                });
        };
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/sidebar.js"></script>
</body>
</html>
