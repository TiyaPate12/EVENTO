<?php
$page_title = "Feedback";
$base = "../";

require_once '../config/db.php';
require_once '../config/auth.php';

requireLogin();
requireUser();

$user_id = (int)($_SESSION['user_id'] ?? 0);
$provider_id = (int)($_GET['provider_id'] ?? $_POST['provider_id'] ?? 0);
$event_id = (int)($_GET['event_id'] ?? $_POST['event_id'] ?? 0);

$booking = [];
if ($provider_id > 0 && $event_id > 0) {
    $stmt = $pdo->prepare("
        SELECT
            b.booking_id,
            b.booking_status,
            sp.service_type,
            u.full_name AS provider_name,
            e.event_name
        FROM bookings b
        JOIN events e ON e.event_id = b.event_id
        JOIN service_providers sp ON sp.provider_id = b.provider_id
        JOIN users u ON u.user_id = sp.user_id
        WHERE b.provider_id = ?
          AND e.event_id = ?
          AND e.user_id = ?
          AND b.booking_status = 'Approved'
        LIMIT 1
    ");
    $stmt->execute([$provider_id, $event_id, $user_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

if (!$booking) {
    header("Location: bookings.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = (int)($_POST['rating'] ?? 0);
    $comments = trim((string)($_POST['comments'] ?? ''));

    if ($rating < 1 || $rating > 5) {
        $error = 'Please select a rating between 1 and 5.';
    } elseif ($comments === '') {
        $error = 'Please write a short review.';
    } else {
        $exists = $pdo->prepare("SELECT feedback_id FROM feedback WHERE booking_id = ? LIMIT 1");
        $exists->execute([(int)$booking['booking_id']]);
        if ($exists->fetch()) {
            $error = 'Feedback already submitted for this booking.';
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO feedback (booking_id, user_id, provider_id, rating, comments, feedback_date)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([(int)$booking['booking_id'], $user_id, $provider_id, $rating, $comments]);
            header("Location: Feedback.php?provider_id={$provider_id}&event_id={$event_id}&done=1");
            exit;
        }
    }
}

if (isset($_GET['done'])) {
    $success = 'Feedback submitted successfully.';
}

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<style>
body { background:#F4F2FF; }
.fb-wrap { max-width: 760px; margin: 0 auto; padding: 34px 24px 60px; }
.fb-card {
  background:#fff; border:1px solid rgba(106,13,173,.12); border-radius:18px; box-shadow:0 12px 34px rgba(106,13,173,.08);
  overflow:hidden;
}
.fb-head { padding:22px 24px; border-bottom:1px solid rgba(106,13,173,.10); }
.fb-title { font-family:var(--ff-display); font-size:clamp(2rem,4vw,2.8rem); font-weight:300; color:#0D0B1A; }
.fb-title em { color:#6a0dad; font-style:italic; }
.fb-sub { font-size:13px; color:#8A8799; margin-top:8px; }
.fb-body { padding:24px; }
.fb-alert { padding:14px 16px; border-radius:14px; margin-bottom:18px; font-size:13.5px; font-weight:600; }
.fb-alert.ok { background:#d1fae5; color:#059669; }
.fb-alert.err { background:#fee2e2; color:#dc2626; }
.fb-meta { display:grid; grid-template-columns:repeat(2,1fr); gap:14px; margin-bottom:20px; }
.fb-meta-box { padding:14px 16px; border-radius:14px; background:#faf8ff; border:1px solid rgba(106,13,173,.10); }
.fb-meta-box strong { display:block; font-size:11px; color:#8A8799; letter-spacing:.1em; text-transform:uppercase; margin-bottom:6px; }
.fb-meta-box span { color:#0D0B1A; font-weight:600; }
.fb-label { display:block; margin-bottom:8px; font-size:11px; color:#8A8799; text-transform:uppercase; letter-spacing:.1em; font-weight:700; }
.fb-stars { display:flex; gap:10px; margin-bottom:20px; flex-wrap:wrap; }
.fb-star-label {
  display:flex; align-items:center; justify-content:center; width:46px; height:46px; border-radius:50%;
  border:1px solid rgba(106,13,173,.12); background:#fff; cursor:pointer; font-size:18px;
}
.fb-star-label input { display:none; }
.fb-star-label.active { background:#fff7df; border-color:#E8A838; }
.fb-textarea {
  width:100%; min-height:150px; padding:14px 16px; border-radius:14px; background:#faf8ff; border:1px solid rgba(106,13,173,.12); resize:vertical;
}
.fb-actions { margin-top:18px; display:flex; gap:12px; flex-wrap:wrap; }
.fb-btn {
  display:inline-flex; align-items:center; justify-content:center; padding:12px 18px; border-radius:12px; border:none;
  background:linear-gradient(135deg,#1a1a6e,#6a0dad); color:#fff; text-decoration:none !important; font-size:12px; font-weight:700; letter-spacing:.08em; text-transform:uppercase;
}
.fb-link {
  display:inline-flex; align-items:center; justify-content:center; padding:12px 18px; border-radius:12px; border:1px solid rgba(106,13,173,.12);
  background:#fff; color:#6a0dad !important; text-decoration:none !important; font-size:12px; font-weight:700; letter-spacing:.08em; text-transform:uppercase;
}
@media (max-width: 640px) {
  .fb-wrap { padding-left:16px; padding-right:16px; }
  .fb-meta { grid-template-columns:1fr; }
}
</style>

<main class="fb-wrap">
  <section class="fb-card">
    <div class="fb-head">
      <div class="fb-title">Share <em>Feedback</em></div>
      <div class="fb-sub">Provider ke saath apna experience share kijiye.</div>
    </div>
    <div class="fb-body">
      <?php if ($success): ?>
        <div class="fb-alert ok"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="fb-alert err"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <div class="fb-meta">
        <div class="fb-meta-box">
          <strong>Provider</strong>
          <span><?= htmlspecialchars($booking['provider_name']) ?></span>
        </div>
        <div class="fb-meta-box">
          <strong>Service</strong>
          <span><?= htmlspecialchars($booking['service_type']) ?></span>
        </div>
      </div>

      <?php if (!$success): ?>
      <form method="POST">
        <input type="hidden" name="provider_id" value="<?= $provider_id ?>">
        <input type="hidden" name="event_id" value="<?= $event_id ?>">

        <label class="fb-label">Your Rating</label>
        <div class="fb-stars" id="ratingWrap">
          <?php for ($i = 1; $i <= 5; $i++): ?>
            <label class="fb-star-label" data-value="<?= $i ?>">
              <input type="radio" name="rating" value="<?= $i ?>" <?= ((int)($_POST['rating'] ?? 0) === $i) ? 'checked' : '' ?>>
              ★
            </label>
          <?php endfor; ?>
        </div>

        <label class="fb-label">Comments</label>
        <textarea class="fb-textarea" name="comments" placeholder="Write your experience here..."><?= htmlspecialchars($_POST['comments'] ?? '') ?></textarea>

        <div class="fb-actions">
          <button class="fb-btn" type="submit">Submit Feedback</button>
          <a class="fb-link" href="bookings.php">Back to Bookings</a>
        </div>
      </form>
      <?php else: ?>
        <div class="fb-actions">
          <a class="fb-link" href="bookings.php">Back to Bookings</a>
        </div>
      <?php endif; ?>
    </div>
  </section>
</main>

<script>
const starLabels = document.querySelectorAll('.fb-star-label');
function refreshStars() {
  const checked = document.querySelector('.fb-star-label input:checked');
  const selected = checked ? Number(checked.value) : 0;
  starLabels.forEach((label) => {
    label.classList.toggle('active', Number(label.dataset.value) <= selected);
  });
}
starLabels.forEach((label) => {
  label.addEventListener('click', () => {
    label.querySelector('input').checked = true;
    refreshStars();
  });
});
refreshStars();
</script>

<?php require_once '../includes/footer.php'; ?>
