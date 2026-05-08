<?php
/**
 * Payment Gateway Simulation Page
 * Simulates a payment gateway UI for demo purposes
 */
require_once '../includes/db.php';
requireLogin();

$order_id = $_GET['order'] ?? '';
if (!isset($_SESSION['pending_payment']) || $_SESSION['pending_payment']['order_id'] !== $order_id) {
    header('Location: fees.php');
    exit;
}
$pp     = $_SESSION['pending_payment'];
$amount = $pp['amount'];
$method = $pp['method'];

// Get fee details
$fee = $conn->query("SELECT f.*, c.course_name FROM fees f
    JOIN enrollments e ON f.enrollment_id=e.id
    JOIN courses c ON e.course_id=c.id
    WHERE f.id={$pp['fee_id']}")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Secure Payment — METI</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
.gateway-wrap { min-height:100vh; background:linear-gradient(135deg,#0d1b2a 0%,#003087 100%); display:flex; align-items:center; justify-content:center; padding:20px; }
.gateway-card { background:white; border-radius:20px; overflow:hidden; width:100%; max-width:480px; box-shadow:0 25px 60px rgba(0,0,0,0.4); }
.gateway-header { background:linear-gradient(135deg,#003087,#c8102e); color:white; padding:22px 28px; display:flex; align-items:center; gap:15px; }
.gateway-header .logo { width:48px; height:48px; background:rgba(255,255,255,0.15); border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:22px; }
.gateway-body { padding:28px; }
.amount-display { background:#f0f4ff; border-radius:14px; padding:20px; text-align:center; margin-bottom:24px; }
.amount-display .label { font-size:12px; color:var(--gray); text-transform:uppercase; letter-spacing:1px; margin-bottom:5px; }
.amount-display .amount { font-size:38px; font-weight:800; color:var(--primary-dark); }
.pay-method-tab { display:flex; gap:8px; margin-bottom:20px; flex-wrap:wrap; }
.pay-method-tab button { flex:1; min-width:80px; padding:10px 8px; border:2px solid #e9ecef; border-radius:10px; background:white; cursor:pointer; font-size:12px; font-weight:600; color:var(--gray); transition:all 0.2s; display:flex; flex-direction:column; align-items:center; gap:4px; }
.pay-method-tab button.active { border-color:var(--primary); color:var(--primary); background:#f0f4ff; }
.pay-method-tab button i { font-size:18px; }
.gateway-footer { background:#f8f9fa; padding:14px 28px; display:flex; justify-content:space-between; align-items:center; }
.secure-badge { display:flex; align-items:center; gap:6px; font-size:11px; color:var(--gray); }
.timer { font-size:13px; color:var(--danger); font-weight:700; }
</style>
</head>
<body>
<div class="gateway-wrap">
<div class="gateway-card">
    <div class="gateway-header">
        <div class="logo"><i class="fas fa-anchor"></i></div>
        <div>
            <div style="font-size:16px;font-weight:700;">METI Secure Payment</div>
            <div style="font-size:12px;opacity:0.8;">Cochin Shipyard Limited | Order: <?=htmlspecialchars($order_id)?></div>
        </div>
        <i class="fas fa-lock" style="margin-left:auto;font-size:18px;opacity:0.7;"></i>
    </div>

    <div class="gateway-body">
        <div class="amount-display">
            <div class="label">Amount to Pay</div>
            <div class="amount">₹<?=number_format($amount,2)?></div>
            <div style="font-size:12px;color:var(--gray);margin-top:4px;">
                <?=$fee?str_replace('_',' ',$fee['fee_type']).' — '.htmlspecialchars($fee['course_name']):''?>
            </div>
        </div>

        <!-- PAYMENT METHOD TABS -->
        <div class="pay-method-tab" id="methodTabs">
            <?php
            $methods = [
                ['UPI','fab fa-google-pay','UPI / QR'],
                ['Credit_Card','fas fa-credit-card','Credit Card'],
                ['Debit_Card','fas fa-credit-card','Debit Card'],
                ['Net_Banking','fas fa-university','Net Banking'],
                ['Wallet','fas fa-wallet','Wallet'],
            ];
            foreach($methods as $m):
            ?>
            <button onclick="selectMethod('<?=$m[0]?>',this)" class="<?=$method===$m[0]?'active':''?>">
                <i class="<?=$m[1]?>"></i><?=$m[2]?>
            </button>
            <?php endforeach; ?>
        </div>

        <!-- UPI FORM -->
        <div id="form_UPI" class="pay-form <?=$method!=='UPI'?'hidden':''?>">
            <div class="form-group">
                <label class="form-label"><i class="fas fa-at"></i> UPI ID / VPA</label>
                <input type="text" class="form-control" id="upi_id" placeholder="yourname@upi" value="">
                <small class="text-muted">e.g. 9876543210@paytm, name@okaxis</small>
            </div>
            <div style="text-align:center;margin:15px 0;color:var(--gray);font-size:13px;">— OR —</div>
            <div style="text-align:center;">
                <div style="background:#f8f9fa;border-radius:14px;padding:20px;display:inline-block;">
                    <div style="width:120px;height:120px;background:linear-gradient(135deg,#003087,#c8102e);border-radius:10px;display:flex;align-items:center;justify-content:center;margin:0 auto 10px;">
                        <i class="fas fa-qrcode" style="font-size:60px;color:white;opacity:0.4;"></i>
                    </div>
                    <div style="font-size:11px;color:var(--gray);">Scan QR with any UPI app</div>
                </div>
            </div>
        </div>

        <!-- CARD FORM -->
        <div id="form_Credit_Card" class="pay-form <?=$method!=='Credit_Card'?'hidden':''?>">
            <div class="form-group">
                <label class="form-label">Card Number</label>
                <input type="text" class="form-control" placeholder="1234 5678 9012 3456" maxlength="19" id="card_number"
                       oninput="formatCardNumber(this)">
            </div>
            <div class="form-group">
                <label class="form-label">Cardholder Name</label>
                <input type="text" class="form-control" placeholder="As printed on card">
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
                <div class="form-group">
                    <label class="form-label">Expiry (MM/YY)</label>
                    <input type="text" class="form-control" placeholder="MM/YY" maxlength="5">
                </div>
                <div class="form-group">
                    <label class="form-label">CVV</label>
                    <input type="password" class="form-control" placeholder="•••" maxlength="4">
                </div>
            </div>
        </div>

        <!-- DEBIT CARD FORM (same as credit) -->
        <div id="form_Debit_Card" class="pay-form <?=$method!=='Debit_Card'?'hidden':''?>">
            <div class="form-group">
                <label class="form-label">Card Number</label>
                <input type="text" class="form-control" placeholder="1234 5678 9012 3456" maxlength="19" oninput="formatCardNumber(this)">
            </div>
            <div class="form-group">
                <label class="form-label">Cardholder Name</label>
                <input type="text" class="form-control" placeholder="As printed on card">
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
                <div class="form-group"><label class="form-label">Expiry</label><input type="text" class="form-control" placeholder="MM/YY" maxlength="5"></div>
                <div class="form-group"><label class="form-label">CVV</label><input type="password" class="form-control" placeholder="•••" maxlength="4"></div>
            </div>
        </div>

        <!-- NET BANKING -->
        <div id="form_Net_Banking" class="pay-form <?=$method!=='Net_Banking'?'hidden':''?>">
            <div class="form-group">
                <label class="form-label">Select Bank</label>
                <select class="form-control">
                    <option>SBI</option><option>HDFC Bank</option><option>ICICI Bank</option>
                    <option>Axis Bank</option><option>Canara Bank</option><option>Bank of Baroda</option>
                    <option>Union Bank</option><option>Federal Bank</option><option>South Indian Bank</option>
                    <option>Other</option>
                </select>
            </div>
        </div>

        <!-- WALLET -->
        <div id="form_Wallet" class="pay-form <?=$method!=='Wallet'?'hidden':''?>">
            <div class="form-group">
                <label class="form-label">Select Wallet</label>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                    <?php foreach(['Paytm','PhonePe','Amazon Pay','Mobikwik','FreeCharge','Airtel Money'] as $w): ?>
                    <label style="display:flex;align-items:center;gap:10px;padding:12px;border:2px solid #e9ecef;border-radius:10px;cursor:pointer;">
                        <input type="radio" name="wallet_sel" value="<?=$w?>"> <?=$w?>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- TIMER -->
        <div style="text-align:center;margin:15px 0;">
            <span class="timer">Session expires in: <span id="timer">10:00</span></span>
        </div>

        <!-- PAY BUTTON -->
        <button class="btn btn-primary" id="payBtn" style="width:100%;padding:16px;font-size:16px;font-weight:700;"
                onclick="processPayment()">
            <i class="fas fa-lock"></i> Pay ₹<?=number_format($amount,2)?> Securely
        </button>

        <div id="payLoading" style="display:none;text-align:center;margin-top:20px;">
            <div style="border:4px solid #f3f3f3;border-top:4px solid var(--primary);border-radius:50%;width:45px;height:45px;animation:spin 1s linear infinite;margin:0 auto 15px;"></div>
            <p style="font-weight:600;color:var(--primary);">Processing your payment...</p>
            <p style="font-size:12px;color:var(--gray);">Please do not close this window.</p>
        </div>
    </div>

    <div class="gateway-footer">
        <div class="secure-badge">
            <i class="fas fa-shield-alt" style="color:var(--success);"></i>
            256-bit SSL Encrypted | Secure Payment
        </div>
        <a href="fees.php" style="font-size:13px;color:var(--danger);">
            <i class="fas fa-times"></i> Cancel
        </a>
    </div>
</div>
</div>

<style>
.hidden { display:none !important; }
@keyframes spin { to { transform:rotate(360deg); } }
</style>
<script>
var selectedMethod = '<?=htmlspecialchars($method)?>';

function selectMethod(method, btn) {
    selectedMethod = method;
    document.querySelectorAll('.pay-form').forEach(f => f.classList.add('hidden'));
    document.querySelectorAll('#methodTabs button').forEach(b => b.classList.remove('active'));
    var form = document.getElementById('form_' + method);
    if (form) form.classList.remove('hidden');
    btn.classList.add('active');
}

function formatCardNumber(el) {
    var v = el.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
    var matches = v.match(/\d{4,16}/g);
    var match = matches && matches[0] || '';
    var parts = [];
    for (var i = 0, len = match.length; i < len; i += 4) {
        parts.push(match.substring(i, i + 4));
    }
    el.value = parts.length ? parts.join(' ') : v;
}

function processPayment() {
    document.getElementById('payBtn').style.display = 'none';
    document.getElementById('payLoading').style.display = 'block';

    // Simulate payment processing (3 seconds)
    setTimeout(function() {
        var txnId = 'TXN' + Date.now();
        fetch('../php/payment_handler.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'action=process&order_id=<?=urlencode($order_id)?>&transaction_id=' + txnId + '&status=Success'
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                window.location = data.redirect;
            } else {
                alert(data.message);
                document.getElementById('payBtn').style.display = 'block';
                document.getElementById('payLoading').style.display = 'none';
            }
        });
    }, 2500);
}

// Session timer (10 minutes)
var seconds = 600;
var timerEl = document.getElementById('timer');
var countdown = setInterval(function() {
    seconds--;
    var m = Math.floor(seconds / 60);
    var s = seconds % 60;
    timerEl.textContent = (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
    if (seconds <= 0) {
        clearInterval(countdown);
        alert('Session expired. Please try again.');
        window.location = 'fees.php?expired=1';
    }
}, 1000);
</script>
</body></html>
