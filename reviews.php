<?php
$page_title = 'Provider Reviews';
require_once '../config/db.php';
require_once '../config/auth.php';

requireLogin();

$role = $_SESSION['user_role'] ?? 'user';
$user_id = (int)($_SESSION['user_id'] ?? 0);
if ($role !== 'provider') {
    header('Location: ../dashboard.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM service_providers WHERE user_id = ?");
$stmt->execute([$user_id]);
$provider = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
$provider_id = (int)($provider['provider_id'] ?? 0);
if (!$provider_id) {
    header('Location: manage_services.php');
    exit;
}

$reviewsStmt = $pdo->prepare("SELECT f.rating, f.comments, f.feedback_date, u.full_name FROM feedback f JOIN users u ON u.user_id = f.user_id WHERE f.provider_id = ? ORDER BY f.feedback_date DESC");
$reviewsStmt->execute([$provider_id]);
$reviews = $reviewsStmt->fetchAll(PDO::FETCH_ASSOC);

$statsStmt = $pdo->prepare("SELECT COALESCE(AVG(rating), 0) AS avg_rating, COUNT(*) AS total_reviews FROM feedback WHERE provider_id = ?");
$statsStmt->execute([$provider_id]);
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC) ?: ['avg_rating' => 0, 'total_reviews' => 0];

$avg_rating = round((float)($stats['avg_rating'] ?? 0), 1);
$total_reviews = (int)($stats['total_reviews'] ?? 0);
$latest_review = $reviews[0]['feedback_date'] ?? null;
$positive_reviews = 0;
foreach ($reviews as $review_row) {
    if ((int)($review_row['rating'] ?? 0) >= 4) {
        $positive_reviews++;
    }
}

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
<style>
:root{
  --ink:#0D0B1A;--cream:#F4F2FF;--navy:#1a1a6e;--violet:#6a0dad;--pl:#3b0f8c;
  --gold:#E8A838;--gold2:#F5C76A;--muted:#8A8799;--border:rgba(106,13,173,.11);
  --ok:#059669;--ok-bg:#d1fae5;--ff-d:'Cormorant Garamond',Georgia,serif;--ff-b:'DM Sans',sans-serif;
  --r:12px;--sh:0 2px 16px rgba(13,11,26,.06);
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{background:var(--cream);font-family:var(--ff-b);color:var(--ink)}

.rv-hero{background:linear-gradient(110deg,var(--navy) 0%,#2D0E7A 55%,var(--pl) 100%);padding:44px 0 0;position:relative;overflow:hidden}
.rv-hero::before{content:'';position:absolute;inset:0;background-image:radial-gradient(circle,rgba(255,255,255,.035) 1px,transparent 1px);background-size:24px 24px;pointer-events:none}
.rv-hero::after{content:'REVIEWS';position:absolute;right:-10px;bottom:-20px;font-family:var(--ff-d);font-size:7rem;font-weight:300;color:rgba(255,255,255,.04);letter-spacing:.12em;pointer-events:none;white-space:nowrap}
.rv-inner{max-width:1200px;margin:0 auto;padding:0 32px;position:relative;z-index:2}
.rv-bc{display:flex;align-items:center;gap:8px;font-size:12px;color:rgba(255,255,255,.35);margin-bottom:20px}
.rv-bc a{color:rgba(255,255,255,.35)!important;text-decoration:none!important}
.rv-bc a:hover{color:var(--gold)!important}
.rv-bc .cur{color:var(--gold)}
.rv-hero-top{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;flex-wrap:wrap;padding-bottom:28px}
.rv-title{font-family:var(--ff-d);font-size:clamp(2rem,4vw,3rem);font-weight:300;color:#fff;line-height:1.1}
.rv-title em{font-style:italic;color:var(--gold2)}
.rv-sub{font-size:13px;font-weight:300;color:rgba(255,255,255,.4);margin-top:8px;max-width:720px}
.rv-hero-btn{display:inline-flex;align-items:center;gap:8px;font-size:12px;font-weight:700;letter-spacing:.09em;text-transform:uppercase;padding:12px 22px;border-radius:8px;background:#fff;color:var(--navy)!important;text-decoration:none!important;box-shadow:0 4px 18px rgba(0,0,0,.18);transition:all .2s;white-space:nowrap}
.rv-hero-btn:hover{background:#eef1ff;transform:translateY(-2px)}
.rv-stats{display:grid;grid-template-columns:repeat(4,1fr);background:rgba(255,255,255,.06);border-top:1px solid rgba(255,255,255,.08);border-radius:var(--r) var(--r) 0 0;overflow:hidden}
.rv-hstat{display:flex;align-items:center;gap:14px;padding:20px 24px;border-right:1px solid rgba(255,255,255,.07)}
.rv-hstat:last-child{border-right:none}
.rv-hstat-ico{font-size:24px;opacity:.7}
.rv-hstat-num{font-family:var(--ff-d);font-size:1.8rem;font-weight:500;color:#fff;line-height:1}
.rv-hstat-lbl{font-size:11px;color:rgba(255,255,255,.4);margin-top:3px;letter-spacing:.05em;text-transform:uppercase}

.rv-body{max-width:1200px;margin:0 auto;padding:28px 32px 70px}
.rv-layout{display:grid;grid-template-columns:minmax(0,1.55fr) 320px;gap:22px;align-items:start}
.rv-card{background:#fff;border:1px solid var(--border);border-radius:var(--r);box-shadow:var(--sh);overflow:hidden;margin-bottom:18px}
.rv-card-head{padding:18px 22px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;gap:12px;background:linear-gradient(180deg,#fff 0%,#fcfbff 100%)}
.rv-card-title{font-family:var(--ff-d);font-size:1.3rem;font-weight:500;color:var(--navy)}
.rv-card-title em{color:var(--violet);font-style:italic}
.rv-card-badge{font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--muted)}
.rv-list{padding:4px 0}
.rv-item{padding:20px 22px;border-top:1px solid var(--border)}
.rv-item:first-child{border-top:none}
.rv-top{display:flex;justify-content:space-between;gap:12px;align-items:center;margin-bottom:10px;flex-wrap:wrap}
.rv-name{font-size:14px;font-weight:700;color:var(--ink)}
.rv-stars{display:inline-flex;gap:2px;color:var(--gold);font-size:15px;letter-spacing:1px}
.rv-text{font-size:13px;line-height:1.8;color:var(--muted)}
.rv-date{margin-top:10px;font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.08em}
.rv-empty{padding:34px 22px;text-align:center;color:var(--muted);font-size:13px;line-height:1.7}
.rv-side-block{padding:22px}
.rv-mini-stat{padding:14px 0;border-top:1px solid var(--border)}
.rv-mini-stat:first-child{border-top:none;padding-top:0}
.rv-mini-label{font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:6px}
.rv-mini-value{font-size:14px;font-weight:600;color:var(--ink)}
.rv-note{font-size:13px;line-height:1.7;color:var(--muted)}

@media(max-width:1080px){.rv-layout{grid-template-columns:1fr}}
@media(max-width:760px){
  .rv-inner,.rv-body{padding-left:16px;padding-right:16px}
  .rv-stats{grid-template-columns:1fr 1fr}
}
@media(max-width:520px){.rv-stats{grid-template-columns:1fr}}
</style>

<div class="rv-hero">
  <div class="rv-inner">
    <div class="rv-bc">
      <a href="../dashboard.php">Dashboard</a>
      <span>/</span>
      <a href="profile.php">Profile</a>
      <span>/</span>
      <span class="cur">Reviews</span>
    </div>
    <div class="rv-hero-top">
      <div>
        <h1 class="rv-title">Client <em>Reviews</em></h1>
        <p class="rv-sub">See the feedback clients have left for your service in the same dashboard style as the rest of your provider pages.</p>
      </div>
      <a href="profile.php" class="rv-hero-btn">View Profile</a>
    </div>
    <!-- Stats strip removed -->
  </div>
</div>

<div class="rv-body">
  <div class="rv-layout">
    <section>
      <div class="rv-card">
        <div class="rv-card-head">
          <div class="rv-card-title">Review <em>List</em></div>
          <div class="rv-card-badge">Client Feedback</div>
        </div>
        <?php if (empty($reviews)): ?>
          <div class="rv-empty">No reviews yet.</div>
        <?php else: ?>
          <div class="rv-list">
            <?php foreach ($reviews as $review): ?>
              <div class="rv-item">
                <div class="rv-top">
                  <div class="rv-name"><?= htmlspecialchars($review['full_name']) ?></div>
                  <div class="rv-stars" aria-label="<?= (int)$review['rating'] ?> star rating">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                      <span><?= $i <= (int)$review['rating'] ? '&#9733;' : '&#9734;' ?></span>
                    <?php endfor; ?>
                  </div>
                </div>
                <div class="rv-text"><?= htmlspecialchars((string)$review['comments']) ?></div>
                <div class="rv-date"><?= date('d M Y', strtotime($review['feedback_date'])) ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <aside>
      <div class="rv-card">
        <div class="rv-card-head">
          <div class="rv-card-title">Review <em>Summary</em></div>
          <div class="rv-card-badge">Overview</div>
        </div>
        <div class="rv-side-block">
          <div class="rv-mini-stat">
            <div class="rv-mini-label">Average Rating</div>
            <div class="rv-mini-value"><?= $avg_rating > 0 ? number_format($avg_rating, 1) . ' / 5' : 'No rating yet' ?></div>
          </div>
          <div class="rv-mini-stat">
            <div class="rv-mini-label">Positive Feedback</div>
            <div class="rv-mini-value"><?= $positive_reviews ?> review<?= $positive_reviews === 1 ? '' : 's' ?> with 4+ stars</div>
          </div>
          <div class="rv-mini-stat">
            <div class="rv-mini-label">Latest Activity</div>
            <div class="rv-mini-value"><?= $latest_review ? date('d M Y', strtotime($latest_review)) : 'No recent review' ?></div>
          </div>
        </div>
      </div>

      <div class="rv-card">
        <div class="rv-card-head">
          <div class="rv-card-title">Dashboard <em>Note</em></div>
          <div class="rv-card-badge">Consistent View</div>
        </div>
        <div class="rv-side-block">
          <p class="rv-note">Reviews now sit inside the same provider dashboard rhythm as your profile, payments, service management, and booking pages so the whole provider side feels uniform.</p>
        </div>
      </div>
    </aside>
  </div>
</div>
<?php require_once '../includes/footer.php'; ?>
