<?php
session_start();
require_once 'config/db.php';
require_once 'includes/premium_check.php';
require_once __DIR__ . '/includes/url_helper.php';

// Prevent browser caching to ensure fresh premium status
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

$BASE_URL = getBaseUrl();
$userLoggedIn = isset($_SESSION['user_id']);
$userPremium = false;
$premiumExpiry = null;
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $userLoggedIn && isset($_POST['cancel_premium'])) {
    try {
        expirePremium($_SESSION['user_id']);
        $_SESSION['is_premium'] = 0;
        $success = 'Premium subscription canceled successfully.';
    } catch (Throwable $e) {
        error_log("Premium cancel error: " . $e->getMessage());
        $error = 'Unable to cancel premium right now. Please try again.';
    }
}

if ($userLoggedIn) {
    // Check and update premium status
    $userPremium = isPremiumUser($_SESSION['user_id']);
    $_SESSION['is_premium'] = $userPremium ? 1 : 0;
    if ($userPremium) {
        $premiumExpiry = getPremiumExpiryDate($_SESSION['user_id']);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Premium Plans - PulseWave</title>

    <link rel="icon" href="assets/default-playlist.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

    <link rel="stylesheet" href="<?php echo $BASE_URL; ?>/assets/css/player.css">
    <link rel="stylesheet" href="<?php echo $BASE_URL; ?>/assets/css/sidebar.css">
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>

    <script>
        const plans = {
            individual: { amount: 9900, name: 'Individual Plan' },
            family: { amount: 14900, name: 'Family Plan' },
            student: { amount: 5900, name: 'Student Plan' }
        };

        // Razorpay key from PHP config
        const razorpayKey = 'rzp_test_S7exiLPjO4j3XV';

        function initiatePayment(planType) {
            const plan = plans[planType];

            const paymentChoice = prompt('Choose payment method:\n1. UPI (Recommended)\n2. Cards\n\nEnter 1 or 2:');
            if (paymentChoice !== '1' && paymentChoice !== '2') {
                showNotification('error', 'Please choose a valid payment method (1 or 2).');
                return;
            }

            fetch('payment/create_order.php?plan=' + planType)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('HTTP error! status: ' + response.status);
                    }
                    return response.json();
                })
                .then(orderData => {
                    const options = {
                        "key": razorpayKey,
                        "amount": orderData.amount,
                        "currency": "INR",
                        "name": "PulseWave",
                        "description": plan.name,
                        "image": "assets/default-playlist.png",
                        "order_id": orderData.order_id,
                        "handler": function (response) {
                            verifyPayment(response, planType);
                        },
                        "prefill": {
                            "name": "User Name",
                            "email": "user@example.com"
                        },
                        "theme": {
                            "color": "#ff8a2d"
                        }
                    };

                    if (paymentChoice === '1') {
                        options.config = {
                            display: {
                                language: 'en',
                                hide: [
                                    { method: 'card' },
                                    { method: 'netbanking' },
                                    { method: 'wallet' }
                                ]
                            }
                        };
                    } else if (paymentChoice === '2') {
                        options.config = {
                            display: {
                                language: 'en',
                                hide: [
                                    { method: 'upi' },
                                    { method: 'netbanking' },
                                    { method: 'wallet' }
                                ]
                            }
                        };
                    }

                    const rzp = new Razorpay(options);
                    rzp.open();
                })
                .catch(error => {
                    console.error('Error creating order:', error);
                    showNotification('error', 'Error creating payment order. Please try again. Error: ' + error.message);
                });
        }

        function verifyPayment(response, planType) {
            showNotification('info', 'Verifying payment...');

            fetch('payment/verify_payment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    razorpay_order_id: response.razorpay_order_id,
                    razorpay_payment_id: response.razorpay_payment_id,
                    razorpay_signature: response.razorpay_signature,
                    plan_type: planType
                })
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('success', 'Payment successful! Welcome to Premium!');
                        location.reload();
                    } else {
                        showNotification('error', 'Payment verification failed: ' + (data.error || 'Please contact support.'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('error', 'An error occurred. Please try again.');
                });
        }

        window.initiatePayment = initiatePayment;
        window.verifyPayment = verifyPayment;
    </script>

    <style>
        :root {
            --accent: #ff8a2d;
            --accent-soft: #ffb067;
            --text: #f4f8ff;
        }

        body {
            margin: 0;
            min-height: 100vh;
            color: var(--text);
            font-family: "Space Grotesk", "Segoe UI", sans-serif;
            background:
                radial-gradient(1000px 420px at 85% 0%, rgba(255, 138, 45, 0.2), transparent 65%),
                radial-gradient(900px 390px at 0% 15%, rgba(55, 201, 255, 0.14), transparent 60%),
                linear-gradient(180deg, #090d19, #10182d);
        }

        .main-content {
            margin-left: 280px;
            padding: 96px 28px 40px;
            min-height: 100vh;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }

        .premium-shell {
            max-width: 1180px;
            margin: 0 auto;
        }

        .premium-hero {
            padding: 6px 0 24px;
        }

        .premium-hero h1 {
            margin: 0;
            font-size: clamp(2rem, 3vw, 3rem);
            font-weight: 800;
            letter-spacing: 0.01em;
        }

        .premium-hero p {
            margin: 10px 0 0;
            color: #b8c2de;
            font-size: 1.1rem;
        }

        .plan-card {
            background: linear-gradient(145deg, rgba(20, 29, 51, 0.96), rgba(14, 22, 40, 0.92));
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 18px;
            box-shadow: 0 16px 34px rgba(4, 8, 20, 0.45);
            color: var(--text);
            height: 100%;
            transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
            overflow: hidden;
        }

        .plan-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 38px rgba(4, 8, 20, 0.55);
            border-color: rgba(255, 176, 103, 0.45);
        }

        .plan-card.premium {
            border-color: rgba(255, 138, 45, 0.55);
            box-shadow: 0 18px 36px rgba(255, 138, 45, 0.15);
            position: relative;
        }

        .plan-card.premium::before {
            content: "Most Popular";
            position: absolute;
            top: 14px;
            right: 14px;
            background: rgba(255, 138, 45, 0.18);
            border: 1px solid rgba(255, 176, 103, 0.5);
            color: #ffd8bb;
            padding: 5px 11px;
            border-radius: 999px;
            font-size: 0.73rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 700;
        }

        .plan-card .card-body {
            padding: 24px;
        }

        .plan-card .card-title {
            font-size: 1.7rem;
            font-weight: 700;
            margin-bottom: 14px;
        }

        .price {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 14px;
            padding: 12px 14px;
            margin-bottom: 16px;
        }

        .price .display-4 {
            font-size: 2.1rem;
            color: #fff;
        }

        .price .text-muted {
            color: #b8c2de !important;
        }

        .plan-note {
            color: #a9b6d8;
            margin-bottom: 14px;
        }

        .feature-list {
            list-style: none;
            padding: 0;
            margin: 0 0 18px;
            text-align: left;
        }

        .feature-list li {
            padding: 9px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            color: #c8d2eb;
            font-size: 0.98rem;
        }

        .feature-list li:last-child {
            border-bottom: none;
        }

        .feature-list li i {
            color: #ffb067;
            margin-right: 10px;
        }

        .btn-plan {
            width: 100%;
            border: 0;
            border-radius: 12px;
            padding: 13px 16px;
            font-size: 1.05rem;
            font-weight: 700;
            color: #130d06;
            background: linear-gradient(135deg, var(--accent), var(--accent-soft));
            box-shadow: 0 12px 24px rgba(255, 138, 45, 0.25);
            transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
        }

        .btn-plan:hover {
            transform: translateY(-2px);
            filter: brightness(1.03);
            box-shadow: 0 14px 28px rgba(255, 138, 45, 0.35);
        }

        .btn-plan:disabled {
            background: rgba(255, 255, 255, 0.12);
            color: rgba(255, 255, 255, 0.7);
            box-shadow: none;
            cursor: not-allowed;
        }

        .faq-wrap {
            margin-top: 26px;
        }

        .premium-status-box {
            background: linear-gradient(145deg, rgba(20, 29, 51, 0.96), rgba(14, 22, 40, 0.92));
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 14px;
            padding: 16px 18px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
        }

        .status-left {
            color: #c8d2eb;
        }

        .status-left strong {
            color: #fff;
        }

        .btn-cancel-premium {
            border: 1px solid rgba(255, 255, 255, 0.22);
            background: rgba(255, 255, 255, 0.06);
            color: #fff;
            border-radius: 10px;
            padding: 10px 14px;
            font-weight: 600;
        }

        .btn-cancel-premium:hover {
            background: rgba(255, 255, 255, 0.12);
        }

        .faq-wrap h2 {
            color: #f4f8ff;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .accordion-item {
            background: linear-gradient(145deg, rgba(20, 29, 51, 0.96), rgba(14, 22, 40, 0.92));
            border: 1px solid rgba(255, 255, 255, 0.12);
            margin-bottom: 10px;
            border-radius: 12px;
            overflow: hidden;
        }

        .accordion-button {
            background: transparent;
            color: #f4f8ff;
            font-weight: 600;
            box-shadow: none;
        }

        .accordion-button:not(.collapsed) {
            background: rgba(255, 255, 255, 0.05);
            color: #fff;
        }

        .accordion-button:focus {
            box-shadow: none;
        }

        .accordion-body {
            color: #b8c2de;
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

<script>
    const BASE_URL = "<?php echo $BASE_URL; ?>";
</script>

    <?php include 'partials/header.php'; ?>
    <?php include 'partials/sidebar.php'; ?>

    <div class="main-content" id="app-content">
        <div class="premium-shell">
            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($userLoggedIn && $userPremium): ?>
                <div class="premium-status-box">
                    <div class="status-left">
                        <strong>Premium is active</strong><br>
                        Valid until:
                        <?= $premiumExpiry ? htmlspecialchars(date('M d, Y h:i A', strtotime($premiumExpiry))) : 'N/A' ?>
                        (30 days from purchase)
                    </div>
                    <form method="POST" onsubmit="return confirm('Cancel premium now? You will lose premium access immediately.');">
                        <button type="submit" name="cancel_premium" class="btn-cancel-premium">
                            Cancel Premium
                        </button>
                    </form>
                </div>
            <?php endif; ?>

            <div class="premium-hero">
                <h1>Upgrade to Premium</h1>
                <p>Choose your plan and unlock unlimited downloads, ad-free listening, and premium features.</p>
            </div>

            <div class="row justify-content-center g-4">
                <div class="col-md-4">
                    <div class="card plan-card h-100">
                        <div class="card-body text-center">
                            <h3 class="card-title">Individual</h3>
                            <div class="price mb-3">
                                <span class="display-4 fw-bold">&#8377;99</span>
                                <span class="text-muted">/month</span>
                            </div>
                            <ul class="feature-list text-start">
                                <li><i class="bi bi-check-circle-fill"></i> Unlimited downloads</li>
                                <li><i class="bi bi-check-circle-fill"></i> Ad-free listening</li>
                                <li><i class="bi bi-check-circle-fill"></i> High-quality audio</li>
                                <li><i class="bi bi-check-circle-fill"></i> Offline playback</li>
                                <li><i class="bi bi-check-circle-fill"></i> Cancel anytime</li>
                            </ul>
                            <?php if ($userLoggedIn && $userPremium): ?>
                                <button class="btn-plan" disabled>Already Premium</button>
                            <?php elseif ($userLoggedIn): ?>
                                <button class="btn-plan" onclick="initiatePayment('individual')">Get Premium</button>
                            <?php else: ?>
                                <a href="login.php" class="btn-plan d-inline-flex justify-content-center text-decoration-none">Sign Up</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card plan-card premium h-100">
                        <div class="card-body text-center">
                            <h3 class="card-title">Family</h3>
                            <div class="price mb-3">
                                <span class="display-4 fw-bold">&#8377;149</span>
                                <span class="text-muted">/month</span>
                            </div>
                            <p class="plan-note">Up to 6 family members</p>
                            <ul class="feature-list text-start">
                                <li><i class="bi bi-check-circle-fill"></i> Everything in Individual</li>
                                <li><i class="bi bi-check-circle-fill"></i> Up to 6 accounts</li>
                                <li><i class="bi bi-check-circle-fill"></i> Family sharing</li>
                                <li><i class="bi bi-check-circle-fill"></i> Parental controls</li>
                                <li><i class="bi bi-check-circle-fill"></i> Block explicit content</li>
                            </ul>
                            <?php if ($userLoggedIn && $userPremium): ?>
                                <button class="btn-plan" disabled>Already Premium</button>
                            <?php elseif ($userLoggedIn): ?>
                                <button class="btn-plan" onclick="initiatePayment('family')">Get Family</button>
                            <?php else: ?>
                                <a href="login.php" class="btn-plan d-inline-flex justify-content-center text-decoration-none">Sign Up</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card plan-card h-100">
                        <div class="card-body text-center">
                            <h3 class="card-title">Student</h3>
                            <div class="price mb-3">
                                <span class="display-4 fw-bold">&#8377;59</span>
                                <span class="text-muted">/month</span>
                            </div>
                            <p class="plan-note">For eligible students</p>
                            <ul class="feature-list text-start">
                                <li><i class="bi bi-check-circle-fill"></i> Everything in Individual</li>
                                <li><i class="bi bi-check-circle-fill"></i> Student discount</li>
                                <li><i class="bi bi-check-circle-fill"></i> Hulu (ad-supported) included</li>
                                <li><i class="bi bi-check-circle-fill"></i> SHOWTIME included</li>
                                <li><i class="bi bi-check-circle-fill"></i> Special student perks</li>
                            </ul>
                            <?php if ($userLoggedIn && $userPremium): ?>
                                <button class="btn-plan" disabled>Already Premium</button>
                            <?php elseif ($userLoggedIn): ?>
                                <button class="btn-plan" onclick="initiatePayment('student')">Get Student</button>
                            <?php else: ?>
                                <a href="login.php" class="btn-plan d-inline-flex justify-content-center text-decoration-none">Sign Up</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="faq-wrap py-4">
                <h2 class="text-center mb-4">Frequently Asked Questions</h2>
                <div class="accordion" id="faqAccordion">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                How do I cancel my Premium subscription?
                            </button>
                        </h2>
                        <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                You can cancel your subscription anytime from your account settings. You'll continue to have
                                access to Premium features until the end of your billing period.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                Can I download songs for offline listening?
                            </button>
                        </h2>
                        <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Yes. With Premium, you can download unlimited songs and listen offline on your mobile and desktop.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                Is there a free trial?
                            </button>
                        </h2>
                        <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                We offer a 30-day free trial for new Premium subscribers. No commitment required.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'partials/player.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo $BASE_URL; ?>/assets/js/player.js"></script>
    <script src="<?php echo $BASE_URL; ?>/assets/js/sidebar.js?v=2"></script>
    <script src="<?php echo $BASE_URL; ?>/assets/js/spa.js"></script>
</body>

</html>
