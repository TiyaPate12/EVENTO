<?php
$page_title  = "Create Event";
$base        = "../";
$active_nav  = "create_event";
require_once '../config/db.php';
require_once '../config/auth.php';
requireLogin();
requireUser();

$error   = '';
$success = '';

$categories = [];

function ensureDefaultEventCategories(PDO $pdo): void {
    $count = (int)$pdo->query("SELECT COUNT(*) FROM event_categories")->fetchColumn();
    if ($count > 0) {
        return;
    }

    $defaults = [
        ['Wedding', 'Wedding ceremonies and receptions'],
        ['Birthday', 'Birthday parties and celebrations'],
        ['Corporate', 'Corporate meetings and conferences'],
        ['Anniversary', 'Anniversary celebrations'],
        ['Concert', 'Music concerts and live shows'],
        ['Festival', 'Cultural and social festivals'],
    ];

    $stmt = $pdo->prepare("INSERT INTO event_categories (category_name, description, status) VALUES (?, ?, 1)");
    foreach ($defaults as [$name, $description]) {
        $stmt->execute([$name, $description]);
    }
}

try {
    ensureDefaultEventCategories($pdo);
    $categories = $pdo->query("SELECT category_id, category_name FROM event_categories WHERE status = 1 ORDER BY category_name")->fetchAll();
} catch (PDOException $e) { $categories = []; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['event_name']    ?? '');
    $category_id = intval($_POST['category_id'] ?? 0);
    $date        = $_POST['event_date']         ?? '';
    $location    = trim($_POST['location']      ?? '');
    $guests      = intval($_POST['guest_count'] ?? 0);
    $budget      = floatval($_POST['budget']    ?? 0);
    $description = trim($_POST['description']   ?? '');
    $uid         = $_SESSION['user_id'];

    if ($name && $category_id && $date && $location) {
        try {
            $stmt = $pdo->prepare("INSERT INTO events (user_id, category_id, event_name, event_date, location, guests, status, notes, created_at) VALUES (?, ?, ?, ?, ?, ?, 'Planned', ?, NOW())");
            $stmt->execute([$uid, $category_id, $name, $date, $location, $guests, $description]);
            $event_id = $pdo->lastInsertId();

            if ($budget > 0) {
                try {
                    $pdo->prepare("INSERT INTO budgets (event_id, total_budget, used_budget) VALUES (?, ?, 0.00)")->execute([$event_id, $budget]);
                } catch (PDOException $e) {}
            }

            header("Location: ../user/search_services.php?event_id=$event_id&created=1");
            exit;
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    } else {
        $error = "Please fill in all required fields (Name, Type, Date, Location).";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($page_title) ?> — Evento</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/evento-global.css">
<style>
/* ════════════════════════════════════════
   RESET & BASE
════════════════════════════════════════ */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
    --ink:      #0D0B1A;
    --ink-soft: #4C4860;
    --ink-mute: #8A8799;
    --surface:  #ffffff;
    --surface2: #F4F2FF;
    --border:   rgba(106,13,173,.12);
    --gold:     #E8A838;
    --gold-lt:  #F5C76A;
    --plum:     #1a1a6e;
    --violet:   #6a0dad;
    --violet-lt:#7c3aed;
    --rose:     #dc2626;
    --shadow-sm:0 2px 16px rgba(13,11,26,.06);
    --shadow-md:0 12px 40px rgba(106,13,173,.12);
    --radius:   12px;
    --ff-head:  'Cormorant Garamond', Georgia, serif;
    --ff-body:  'DM Sans', system-ui, sans-serif;
    --ff-disp:  'Cormorant Garamond', Georgia, serif;
}

body {
    font-family: var(--ff-body);
    background: var(--surface2);
    color: var(--ink);
    min-height: 100vh;
}

/* ════════════════════════════════════════
   TOPBAR
════════════════════════════════════════ */
.ev-topbar {
    position: sticky; top: 0; z-index: 200;
    background: rgba(255,255,255,.96);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border-bottom: 1px solid var(--border);
    height: 68px;
    display: flex; align-items: center; justify-content: space-between;
    padding: 0 40px;
}
.ev-logo {
    font-family: var(--ff-disp);
    font-size: 28px;
    letter-spacing: .18em;
    color: var(--plum);
    text-decoration: none;
}
.ev-logo em { color: var(--gold); font-style: normal; }
.ev-back {
    display: inline-flex; align-items: center; gap: 8px;
    font-size: 12px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase;
    color: var(--violet);
    text-decoration: none;
    padding: 8px 18px;
    border: 1px solid var(--border);
    border-radius: 999px;
    transition: all .2s;
    background: #fff;
}
.ev-back:hover { background: rgba(106,13,173,.05); border-color: var(--violet); }

/* ════════════════════════════════════════
   HERO BANNER
════════════════════════════════════════ */
.ev-hero {
    background: linear-gradient(110deg, var(--plum) 0%, #2D0E7A 55%, #3b0f8c 100%);
    padding: 52px 40px 48px;
    position: relative; overflow: hidden;
}
.ev-hero::before {
    content: '';
    position: absolute; inset: 0;
    background-image: radial-gradient(circle,rgba(255,255,255,.035) 1px,transparent 1px);
    background-size: 24px 24px;
    pointer-events: none;
}
.ev-hero-grid { display:none; }
.ev-hero-inner { max-width: 900px; margin: 0 auto; position: relative; }
.ev-hero-eye {
    font-size: 9px; font-weight: 700; letter-spacing: .28em; text-transform: uppercase;
    color: var(--gold);
    display: flex; align-items: center; gap: 10px; margin-bottom: 14px;
}
.ev-hero-eye::before { content: ''; width: 24px; height: 1px; background: var(--gold); }
.ev-hero-title {
    font-family: var(--ff-head);
    font-size: clamp(2rem, 4vw, 3rem);
    font-weight: 300;
    color: #fff;
    line-height: 1.1;
    margin-bottom: 6px;
}
.ev-hero-title em { font-style: italic; color: var(--gold-lt); }
.ev-hero-sub { font-size: 14px; font-weight: 300; color: rgba(255,255,255,.5); margin-bottom: 36px; }

/* ── STEP INDICATOR ── */
.ev-steps { display: flex; align-items: center; }
.ev-stp { display: flex; align-items: center; gap: 10px; }
.ev-stp-num {
    width: 34px; height: 34px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 12px; font-weight: 700;
    background: rgba(255,255,255,.06);
    color: rgba(255,255,255,.25);
    border: 1px solid rgba(255,255,255,.1);
    transition: all .35s;
    flex-shrink: 0;
}
.ev-stp-num.active { background: var(--gold); color: #0f0e1a; border-color: var(--gold); box-shadow: 0 0 20px rgba(201,168,76,.4); }
.ev-stp-num.done   { background: rgba(201,168,76,.2); color: var(--gold); border-color: rgba(201,168,76,.4); }
.ev-stp-info { display: flex; flex-direction: column; }
.ev-stp-lbl { font-size: 10px; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: rgba(255,255,255,.25); transition: color .35s; }
.ev-stp-lbl.active { color: var(--gold); }
.ev-stp-sub { font-size: 10px; color: rgba(255,255,255,.2); }
.ev-stp-line { flex: 1; height: 1px; background: rgba(255,255,255,.08); margin: 0 16px; max-width: 80px; }

/* ════════════════════════════════════════
   MAIN CONTENT WRAPPER
════════════════════════════════════════ */
.ev-body { background: var(--surface2); min-height: calc(100vh - 60px); }
.ev-wrap { max-width: 900px; margin: 0 auto; padding: 32px 24px 80px; }

/* ════════════════════════════════════════
   ALERT
════════════════════════════════════════ */
.ev-alert {
    display: flex; align-items: flex-start; gap: 12px;
    padding: 14px 18px; border-radius: var(--radius);
    margin-bottom: 24px; font-size: 13.5px; font-weight: 500;
}
.ev-alert-err { background: #fef0f2; color: var(--rose); border: 1px solid rgba(214,79,111,.2); }

/* ════════════════════════════════════════
   STEP PANELS
════════════════════════════════════════ */
.ev-step-panel { display: none; }
.ev-step-panel.active { display: block; animation: panelIn .3s ease; }
@keyframes panelIn { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: none; } }

/* ════════════════════════════════════════
   SECTION CARD
════════════════════════════════════════ */
.ev-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    overflow: hidden;
    box-shadow: var(--shadow-sm);
    margin-bottom: 20px;
}
.ev-card-head {
    padding: 18px 24px;
    border-bottom: 1px solid var(--border);
    display: flex; align-items: center; gap: 14px;
    background: linear-gradient(90deg,rgba(247,245,255,.75),#fff);
}
.ev-card-ico {
    width: 44px; height: 44px; border-radius: 10px;
    background: linear-gradient(135deg, rgba(26,26,110,.95), rgba(106,13,173,.95));
    display: flex; align-items: center; justify-content: center;
    font-size: 18px; flex-shrink: 0;
    box-shadow: 0 4px 14px rgba(106,13,173,.22);
}
.ev-card-htitle { font-family: var(--ff-head); font-size: 1.25rem; font-weight: 300; color: var(--ink); }
.ev-card-hdesc  { font-size: 12px; color: var(--ink-mute); margin-top: 2px; }
.ev-card-body   { padding: 24px; }

/* ════════════════════════════════════════
   FORM FIELDS
════════════════════════════════════════ */
.ev-g2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
.ev-field { display: flex; flex-direction: column; }
.ev-lbl {
    font-size: 10px; font-weight: 700; letter-spacing: .16em; text-transform: uppercase;
    color: var(--ink-mute); margin-bottom: 7px;
}
.ev-lbl .req { color: var(--rose); margin-left: 2px; }
.ev-input, .ev-select, .ev-textarea {
    font-family: var(--ff-body);
    font-size: 14px; font-weight: 400;
    padding: 11px 14px;
    border-radius: 8px;
    background: var(--surface2);
    border: 1.5px solid var(--border);
    color: var(--ink);
    outline: none;
    width: 100%;
    transition: all .2s;
}
.ev-input:focus, .ev-select:focus, .ev-textarea:focus {
    border-color: var(--violet);
    box-shadow: 0 0 0 3px rgba(91,45,158,.09);
    background: #fff;
}
.ev-input::placeholder, .ev-textarea::placeholder { color: #c5c3d4; }
.ev-textarea { min-height: 110px; resize: vertical; line-height: 1.7; }
.ev-select {
    -webkit-appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%239491a8' stroke-width='1.8' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 13px center;
    padding-right: 38px;
    cursor: pointer;
}
.ev-hint-txt { font-size: 11px; color: var(--ink-mute); margin-top: 5px; }

/* ── VALIDATION ── */
.ev-input.invalid, .ev-select.invalid, .ev-textarea.invalid {
    border-color: var(--rose);
    box-shadow: 0 0 0 3px rgba(214,79,111,.09);
}
.ev-field-err { font-size: 11px; color: var(--rose); margin-top: 4px; display: none; }
.ev-field-err.show { display: block; }

/* ════════════════════════════════════════
   EVENT TYPE GRID (Radio Cards)
════════════════════════════════════════ */
.ev-type-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
.ev-type-opt  { display: none; }
.ev-type-lbl {
    display: flex; flex-direction: column; align-items: center; gap: 8px;
    padding: 16px 10px; border-radius: 10px;
    border: 1.5px solid var(--border); background: var(--surface2);
    cursor: pointer; transition: all .22s;
    font-size: 11.5px; font-weight: 500; color: var(--ink-mute); text-align: center;
    position: relative;
}
.ev-type-lbl .ico { font-size: 22px; }
.ev-type-opt:checked + .ev-type-lbl {
    border-color: var(--violet);
    background: rgba(91,45,158,.05);
    color: var(--violet);
    box-shadow: 0 4px 16px rgba(91,45,158,.12);
}
.ev-type-opt:checked + .ev-type-lbl::after {
    content: '✓';
    position: absolute; top: 6px; right: 8px;
    font-size: 10px; font-weight: 800; color: var(--violet);
}
.ev-type-lbl:hover { border-color: var(--violet-lt); color: var(--violet); }

/* ════════════════════════════════════════
   STEP 2 — SERVICES
════════════════════════════════════════ */
.ev-svc-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
.ev-svc-opt  { display: none; }
.ev-svc-lbl {
    display: flex; align-items: center; gap: 12px;
    padding: 14px 16px; border-radius: 10px;
    border: 1.5px solid var(--border); background: var(--surface2);
    cursor: pointer; transition: all .22s;
    font-size: 13px; font-weight: 500; color: var(--ink-soft);
}
.ev-svc-lbl .sico { font-size: 20px; }
.ev-svc-opt:checked + .ev-svc-lbl {
    border-color: var(--violet);
    background: rgba(91,45,158,.05);
    color: var(--violet);
}
.ev-svc-lbl:hover { border-color: var(--violet-lt); }

/* ════════════════════════════════════════
   STEP 3 — BUDGET
════════════════════════════════════════ */
.ev-budget-card {
    background: linear-gradient(135deg, var(--plum), var(--violet));
    border-radius: 12px;
    padding: 24px 28px;
    color: #fff;
    display: flex; justify-content: space-between; align-items: center;
    margin-bottom: 20px;
    box-shadow: 0 8px 28px rgba(42,10,94,.25);
}
.ev-bt-eye { font-size: 9px; font-weight: 700; letter-spacing: .2em; text-transform: uppercase; color: rgba(255,255,255,.4); margin-bottom: 4px; }
.ev-bt-amount { font-family: var(--ff-head); font-size: 2.4rem; font-weight: 300; color: var(--gold-lt); line-height: 1; }
.ev-bt-sub { font-size: 12px; color: rgba(255,255,255,.4); margin-top: 4px; }
.ev-bt-icon { font-size: 38px; opacity: .3; }

/* ════════════════════════════════════════
   NAVIGATION FOOTER
════════════════════════════════════════ */
.ev-nav-bar {
    background: #fff;
    border-top: 1px solid var(--border);
    padding: 18px 30px;
    display: flex; justify-content: space-between; align-items: center;
    position: sticky; bottom: 0; z-index: 50;
    box-shadow: 0 -4px 20px rgba(15,14,26,.06);
}
.ev-nav-left  { display: flex; align-items: center; gap: 8px; font-size: 12px; color: var(--ink-mute); }
.ev-nav-right { display: flex; gap: 10px; align-items: center; }
.ev-btn {
    font-family: var(--ff-body); font-size: 12px; font-weight: 700;
    letter-spacing: .08em; text-transform: uppercase;
    padding: 11px 24px; border-radius: 7px; border: none; cursor: pointer;
    display: inline-flex; align-items: center; gap: 7px;
    transition: all .2s;
}
.ev-btn-prim {
    background: linear-gradient(135deg, var(--plum), var(--violet));
    color: #fff; box-shadow: 0 4px 16px rgba(91,45,158,.28);
}
.ev-btn-prim:hover { transform: translateY(-1px); box-shadow: 0 8px 24px rgba(91,45,158,.38); }
.ev-btn-sec {
    background: transparent; border: 1.5px solid var(--border);
    color: var(--ink-soft); text-decoration: none;
}
.ev-btn-sec:hover { border-color: var(--violet); color: var(--violet); }
.ev-btn-ghost {
    background: transparent; border: none; color: var(--ink-mute);
    font-size: 12px; cursor: pointer; font-family: var(--ff-body); font-weight: 600;
    letter-spacing: .04em; padding: 8px 12px;
}
.ev-btn-ghost:hover { color: var(--violet); }

/* nav step dots */
.ev-nav-steps { display: flex; gap: 6px; }
.ev-nav-dot   { width: 8px; height: 8px; border-radius: 50%; background: var(--border); transition: all .3s; }
.ev-nav-dot.active { background: var(--violet); width: 22px; border-radius: 4px; }
.ev-nav-dot.done   { background: var(--gold); }

/* progress bar */
.ev-progress { height: 3px; background: rgba(106,13,173,.08); position: fixed; top: 68px; left: 0; right: 0; z-index: 199; }
.ev-progress-fill { height: 100%; background: linear-gradient(90deg, var(--violet), var(--gold)); transition: width .4s ease; }

/* ════════════════════════════════════════
   RESPONSIVE
════════════════════════════════════════ */
@media (max-width: 768px) {
    .ev-topbar { padding: 0 16px; }
    .ev-hero   { padding: 32px 20px 30px; }
    .ev-g2     { grid-template-columns: 1fr; }
    .ev-type-grid { grid-template-columns: repeat(2, 1fr); }
    .ev-svc-grid  { grid-template-columns: repeat(2, 1fr); }
    .ev-card-body { padding: 20px 18px; }
    .ev-card-head { padding: 18px 18px 16px; }
    .ev-nav-bar   { padding: 14px 18px; }
}
</style>
</head>
<body>

<!-- Top Bar -->
<nav class="ev-topbar">
    <a href="../index.php" class="ev-logo">EV<em>EN</em>TO</a>
    <a href="../user/my_events.php" class="ev-back">← My Events</a>
</nav>

<!-- Progress Bar -->
<div class="ev-progress"><div class="ev-progress-fill" id="progressFill" style="width:33.33%"></div></div>

<!-- Hero -->
<div class="ev-hero">
    <div class="ev-hero-grid"></div>
    <div class="ev-hero-inner">
        <div class="ev-hero-eye">New Event</div>
        <div class="ev-hero-title">Plan Your <em>Perfect Event</em></div>
        <div class="ev-hero-sub">Fill in the details — takes less than 2 minutes</div>

        <div class="ev-steps">
            <div class="ev-stp">
                <div class="ev-stp-num active" id="sn1">1</div>
                <div class="ev-stp-info">
                    <div class="ev-stp-lbl active" id="sl1">Event Details</div>
                    <div class="ev-stp-sub">Basics, date & venue</div>
                </div>
            </div>
            <div class="ev-stp-line"></div>
            <div class="ev-stp">
                <div class="ev-stp-num" id="sn2">2</div>
                <div class="ev-stp-info">
                    <div class="ev-stp-lbl" id="sl2">Services Needed</div>
                    <div class="ev-stp-sub">Catering, décor & more</div>
                </div>
            </div>
            <div class="ev-stp-line"></div>
            <div class="ev-stp">
                <div class="ev-stp-num" id="sn3">3</div>
                <div class="ev-stp-info">
                    <div class="ev-stp-lbl" id="sl3">Budget</div>
                    <div class="ev-stp-sub">Set your total budget</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Body -->
<div class="ev-body">
<div class="ev-wrap">

<?php if ($error): ?>
<div class="ev-alert ev-alert-err">⚠️ <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST" id="evForm" novalidate>

<!-- ══════════════════════════════════════
     STEP 1 — EVENT DETAILS
══════════════════════════════════════ -->
<div class="ev-step-panel active" id="panel1">

    <!-- Event Basics -->
    <div class="ev-card">
        <div class="ev-card-head">
            <div class="ev-card-ico">🎉</div>
            <div>
                <div class="ev-card-htitle">Event Basics</div>
                <div class="ev-card-hdesc">Give your event a name and choose its type</div>
            </div>
        </div>
        <div class="ev-card-body">
            <div class="ev-field" style="margin-bottom:22px">
                <label class="ev-lbl">Event Name <span class="req">*</span></label>
                <input type="text" name="event_name" class="ev-input" id="f_name"
                       placeholder="e.g. Priya & Rahul's Wedding Reception"
                       value="<?= htmlspecialchars($_POST['event_name'] ?? '') ?>">
                <span class="ev-field-err" id="err_name">Please enter the event name.</span>
            </div>

            <div class="ev-lbl" style="margin-bottom:10px">Event Type <span class="req">*</span></div>
            <div id="typeWrap">
                <div class="ev-type-grid">
                <?php
                $icons = [
                    'Wedding'=>'💍','Birthday'=>'🎂','Corporate'=>'💼','Anniversary'=>'🥂',
                    'Baby Shower'=>'🍼','Engagement'=>'💫','Cultural'=>'🎭','Other'=>'✨',
                    'Party'=>'🎉','Conference'=>'📊','Concert'=>'🎵','Sports'=>'⚽'
                ];
                $sel_cat = intval($_POST['category_id'] ?? 0);
                if (!empty($categories)):
                    foreach ($categories as $cat):
                        $cid   = $cat['category_id'];
                        $cname = $cat['category_name'];
                        $ico   = $icons[$cname] ?? '🎊';
                ?>
                <div>
                    <input type="radio" name="category_id" value="<?= $cid ?>"
                           id="cat_<?= $cid ?>" class="ev-type-opt"
                           <?= $sel_cat === $cid ? 'checked' : '' ?>
                           onchange="clearTypeErr()">
                    <label for="cat_<?= $cid ?>" class="ev-type-lbl">
                        <span class="ico"><?= $ico ?></span>
                        <?= htmlspecialchars($cname) ?>
                    </label>
                </div>
                <?php endforeach;
                else:
                    foreach (['Wedding'=>'💍','Birthday'=>'🎂','Corporate'=>'💼','Anniversary'=>'🥂','Party'=>'🎉','Cultural'=>'🎭','Engagement'=>'💫','Other'=>'✨'] as $fn => $fi):
                ?>
                <div>
                    <input type="radio" name="category_id" value="0"
                           id="fb_<?= str_replace(' ','_',$fn) ?>" class="ev-type-opt"
                           onchange="clearTypeErr()">
                    <label for="fb_<?= str_replace(' ','_',$fn) ?>" class="ev-type-lbl">
                        <span class="ico"><?= $fi ?></span><?= $fn ?>
                    </label>
                </div>
                <?php endforeach; endif; ?>
                </div>
                <span class="ev-field-err" id="err_type" style="margin-top:8px">Please select an event type.</span>
            </div>
        </div>
    </div>

    <!-- When & Where -->
    <div class="ev-card">
        <div class="ev-card-head">
            <div class="ev-card-ico">📍</div>
            <div>
                <div class="ev-card-htitle">When & Where</div>
                <div class="ev-card-hdesc">Schedule your event and set the venue</div>
            </div>
        </div>
        <div class="ev-card-body">
            <div class="ev-g2" style="margin-bottom:20px">
                <div class="ev-field">
                    <label class="ev-lbl" for="f_date">Event Date <span class="req">*</span></label>
                    <input type="date" name="event_date" id="f_date" class="ev-input"
                           min="<?= date('Y-m-d') ?>"
                           value="<?= htmlspecialchars($_POST['event_date'] ?? '') ?>">
                    <span class="ev-field-err" id="err_date">Please select a date.</span>
                </div>
                <div class="ev-field">
                    <label class="ev-lbl" for="f_guests">Expected Guests</label>
                    <input type="number" name="guest_count" id="f_guests" class="ev-input"
                           placeholder="e.g. 250" min="1"
                           value="<?= htmlspecialchars($_POST['guest_count'] ?? '') ?>">
                    <span class="ev-hint-txt">Approximate number of guests</span>
                </div>
            </div>
            <div class="ev-field">
                <label class="ev-lbl" for="f_loc">Venue / Location <span class="req">*</span></label>
                <input type="text" name="location" id="f_loc" class="ev-input"
                       placeholder="e.g. The Grand Ballroom, Ahmedabad"
                       value="<?= htmlspecialchars($_POST['location'] ?? '') ?>">
                <span class="ev-field-err" id="err_loc">Please enter the event location.</span>
            </div>
        </div>
    </div>

    <!-- Description / Notes -->
    <div class="ev-card">
        <div class="ev-card-head">
            <div class="ev-card-ico">📝</div>
            <div>
                <div class="ev-card-htitle">Notes</div>
                <div class="ev-card-hdesc">Add theme, dress code or special requirements (optional)</div>
            </div>
        </div>
        <div class="ev-card-body">
            <div class="ev-field">
                <label class="ev-lbl" for="f_desc">Event Notes</label>
                <textarea name="description" id="f_desc" class="ev-textarea"
                          placeholder="Describe your event — theme, dress code, special requests..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                <span class="ev-hint-txt" id="descCount">0 / 500 characters</span>
            </div>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════
     STEP 2 — SERVICES NEEDED
     (stored in notes / informational only — no separate DB column)
══════════════════════════════════════ -->
<div class="ev-step-panel" id="panel2">
    <div class="ev-card">
        <div class="ev-card-head">
            <div class="ev-card-ico">🛎️</div>
            <div>
                <div class="ev-card-htitle">Services You Need</div>
                <div class="ev-card-hdesc">Select the services you are looking for — helps you find the right providers</div>
            </div>
        </div>
        <div class="ev-card-body">
            <div class="ev-svc-grid">
                <?php
                $svcs = [
                    'Catering'      => '🍽️',
                    'Photography'   => '📷',
                    'Videography'   => '🎬',
                    'Decoration'    => '🌸',
                    'Music / DJ'    => '🎵',
                    'Florist'       => '💐',
                    'Lighting'      => '💡',
                    'Transportation'=> '🚌',
                    'MC / Anchor'   => '🎤',
                    'Makeup Artist' => '💄',
                ];
                foreach ($svcs as $sname => $sico):
                    $sid = 'svc_' . str_replace([' ','/','.'], '_', strtolower($sname));
                ?>
                <div>
                    <input type="checkbox" name="services[]" value="<?= htmlspecialchars($sname) ?>"
                           id="<?= $sid ?>" class="ev-svc-opt"
                           <?= in_array($sname, $_POST['services'] ?? []) ? 'checked' : '' ?>>
                    <label for="<?= $sid ?>" class="ev-svc-lbl">
                        <span class="sico"><?= $sico ?></span>
                        <?= htmlspecialchars($sname) ?>
                    </label>
                </div>
                <?php endforeach; ?>
            </div>
            <p style="font-size:12px;color:var(--ink-mute);margin-top:18px;line-height:1.6;">
                💡 You can browse and book individual providers from your event dashboard after creation.
            </p>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════
     STEP 3 — BUDGET
     Only total_budget is saved → budgets table
══════════════════════════════════════ -->
<div class="ev-step-panel" id="panel3">

    <div class="ev-card">
        <div class="ev-card-head">
            <div class="ev-card-ico">💰</div>
            <div>
                <div class="ev-card-htitle">Event Budget</div>
                <div class="ev-card-hdesc">Set your total budget — you can track expenses from your dashboard</div>
            </div>
        </div>
        <div class="ev-card-body">
            <div class="ev-g2">
                <div class="ev-field">
                    <label class="ev-lbl" for="f_budget">Total Budget (₹)</label>
                    <input type="number" name="budget" id="f_budget" class="ev-input"
                           placeholder="e.g. 500000" min="0" step="1000"
                           value="<?= htmlspecialchars($_POST['budget'] ?? '') ?>"
                           oninput="updateBudgetDisplay()">
                    <span class="ev-hint-txt">Leave blank to set later</span>
                </div>
                <div>
                    <div class="ev-lbl" style="margin-bottom:8px">Preview</div>
                    <div class="ev-budget-card">
                        <div>
                            <div class="ev-bt-eye">Total Budget</div>
                            <div class="ev-bt-amount" id="budgetDisplay">₹0</div>
                            <div class="ev-bt-sub">For your event</div>
                        </div>
                        <div class="ev-bt-icon">📊</div>
                    </div>
                </div>
            </div>

            <div style="margin-top:20px;padding:16px 18px;background:rgba(91,45,158,.04);border:1px solid rgba(91,45,158,.12);border-radius:10px;">
                <p style="font-size:12.5px;color:var(--ink-soft);line-height:1.7;">
                    💡 After creating your event, you can add detailed expense breakdowns (Catering, Decoration, Photography etc.) from your event dashboard.
                </p>
            </div>
        </div>
    </div>

</div>

<!-- ══ STICKY NAV BAR ══ -->
<div class="ev-nav-bar">
    <div class="ev-nav-left">
        <div class="ev-nav-steps">
            <div class="ev-nav-dot active" id="nd1"></div>
            <div class="ev-nav-dot" id="nd2"></div>
            <div class="ev-nav-dot" id="nd3"></div>
        </div>
        <span id="navHint">Step 1 of 3 — Event Details</span>
    </div>
    <div class="ev-nav-right">
        <a href="../user/my_events.php" class="ev-btn ev-btn-sec">Cancel</a>
        <button type="button" class="ev-btn ev-btn-ghost" id="prevBtn" onclick="prevStep()" style="display:none">← Back</button>
        <button type="button" class="ev-btn ev-btn-prim"  id="nextBtn"   onclick="nextStep()">Next Step →</button>
        <button type="submit"           class="ev-btn ev-btn-prim"  id="submitBtn" style="display:none">🎉 Create Event</button>
    </div>
</div>

</form>
</div>
</div>

<script>
/* ── STATE ── */
let currentStep = 1;
const totalSteps = 3;
const hints = ['Step 1 of 3 — Event Details','Step 2 of 3 — Services Needed','Step 3 of 3 — Budget'];
const progW = ['33.33%','66.66%','100%'];

/* ── NAVIGATION ── */
function goToStep(n) {
    if (n < 1 || n > totalSteps) return;
    if (n > currentStep && !validateStep(currentStep)) return;
    document.getElementById('panel' + currentStep).classList.remove('active');
    currentStep = n;
    document.getElementById('panel' + n).classList.add('active');
    updateUI();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
function nextStep() { goToStep(currentStep + 1); }
function prevStep() { goToStep(currentStep - 1); }

function updateUI() {
    document.getElementById('progressFill').style.width = progW[currentStep - 1];
    document.getElementById('navHint').textContent = hints[currentStep - 1];
    document.getElementById('prevBtn').style.display   = currentStep > 1 ? 'inline-flex' : 'none';
    document.getElementById('nextBtn').style.display   = currentStep < totalSteps ? 'inline-flex' : 'none';
    document.getElementById('submitBtn').style.display = currentStep === totalSteps ? 'inline-flex' : 'none';

    for (let i = 1; i <= totalSteps; i++) {
        const nd = document.getElementById('nd' + i);
        nd.className = 'ev-nav-dot' + (i < currentStep ? ' done' : i === currentStep ? ' active' : '');
        const sn = document.getElementById('sn' + i);
        const sl = document.getElementById('sl' + i);
        if (i < currentStep) {
            sn.className = 'ev-stp-num done'; sn.textContent = '✓'; sl.className = 'ev-stp-lbl';
        } else if (i === currentStep) {
            sn.className = 'ev-stp-num active'; sn.textContent = i; sl.className = 'ev-stp-lbl active';
        } else {
            sn.className = 'ev-stp-num'; sn.textContent = i; sl.className = 'ev-stp-lbl';
        }
    }
}

/* ── VALIDATION ── */
function validateStep(step) {
    if (step === 1) return validateStep1();
    return true;
}
function validateStep1() {
    let ok = true;
    const name = document.getElementById('f_name');
    if (!name.value.trim()) { showErr(name, 'err_name'); ok = false; } else clearErr(name, 'err_name');

    const type = document.querySelector('input[name="category_id"]:checked');
    const typeErr = document.getElementById('err_type');
    if (!type) { typeErr.classList.add('show'); ok = false; } else typeErr.classList.remove('show');

    const date = document.getElementById('f_date');
    if (!date.value) { showErr(date, 'err_date'); ok = false; } else clearErr(date, 'err_date');

    const loc = document.getElementById('f_loc');
    if (!loc.value.trim()) { showErr(loc, 'err_loc'); ok = false; } else clearErr(loc, 'err_loc');

    if (!ok) {
        const fi = document.querySelector('.ev-input.invalid');
        if (fi) fi.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    return ok;
}
function showErr(inp, id) { inp.classList.add('invalid'); document.getElementById(id).classList.add('show'); }
function clearErr(inp, id) { inp.classList.remove('invalid'); document.getElementById(id).classList.remove('show'); }
function clearTypeErr() { document.getElementById('err_type').classList.remove('show'); }

['f_name','f_date','f_loc'].forEach(id => {
    const el = document.getElementById(id);
    const errMap = { f_name:'err_name', f_date:'err_date', f_loc:'err_loc' };
    if (el) el.addEventListener('input', () => clearErr(el, errMap[id]));
});

/* ── DESCRIPTION COUNTER ── */
const descEl = document.getElementById('f_desc');
if (descEl) {
    descEl.addEventListener('input', () => {
        const len = descEl.value.length;
        document.getElementById('descCount').textContent = len + ' / 500 characters';
        if (len > 500) descEl.value = descEl.value.slice(0, 500);
    });
}

/* ── BUDGET DISPLAY ── */
function updateBudgetDisplay() {
    const val = parseFloat(document.getElementById('f_budget').value) || 0;
    document.getElementById('budgetDisplay').textContent = '₹' + val.toLocaleString('en-IN');
}

/* ── FORM SUBMIT ── */
document.getElementById('evForm').addEventListener('submit', function(e) {
    if (!validateStep1()) { e.preventDefault(); goToStep(1); }
});

/* ── INIT ── */
updateUI();
</script>
</body>
</html>
