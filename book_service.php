<?php
$page_title = "Book Service";
$base = "../";
require_once '../config/db.php';
require_once '../config/auth.php';
require_once '../config/provider_menu.php';

requireLogin();
requireUser();

$user_id     = (int)($_SESSION['user_id'] ?? 0);
$provider_id = (int)($_GET['provider_id'] ?? $_POST['provider_id'] ?? 0);
$event_id    = (int)($_GET['event_id']    ?? $_POST['event_id']    ?? 0);
$view_only   = isset($_GET['view']);

function dbAll(PDO $pdo, string $sql, array $p = []): array {
    $s = $pdo->prepare($sql); $s->execute($p); return $s->fetchAll();
}
function dbOne(PDO $pdo, string $sql, array $p = []): array {
    $s = $pdo->prepare($sql); $s->execute($p); return $s->fetch() ?: [];
}
function dbVal(PDO $pdo, string $sql, array $p = [], $d = 0) {
    $s = $pdo->prepare($sql); $s->execute($p);
    $v = $s->fetchColumn(); return $v !== false ? $v : $d;
}

$success_msg = '';
$error_msg   = '';
$plan_mode   = isset($_GET['plan']) || isset($_POST['plan_mode']);

// ── Handle POST ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_booking'])) {
    $provider_id    = (int)($_POST['provider_id']   ?? 0);
    $event_id_post  = (int)($_POST['event_id']      ?? 0);
    $preferred_date = trim($_POST['preferred_date'] ?? '');
    $notes          = trim($_POST['notes']          ?? '');
    $selected_items = $_POST['selected_items']      ?? [];
    $item_qty       = $_POST['item_qty']            ?? [];

    $errors = [];
    if (!$provider_id)   $errors[] = "Invalid provider.";
    if (!$event_id_post) $errors[] = "Please select an event.";
    if (!$preferred_date || $preferred_date < date('Y-m-d'))
        $errors[] = "Please choose a valid future date.";
    if (empty($selected_items))
        $errors[] = "Please select at least one menu item to book.";

    if ($event_id_post) {
        $ev_check = dbOne($pdo, "SELECT event_id FROM events WHERE event_id=? AND user_id=?", [$event_id_post, $user_id]);
        if (!$ev_check) $errors[] = "Invalid event selected.";
    }

    // Calculate amount from selected items only
    $items_final  = [];
    $items_total  = 0.0;
    $items_detail = '';
    if (!empty($selected_items)) {
        $items_list = [];
        foreach ($selected_items as $item_id) {
            $item_id = (int)$item_id;
            $qty     = max(1, (int)($item_qty[$item_id] ?? 1));
            $item    = dbOne($pdo, "SELECT item_name, item_price FROM provider_menu_items WHERE item_id=? AND provider_id=?", [$item_id, $provider_id]);
            if ($item) {
                $subtotal      = (float)$item['item_price'] * $qty;
                $items_total  += $subtotal;
                $items_final[] = ['item_id' => $item_id, 'name' => $item['item_name'], 'price' => (float)$item['item_price'], 'qty' => $qty];
                $items_list[]  = $item['item_name'] . " x{$qty} @ ₹" . number_format((float)$item['item_price'], 0);
            }
        }
        if ($items_list) $items_detail = "Selected Items:\n" . implode("\n", $items_list) . "\n\n";
    }

    $offered_amount = $items_total; // Amount = items total, no manual entry

    if (!$errors) {
        $already = dbVal($pdo,
            "SELECT COUNT(*) FROM bookings WHERE provider_id=? AND event_id=? AND booking_status != 'Cancelled'",
            [$provider_id, $event_id_post]
        );
        if ($already) $errors[] = "This provider is already booked for the selected event.";
    }

    if (empty($errors)) {
        try {
            $full_notes = $items_detail . $notes;

            if ($plan_mode) {
                $provider_for_plan = dbOne($pdo, "
                    SELECT sp.provider_id, sp.service_type, sp.availability, u.full_name
                    FROM service_providers sp JOIN users u ON sp.user_id = u.user_id
                    WHERE sp.provider_id = ?
                ", [$provider_id]);

                if (!$provider_for_plan || (int)$provider_for_plan['availability'] !== 1)
                    throw new Exception("Provider is not available.");

                $cart_key = "service_plan_{$user_id}_{$event_id_post}";
                if (!isset($_SESSION[$cart_key]) || !is_array($_SESSION[$cart_key]))
                    $_SESSION[$cart_key] = [];

                $_SESSION[$cart_key][$provider_id] = [
                    'provider_id'   => $provider_id,
                    'provider_name' => $provider_for_plan['full_name'],
                    'service_type'  => $provider_for_plan['service_type'],
                    'preferred_date'=> $preferred_date,
                    'notes'         => $notes,
                    'items'         => $items_final,
                    'amount'        => $offered_amount,
                ];

                header("Location: search_services.php?event_id={$event_id_post}&plan_added=1");
                exit;
            }

            $stmt = $pdo->prepare("
                INSERT INTO bookings (provider_id, event_id, booking_date, booking_status, amount, notes)
                VALUES (?, ?, ?, 'Pending', ?, ?)
            ");
            $stmt->execute([$provider_id, $event_id_post, $preferred_date, $offered_amount, $full_notes]);
            $new_booking_id = $pdo->lastInsertId();
            header("Location: book_service.php?success=1&booking_id=$new_booking_id");
            exit;
        } catch (Exception $e) {
            $error_msg = $e->getMessage() ?: "Something went wrong. Please try again.";
        }
    } else {
        $error_msg = implode(' ', $errors);
    }
}

// ── Success page ──────────────────────────────────────────
$booking_success = isset($_GET['success']) && $_GET['success'] == 1;
$booking_id_done = (int)($_GET['booking_id'] ?? 0);
$booking_done    = [];
if ($booking_success && $booking_id_done) {
    $booking_done = dbOne($pdo, "
        SELECT b.booking_id, b.booking_date, b.booking_status, b.amount,
               sp.service_type,
               u.full_name AS provider_name, u.city,
               e.location AS event_location, ec.category_name, e.event_date
        FROM bookings b
        JOIN service_providers sp ON b.provider_id = sp.provider_id
        JOIN users u ON sp.user_id = u.user_id
        JOIN events e ON b.event_id = e.event_id
        JOIN event_categories ec ON e.category_id = ec.category_id
        WHERE b.booking_id = ?
    ", [$booking_id_done]);
}

// ── Provider details ──────────────────────────────────────
$provider = [];
if ($provider_id) {
    ensureProviderMenuSeeded($pdo, $provider_id);
    $provider = dbOne($pdo, "
        SELECT sp.*, u.full_name, u.city, u.mobile, u.email
        FROM service_providers sp JOIN users u ON sp.user_id = u.user_id
        WHERE sp.provider_id = ? AND sp.availability = 1
    ", [$provider_id]);
}

$reviews      = $provider_id ? dbAll($pdo, "SELECT f.rating,f.comments,f.feedback_date,u.full_name FROM feedback f JOIN users u ON f.user_id=u.user_id WHERE f.provider_id=? ORDER BY f.feedback_date DESC LIMIT 5", [$provider_id]) : [];
$avg_rating   = $provider_id ? round((float)dbVal($pdo, "SELECT AVG(rating) FROM feedback WHERE provider_id=?", [$provider_id], 0), 1) : 0;
$review_count = $provider_id ? dbVal($pdo, "SELECT COUNT(*) FROM feedback WHERE provider_id=?", [$provider_id]) : 0;
$total_jobs   = $provider_id ? dbVal($pdo, "SELECT COUNT(*) FROM bookings WHERE provider_id=? AND booking_status='Approved'", [$provider_id]) : 0;

// ── Menu items ────────────────────────────────────────────
$menu_items_raw = $provider_id ? dbAll($pdo, "
    SELECT item_id, category, item_name, item_price, item_unit, description, image_path, is_available
    FROM provider_menu_items
    WHERE provider_id = ? AND is_available = 1
    ORDER BY category, item_name
", [$provider_id]) : [];

$menu_by_cat = [];
foreach ($menu_items_raw as $mi) $menu_by_cat[$mi['category']][] = $mi;

$user_events = dbAll($pdo, "
    SELECT ev.event_id, ec.category_name, ev.event_date, ev.location, ev.status, ev.guests
    FROM events ev JOIN event_categories ec ON ev.category_id = ec.category_id
    WHERE ev.user_id = ?
    ORDER BY CASE WHEN ev.status = 'Planned' THEN 0 ELSE 1 END, ev.event_date ASC, ev.event_id DESC
", [$user_id]);

$selected_event_id   = (int)($_POST['event_id'] ?? $event_id ?? 0);
if (!$selected_event_id && count($user_events) === 1)
    $selected_event_id = (int)$user_events[0]['event_id'];

$selected_event_date = '';
foreach ($user_events as $ev) {
    if ((int)$ev['event_id'] === $selected_event_id) {
        $selected_event_date = (string)$ev['event_date'];
        break;
    }
}

$preferred_date_value = $_POST['preferred_date'] ?? $selected_event_date;
$show_booking_steps   = !empty($user_events);

require_once '../includes/header.php';
require_once '../includes/navbar.php';

$menu_json = json_encode($menu_items_raw);
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,700&display=swap" rel="stylesheet">

<style>
:root {
  --ink:#0D0B1A; --cream:#F4F2FF; --white:#fff;
  --gold:#E8A838; --gold2:#F5C76A;
  --navy:#1a1a6e; --violet:#6a0dad; --pl:#3b0f8c;
  --muted:#8A8799; --border:rgba(106,13,173,.11);
  --ok:#059669; --ok-bg:#d1fae5;
  --err:#dc2626; --err-bg:#fee2e2;
  --ff-d:'Cormorant Garamond',Georgia,serif;
  --ff-b:'DM Sans',sans-serif;
  --r:10px; --sh:0 2px 16px rgba(13,11,26,.06);
  --sh-lg:0 12px 40px rgba(106,13,173,.12);
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{background:var(--cream);font-family:var(--ff-b)}

.bs-hero{background:linear-gradient(110deg,var(--navy) 0%,#2D0E7A 55%,var(--pl) 100%);padding:44px 0 56px;position:relative;overflow:hidden}
.bs-hero::before{content:'';position:absolute;inset:0;background-image:radial-gradient(circle,rgba(255,255,255,.035) 1px,transparent 1px);background-size:24px 24px;pointer-events:none}
.bs-hero::after{content:'BOOK';position:absolute;right:-10px;bottom:-30px;font-family:var(--ff-d);font-size:10rem;font-weight:300;color:rgba(255,255,255,.04);letter-spacing:.12em;pointer-events:none}
.bs-inner{max-width:1100px;margin:0 auto;padding:0 32px;position:relative;z-index:2}
.bs-breadcrumb{display:flex;align-items:center;gap:8px;font-size:12px;color:rgba(255,255,255,.35);margin-bottom:20px}
.bs-breadcrumb a{color:rgba(255,255,255,.35)!important;text-decoration:none!important;transition:color .2s}
.bs-breadcrumb a:hover{color:var(--gold)!important}
.bs-breadcrumb .sep{opacity:.3}.bs-breadcrumb .cur{color:var(--gold)}
.bs-pcard{background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);border-radius:14px;padding:28px 30px;display:flex;align-items:center;gap:24px;backdrop-filter:blur(10px);max-width:700px}
.bs-pav{width:72px;height:72px;border-radius:16px;flex-shrink:0;background:linear-gradient(135deg,rgba(255,255,255,.15),rgba(255,255,255,.05));border:2px solid rgba(232,168,56,.35);display:flex;align-items:center;justify-content:center;font-family:var(--ff-d);font-size:1.8rem;color:#fff}
.bs-ptype{font-size:10.5px;font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:var(--gold);margin-bottom:7px}
.bs-pname{font-family:var(--ff-d);font-size:1.9rem;font-weight:300;color:#fff;line-height:1.1;margin-bottom:8px}
.bs-pmeta{display:flex;align-items:center;gap:14px;flex-wrap:wrap;font-size:12.5px;color:rgba(255,255,255,.5)}
.bs-pmeta span{display:flex;align-items:center;gap:5px}
.bs-stars-hero{color:var(--gold);font-size:14px;letter-spacing:1px}
.bs-rating-num{font-family:var(--ff-d);font-size:1.3rem;color:#fff;font-weight:300}

.bs-body{max-width:1100px;margin:-28px auto 0;padding:0 32px 60px;position:relative;z-index:5}
.bs-layout{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,1fr);gap:22px}
.bs-card{background:#fff;border-radius:var(--r);border:1px solid var(--border);box-shadow:var(--sh);overflow:hidden;margin-bottom:20px}
.bs-card-head{padding:16px 22px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;background:linear-gradient(90deg,rgba(247,245,255,.7),#fff)}
.bs-card-title{font-family:var(--ff-d);font-size:1.15rem;font-weight:300;color:var(--ink);display:flex;align-items:center;gap:8px}
.bs-card-title em{font-style:italic;color:var(--violet)}
.bs-card-title .dot{width:6px;height:6px;border-radius:50%;background:var(--violet);opacity:.45}
.bs-form{padding:24px 22px}
.bs-field{margin-bottom:20px}
.bs-label{font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--muted);margin-bottom:8px;display:block}
.bs-label .req{color:#ef4444;margin-left:3px}
.bs-input,.bs-select,.bs-textarea{width:100%;font-family:var(--ff-b);font-size:13.5px;font-weight:300;padding:12px 14px;background:var(--cream);border:1px solid var(--border);border-radius:8px;color:var(--ink);outline:none;transition:border-color .2s,box-shadow .2s}
.bs-input:focus,.bs-select:focus,.bs-textarea:focus{border-color:var(--violet);box-shadow:0 0 0 3px rgba(106,13,173,.08);background:#fff}
.bs-select{-webkit-appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%238A8799' stroke-width='2'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center;padding-right:36px;background-color:var(--cream);cursor:pointer}
.bs-textarea{resize:vertical;min-height:90px;line-height:1.65}
.bs-input-hint{font-size:11.5px;color:var(--muted);margin-top:5px;line-height:1.5}
.bs-alert{display:flex;align-items:flex-start;gap:12px;padding:14px 18px;border-radius:9px;font-size:13.5px;line-height:1.6;margin-bottom:20px}
.bs-alert.error{background:var(--err-bg);color:var(--err);border:1px solid rgba(220,38,38,.2)}
.bs-alert .ico{font-size:20px;flex-shrink:0;margin-top:1px}

.bs-steps{display:flex;align-items:center;gap:0;margin-bottom:24px;background:#fff;border:1px solid var(--border);border-radius:var(--r);padding:16px 20px;box-shadow:var(--sh)}
.bs-step{display:flex;align-items:center;gap:8px;flex:1}
.bs-step-num{width:28px;height:28px;border-radius:50%;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;border:2px solid var(--border);color:var(--muted);background:#fff;transition:all .3s}
.bs-step-num.active{background:var(--violet);border-color:var(--violet);color:#fff}
.bs-step-num.done{background:var(--ok);border-color:var(--ok);color:#fff}
.bs-step-txt{font-size:11.5px;font-weight:600;color:var(--muted);transition:color .3s}
.bs-step-txt.active{color:var(--violet)}
.bs-step-txt.done{color:var(--ok)}
.bs-step-line{flex:1;height:2px;background:var(--border);margin:0 6px;border-radius:2px;max-width:40px;transition:background .3s}
.bs-step-line.done{background:var(--ok)}

.bs-menu-section{margin-bottom:20px}
.bs-no-menu{padding:20px;background:rgba(245,158,11,.06);border:1.5px dashed rgba(180,83,9,.2);border-radius:9px;font-size:13px;color:var(--warn);line-height:1.6;margin-bottom:18px}
.bs-cat-tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}
.bs-cat-tab{font-size:11.5px;font-weight:700;letter-spacing:.06em;padding:6px 14px;border-radius:20px;cursor:pointer;border:1.5px solid var(--border);background:var(--cream);color:var(--muted);transition:all .2s}
.bs-cat-tab.active,.bs-cat-tab:hover{background:var(--violet);border-color:var(--violet);color:#fff}
.bs-menu-grid{display:flex;flex-direction:column;gap:10px}
.bs-menu-item{border:1.5px solid var(--border);border-radius:10px;padding:14px 16px;display:flex;align-items:center;gap:14px;cursor:pointer;transition:all .22s;background:#fff;position:relative}
.bs-menu-item:hover{border-color:rgba(106,13,173,.3);box-shadow:0 3px 14px rgba(106,13,173,.07)}
.bs-menu-item.selected{border-color:var(--violet);background:rgba(106,13,173,.03);box-shadow:0 0 0 3px rgba(106,13,173,.07)}
.bs-menu-cb{width:20px;height:20px;border-radius:6px;flex-shrink:0;border:2px solid var(--border);display:flex;align-items:center;justify-content:center;transition:all .2s;font-size:12px;color:transparent}
.bs-menu-item.selected .bs-menu-cb{background:var(--violet);border-color:var(--violet);color:#fff}
.bs-menu-item-info{flex:1;min-width:0}
.bs-menu-item-name{font-size:13.5px;font-weight:600;color:var(--ink);margin-bottom:2px}
.bs-menu-item-unit{font-size:11px;color:var(--muted)}
.bs-menu-item-price{font-family:var(--ff-d);font-size:1.3rem;font-weight:300;color:var(--violet);white-space:nowrap}
.bs-menu-item-price small{font-family:var(--ff-b);font-size:10px;color:var(--muted);display:block;text-align:right}
.bs-qty-wrap{display:flex;align-items:center;gap:0;opacity:0;pointer-events:none;transition:opacity .2s;margin-left:8px}
.bs-menu-item.selected .bs-qty-wrap{opacity:1;pointer-events:all}
.bs-qty-btn{width:28px;height:28px;border-radius:6px;border:1.5px solid var(--border);background:#fff;color:var(--ink);font-size:16px;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all .15s;flex-shrink:0;line-height:1}
.bs-qty-btn:hover{background:var(--violet);border-color:var(--violet);color:#fff}
.bs-qty-val{width:36px;text-align:center;font-size:14px;font-weight:700;color:var(--ink);border:1.5px solid var(--border);border-left:none;border-right:none;padding:4px 0;background:#fff}
.bs-qty-val::-webkit-inner-spin-button,.bs-qty-val::-webkit-outer-spin-button{-webkit-appearance:none}

.bs-cart{background:linear-gradient(135deg,rgba(26,26,110,.05),rgba(106,13,173,.04));border:1.5px solid rgba(106,13,173,.14);border-radius:10px;padding:18px 20px;margin-bottom:20px;display:none}
.bs-cart.has-items{display:block}
.bs-cart-title{font-size:10.5px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--muted);margin-bottom:12px;display:flex;align-items:center;justify-content:space-between}
.bs-cart-title span{color:var(--violet);font-family:var(--ff-d);font-size:1rem;font-weight:300;text-transform:none;letter-spacing:0}
.bs-cart-items{display:flex;flex-direction:column;gap:6px;margin-bottom:12px}
.bs-cart-row{display:flex;align-items:center;justify-content:space-between;font-size:13px;padding:6px 0;border-bottom:1px dashed rgba(106,13,173,.1)}
.bs-cart-row:last-child{border-bottom:none}
.bs-cart-name{color:var(--ink);font-weight:500}
.bs-cart-row-right{display:flex;align-items:center;gap:10px}
.bs-cart-qty{font-size:11px;color:var(--muted)}
.bs-cart-subtotal{font-weight:600;color:var(--violet)}
.bs-cart-total-row{display:flex;align-items:center;justify-content:space-between;padding-top:12px;border-top:2px solid rgba(106,13,173,.15);margin-top:4px}
.bs-cart-total-lbl{font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--ink)}
.bs-cart-total-val{font-family:var(--ff-d);font-size:1.8rem;font-weight:300;color:var(--violet)}

/* Amount display (read-only, no manual input) */
.bs-amt-display{background:linear-gradient(135deg,rgba(26,26,110,.06),rgba(106,13,173,.04));border:1.5px solid rgba(106,13,173,.2);border-radius:10px;padding:16px 20px;display:flex;align-items:center;justify-content:space-between;margin-bottom:8px}
.bs-amt-display-lbl{font-size:11px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--muted)}
.bs-amt-display-val{font-family:var(--ff-d);font-size:2rem;font-weight:300;color:var(--violet)}
.bs-amt-display-note{font-size:11.5px;color:var(--muted);margin-top:5px}

.bs-price-box{background:linear-gradient(135deg,rgba(26,26,110,.06),rgba(106,13,173,.04));border:1px solid rgba(106,13,173,.1);border-radius:9px;padding:18px 20px;margin-bottom:20px}
.bs-price-box-title{font-size:10.5px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--muted);margin-bottom:14px}
.bs-price-row{display:flex;justify-content:space-between;align-items:center;font-size:13px;padding:7px 0;border-bottom:1px dashed rgba(106,13,173,.1)}
.bs-price-row:last-child{border-bottom:none}
.bs-price-row .lbl{color:var(--muted)}.bs-price-row .val{font-weight:600;color:var(--ink)}
.bs-price-row.total .lbl{font-weight:700;color:var(--ink)}
.bs-price-row.total .val{font-family:var(--ff-d);font-size:1.4rem;font-weight:300;color:var(--violet)}
.bs-submit{width:100%;font-family:var(--ff-b);font-size:13px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;padding:15px;border-radius:9px;border:none;cursor:pointer;background:linear-gradient(135deg,var(--navy),var(--violet));color:#fff;box-shadow:0 6px 20px rgba(106,13,173,.28);transition:all .25s;display:flex;align-items:center;justify-content:center;gap:9px}
.bs-submit:hover{transform:translateY(-2px);box-shadow:0 10px 28px rgba(106,13,173,.38)}
.bs-submit:disabled{opacity:.5;cursor:not-allowed;transform:none}
.bs-back-link{display:flex;align-items:center;justify-content:center;gap:6px;font-size:12px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--muted)!important;text-decoration:none!important;margin-top:14px;transition:color .2s}
.bs-back-link:hover{color:var(--violet)!important}

.bs-info-rows{padding:6px 0}
.bs-info-row{display:flex;align-items:center;gap:14px;padding:13px 22px;border-bottom:1px solid var(--border)}
.bs-info-row:last-child{border-bottom:none}
.bs-info-ico{width:36px;height:36px;border-radius:8px;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:16px;background:var(--cream)}
.bs-info-lbl{font-size:10.5px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:3px}
.bs-info-val{font-size:13.5px;font-weight:500;color:var(--ink)}
.bs-review-item{padding:16px 22px;border-bottom:1px solid var(--border)}
.bs-review-item:last-child{border-bottom:none}
.bs-review-top{display:flex;justify-content:space-between;align-items:center;margin-bottom:5px}
.bs-review-name{font-size:13px;font-weight:600;color:var(--ink)}
.bs-review-stars{color:var(--gold);font-size:12px;letter-spacing:2px}
.bs-review-text{font-size:13px;color:var(--muted);line-height:1.65}
.bs-review-date{font-size:10.5px;color:rgba(138,135,153,.45);margin-top:4px}
.bs-pstats{display:grid;grid-template-columns:repeat(3,1fr);border-top:1px solid var(--border)}
.bs-pstat{padding:16px;text-align:center;border-right:1px solid var(--border)}
.bs-pstat:last-child{border-right:none}
.bs-pstat-num{font-family:var(--ff-d);font-size:1.7rem;font-weight:300;color:var(--violet);line-height:1}
.bs-pstat-lbl{font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-top:3px}
.bs-empty{padding:28px 22px;text-align:center}
.bs-empty .ico{font-size:34px;margin-bottom:8px;opacity:.3}
.bs-empty p{font-size:13px;color:var(--muted);line-height:1.6}

/* SUCCESS */
.bs-success-wrap{max-width:680px;margin:0 auto;padding:0 32px 60px}
.bs-success-card{background:#fff;border-radius:16px;border:1px solid var(--border);box-shadow:0 16px 60px rgba(13,11,26,.1);overflow:hidden;margin-top:-40px;position:relative;z-index:5;animation:scIn .5s cubic-bezier(.16,1,.3,1)}
@keyframes scIn{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:none}}
.bs-success-top{background:linear-gradient(135deg,var(--ok),#34d399);padding:40px 36px;text-align:center;position:relative;overflow:hidden}
.bs-success-top::before{content:'';position:absolute;inset:0;background-image:radial-gradient(circle,rgba(255,255,255,.06) 1px,transparent 1px);background-size:20px 20px}
.bs-success-icon{width:72px;height:72px;border-radius:50%;background:rgba(255,255,255,.2);border:2px solid rgba(255,255,255,.4);display:flex;align-items:center;justify-content:center;font-size:32px;margin:0 auto 18px}
.bs-success-title{font-family:var(--ff-d);font-size:2.2rem;font-weight:300;color:#fff;margin-bottom:8px}
.bs-success-sub{font-size:13px;font-weight:300;color:rgba(255,255,255,.7)}
.bs-booking-ref{display:flex;align-items:center;justify-content:center;gap:10px;padding:16px 28px;background:var(--cream);border-bottom:1px solid var(--border)}
.bs-ref-lbl{font-size:12px;color:var(--muted);font-weight:600}
.bs-ref-num{font-size:15px;font-weight:700;color:var(--violet);letter-spacing:.08em}
.bs-ref-badge{font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;padding:3px 10px;border-radius:20px;background:rgba(245,158,11,.1);color:#b45309;border:1px solid rgba(245,158,11,.2)}
.bs-sc-details{padding:24px 28px}
.bs-sc-row{display:flex;align-items:center;gap:14px;padding:12px 0;border-bottom:1px solid var(--border)}
.bs-sc-row:last-child{border-bottom:none}
.bs-sc-ico{width:40px;height:40px;border-radius:9px;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:18px;background:var(--cream)}
.bs-sc-lbl{font-size:11px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:3px}
.bs-sc-val{font-size:14px;font-weight:500;color:var(--ink)}
.bs-next-steps{padding:20px 28px;background:rgba(247,245,255,.6);border-top:1px solid var(--border)}
.bs-next-title{font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--muted);margin-bottom:14px}
.bs-next-item{display:flex;align-items:center;gap:11px;font-size:13px;color:var(--muted);margin-bottom:10px}
.bs-next-item:last-child{margin-bottom:0}
.bs-step-num-sc{width:24px;height:24px;border-radius:50%;flex-shrink:0;background:var(--violet);color:#fff;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700}
.bs-sc-actions{display:flex;gap:10px;padding:20px 28px;border-top:1px solid var(--border)}
.bs-sc-btn{flex:1;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;padding:13px;border-radius:9px;border:none;cursor:pointer;text-decoration:none!important;display:flex;align-items:center;justify-content:center;gap:7px;transition:all .2s}
.bs-sc-btn.primary{background:linear-gradient(135deg,var(--navy),var(--violet));color:#fff!important;box-shadow:0 4px 16px rgba(106,13,173,.25)}
.bs-sc-btn.primary:hover{transform:translateY(-1px)}
.bs-sc-btn.ghost{background:transparent;border:1px solid var(--border);color:var(--muted)!important}
.bs-sc-btn.ghost:hover{border-color:var(--violet);color:var(--violet)!important}

@media(max-width:900px){.bs-layout{grid-template-columns:1fr}.bs-pcard{flex-wrap:wrap}}
@media(max-width:600px){.bs-inner,.bs-body,.bs-success-wrap{padding-left:16px;padding-right:16px}.bs-sc-actions{flex-direction:column}.bs-steps{gap:4px}.bs-step-txt{display:none}.bs-step-line{display:none}}
</style>

<?php if($booking_success && $booking_done): ?>
<div class="bs-hero">
  <div class="bs-inner">
    <div class="bs-breadcrumb">
      <a href="../dashboard.php">Dashboard</a><span class="sep">›</span>
      <a href="my_events.php">My Events</a><span class="sep">›</span>
      <span class="cur">Booking Confirmed</span>
    </div>
  </div>
</div>
<div class="bs-success-wrap">
  <div class="bs-success-card">
    <div class="bs-success-top">
      <div class="bs-success-icon">🎉</div>
      <div class="bs-success-title">Booking Submitted!</div>
      <div class="bs-success-sub">Your booking request has been sent to the provider.<br>You'll be notified once it's confirmed.</div>
    </div>
    <div class="bs-booking-ref">
      <span class="bs-ref-lbl">Booking Reference</span>
      <span class="bs-ref-num">#BK<?= str_pad($booking_done['booking_id'],5,'0',STR_PAD_LEFT) ?></span>
      <span class="bs-ref-badge">⏳ Pending Approval</span>
    </div>
    <div class="bs-sc-details">
      <div class="bs-sc-row"><div class="bs-sc-ico">🎯</div><div><div class="bs-sc-lbl">Service</div><div class="bs-sc-val"><?= htmlspecialchars($booking_done['service_type']) ?></div></div></div>
      <div class="bs-sc-row"><div class="bs-sc-ico">👤</div><div><div class="bs-sc-lbl">Provider</div><div class="bs-sc-val"><?= htmlspecialchars($booking_done['provider_name']) ?></div></div></div>
      <div class="bs-sc-row"><div class="bs-sc-ico">🎪</div><div><div class="bs-sc-lbl">Event</div><div class="bs-sc-val"><?= htmlspecialchars($booking_done['category_name']) ?> — <?= htmlspecialchars($booking_done['event_location']) ?></div></div></div>
      <div class="bs-sc-row"><div class="bs-sc-ico">📅</div><div><div class="bs-sc-lbl">Booking Date</div><div class="bs-sc-val"><?= date('d M Y',strtotime($booking_done['booking_date'])) ?></div></div></div>
      <div class="bs-sc-row">
        <div class="bs-sc-ico">💰</div>
        <div>
          <div class="bs-sc-lbl">Total Amount</div>
          <div class="bs-sc-val" style="font-family:var(--ff-d);font-size:1.4rem;font-weight:300;color:var(--violet)">₹<?= number_format($booking_done['amount'],0) ?></div>
          <div style="font-size:11px;color:var(--muted);margin-top:2px">Based on selected menu items</div>
        </div>
      </div>
    </div>
    <div class="bs-next-steps">
      <div class="bs-next-title">What Happens Next</div>
      <div class="bs-next-item"><div class="bs-step-num-sc">1</div>The provider reviews your booking request.</div>
      <div class="bs-next-item"><div class="bs-step-num-sc">2</div>You'll receive an update when they approve or respond.</div>
      <div class="bs-next-item"><div class="bs-step-num-sc">3</div>Once approved, complete payment to confirm the booking.</div>
    </div>
    <div class="bs-sc-actions">
      <a href="bookings.php" class="bs-sc-btn primary">📋 &nbsp;View My Bookings</a>
      <a href="search_services.php" class="bs-sc-btn ghost">🔍 &nbsp;Find More Services</a>
    </div>
  </div>
</div>

<?php else: ?>

<div class="bs-hero">
  <div class="bs-inner">
    <div class="bs-breadcrumb">
      <a href="../dashboard.php">Dashboard</a><span class="sep">›</span>
      <a href="search_services.php<?= $event_id?"?event_id=$event_id":'' ?>">Find Services</a><span class="sep">›</span>
      <span class="cur"><?= $view_only ? 'Provider Profile' : ($plan_mode ? 'Full Menu' : 'Book Service') ?></span>
    </div>
    <?php if($provider): ?>
    <div class="bs-pcard">
      <div class="bs-pav"><?= strtoupper(substr($provider['full_name'],0,1)) ?></div>
      <div style="flex:1;min-width:0">
        <div class="bs-ptype">
          <?php $svc_icons=['Catering Services'=>'🍽️','Decoration'=>'🎊','Photography'=>'📷','Venue Booking'=>'🏛️','Music & DJ'=>'🎵','Makeup Artist'=>'💄','Videography'=>'🎬','Transport'=>'🚗','Florist'=>'💐','Security'=>'🛡️'];
          echo $svc_icons[$provider['service_type']] ?? '🎯'; ?> &nbsp;<?= htmlspecialchars($provider['service_type']) ?>
        </div>
        <div class="bs-pname"><?= htmlspecialchars($provider['full_name']) ?></div>
        <div class="bs-pmeta">
          <span>📍 <?= htmlspecialchars($provider['city'] ?? 'N/A') ?></span>
          <span>💼 <?= $provider['experience'] ?? 0 ?> yrs exp</span>
          <?php if($avg_rating > 0): ?>
          <span>
            <span class="bs-stars-hero"><?php for($i=1;$i<=5;$i++) echo $i<=round($avg_rating)?'★':'☆'; ?></span>
            <span class="bs-rating-num"><?= $avg_rating ?></span>
            <span style="font-size:11px;color:rgba(255,255,255,.35)">(<?= $review_count ?>)</span>
          </span>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<div class="bs-body">
  <div class="bs-layout">
    <div>
      <?php if($error_msg): ?>
      <div class="bs-alert error"><span class="ico">⚠️</span><span><?= htmlspecialchars($error_msg) ?></span></div>
      <?php endif; ?>

      <?php if(!$view_only): ?>
      <div class="bs-steps">
        <div class="bs-step"><div class="bs-step-num active" id="sn1">1</div><span class="bs-step-txt active" id="st1">Select Event</span></div>
        <div class="bs-step-line" id="sl1"></div>
        <div class="bs-step"><div class="bs-step-num" id="sn2">2</div><span class="bs-step-txt" id="st2">Choose Items</span></div>
        <div class="bs-step-line" id="sl2"></div>
        <div class="bs-step"><div class="bs-step-num" id="sn3">3</div><span class="bs-step-txt" id="st3">Confirm & Book</span></div>
      </div>

      <div class="bs-card">
        <div class="bs-card-head">
          <div class="bs-card-title"><span class="dot"></span>Booking <em>Details</em></div>
        </div>
        <div class="bs-form">
          <form method="POST" action="" id="bookingForm">
            <input type="hidden" name="provider_id" value="<?= $provider_id ?>">
            <?php if($plan_mode): ?><input type="hidden" name="plan_mode" value="1"><?php endif; ?>

            <!-- STEP 1: Event -->
            <div class="bs-field">
              <label class="bs-label">Step 1 — Select Event <span class="req">*</span></label>
              <?php if(empty($user_events)): ?>
                <div style="padding:14px;background:var(--cream);border:1px solid var(--border);border-radius:8px;font-size:13px;color:var(--muted)">
                  No events found. <a href="create_event.php" style="color:var(--violet);font-weight:600;text-decoration:none">Create one →</a>
                </div>
              <?php else: ?>
                <select name="event_id" id="eventSelect" class="bs-select" required>
                  <option value="">— Choose your event —</option>
                  <?php foreach($user_events as $ev): ?>
                  <option value="<?= $ev['event_id'] ?>" data-date="<?= htmlspecialchars($ev['event_date']) ?>" data-guests="<?= (int)($ev['guests'] ?? 0) ?>" <?= ($selected_event_id===(int)$ev['event_id'])?'selected':'' ?>>
                    <?= htmlspecialchars($ev['category_name']) ?> — <?= htmlspecialchars($ev['location']) ?> (<?= date('d M Y',strtotime($ev['event_date'])) ?>)<?= !empty($ev['status']) ? ' [' . htmlspecialchars($ev['status']) . ']' : '' ?>
                  </option>
                  <?php endforeach; ?>
                </select>
              <?php endif; ?>
            </div>

            <!-- STEP 2: Menu Items -->
            <div class="bs-menu-section" id="menuSection" style="display:<?= $show_booking_steps ? 'block' : 'none' ?>">
              <label class="bs-label" style="margin-bottom:12px">Step 2 — Select Menu Items <span class="req">*</span></label>
              <?php if(empty($menu_items_raw)): ?>
              <div class="bs-no-menu">ℹ️ This provider hasn't listed menu items yet.</div>
              <?php else: ?>
              <?php if(count($menu_by_cat) > 1): ?>
              <div class="bs-cat-tabs" id="catTabs">
                <div class="bs-cat-tab active" onclick="filterCat('all',this)">All Items</div>
                <?php foreach(array_keys($menu_by_cat) as $cat): ?>
                <div class="bs-cat-tab" onclick="filterCat('<?= htmlspecialchars(addslashes($cat)) ?>',this)"><?= htmlspecialchars($cat) ?></div>
                <?php endforeach; ?>
              </div>
              <?php endif; ?>
              <div class="bs-menu-grid" id="menuGrid">
                <?php foreach($menu_items_raw as $mi): ?>
                <div class="bs-menu-item" id="mitem-<?= $mi['item_id'] ?>"
                     data-id="<?= $mi['item_id'] ?>" data-price="<?= (float)$mi['item_price'] ?>"
                     data-name="<?= htmlspecialchars($mi['item_name'],ENT_QUOTES) ?>"
                     data-cat="<?= htmlspecialchars($mi['category'],ENT_QUOTES) ?>"
                     onclick="toggleItem(<?= $mi['item_id'] ?>,<?= (float)$mi['item_price'] ?>)">
                  <div class="bs-menu-cb" id="cb-<?= $mi['item_id'] ?>">✓</div>
                  <div class="bs-menu-item-info">
                    <div class="bs-menu-item-name"><?= htmlspecialchars($mi['item_name']) ?></div>
                    <?php if($mi['item_unit']): ?><div class="bs-menu-item-unit">per <?= htmlspecialchars($mi['item_unit']) ?></div><?php endif; ?>
                  </div>
                  <div class="bs-menu-item-price">₹<?= number_format($mi['item_price'],0) ?><?php if($mi['item_unit']): ?><small>/<?= htmlspecialchars($mi['item_unit']) ?></small><?php endif; ?></div>
                  <div class="bs-qty-wrap" id="qty-wrap-<?= $mi['item_id'] ?>" onclick="event.stopPropagation()">
                    <button type="button" class="bs-qty-btn" onclick="changeQty(<?= $mi['item_id'] ?>,<?= (float)$mi['item_price'] ?>,-1)">−</button>
                    <input type="number" class="bs-qty-val" id="qty-<?= $mi['item_id'] ?>" name="item_qty[<?= $mi['item_id'] ?>]" value="1" min="1" max="999" oninput="onQtyInput(<?= $mi['item_id'] ?>,<?= (float)$mi['item_price'] ?>)">
                    <button type="button" class="bs-qty-btn" onclick="changeQty(<?= $mi['item_id'] ?>,<?= (float)$mi['item_price'] ?>,1)">+</button>
                  </div>
                  <input type="checkbox" name="selected_items[]" value="<?= $mi['item_id'] ?>" id="chk-<?= $mi['item_id'] ?>" style="display:none">
                </div>
                <?php endforeach; ?>
              </div>
              <div class="bs-cart" id="cartBox" style="margin-top:16px">
                <div class="bs-cart-title">Selected Items<span id="cartCount">0 items</span></div>
                <div class="bs-cart-items" id="cartItems"></div>
                <div class="bs-cart-total-row">
                  <span class="bs-cart-total-lbl">Items Total</span>
                  <span class="bs-cart-total-val" id="cartTotal">₹0</span>
                </div>
              </div>
              <?php endif; ?>
            </div>

            <!-- STEP 3: Date & Confirm -->
            <div id="step3Section" style="display:<?= $show_booking_steps ? 'block' : 'none' ?>">
              <label class="bs-label" style="margin-bottom:16px">Step 3 — Date &amp; Confirm</label>
              <div class="bs-field">
                <label class="bs-label">Service Date <span class="req">*</span></label>
                <input type="date" name="preferred_date" id="preferredDate" class="bs-input" required min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($preferred_date_value) ?>">
                <div class="bs-input-hint">Date you need the service provider.</div>
              </div>

              <!-- Amount: auto-calculated, read-only display -->
              <div class="bs-field">
                <label class="bs-label">Total Amount</label>
                <div class="bs-amt-display">
                  <div>
                    <div class="bs-amt-display-lbl">Items Total (Auto-calculated)</div>
                    <div class="bs-amt-display-note">Select items above to see total</div>
                  </div>
                  <div class="bs-amt-display-val" id="amtDisplayVal">₹0</div>
                </div>
                <input type="hidden" name="offered_amount" id="hiddenAmt" value="0">
              </div>

              <div class="bs-field">
                <label class="bs-label">Special Requirements</label>
                <textarea name="notes" class="bs-textarea" placeholder="Any specific requests, timings, themes..."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
              </div>

              <div class="bs-price-box">
                <div class="bs-price-box-title">Booking Summary</div>
                <div class="bs-price-row"><span class="lbl">Service</span><span class="val"><?= htmlspecialchars($provider['service_type'] ?? '') ?></span></div>
                <div class="bs-price-row"><span class="lbl">Provider</span><span class="val"><?= htmlspecialchars($provider['full_name'] ?? '') ?></span></div>
                <div class="bs-price-row"><span class="lbl">Items Selected</span><span class="val" id="summaryItemCount">0 items</span></div>
                <div class="bs-price-row total"><span class="lbl">Total Amount</span><span class="val" id="summaryAmt">₹0</span></div>
              </div>

              <button type="submit" name="submit_booking" class="bs-submit" id="submitBtn" disabled>
                📋 &nbsp;Submit Booking Request
              </button>
              <div id="submitHint" style="text-align:center;font-size:11.5px;color:var(--muted);margin-top:8px">Select at least one item to enable booking</div>
              <a href="search_services.php<?= $event_id?"?event_id=$event_id":'' ?>" class="bs-back-link">← Back to Services</a>
            </div>
          </form>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <!-- RIGHT PANEL -->
    <div>
      <div class="bs-card">
        <div class="bs-card-head"><div class="bs-card-title"><span class="dot"></span>Provider <em>Profile</em></div></div>
        <div class="bs-pstats">
          <div class="bs-pstat"><div class="bs-pstat-num"><?= $avg_rating ?: '—' ?></div><div class="bs-pstat-lbl">Rating</div></div>
          <div class="bs-pstat"><div class="bs-pstat-num"><?= $review_count ?></div><div class="bs-pstat-lbl">Reviews</div></div>
          <div class="bs-pstat"><div class="bs-pstat-num"><?= $total_jobs ?></div><div class="bs-pstat-lbl">Jobs Done</div></div>
        </div>
        <div class="bs-info-rows">
          <div class="bs-info-row"><div class="bs-info-ico">🎯</div><div><div class="bs-info-lbl">Service Type</div><div class="bs-info-val"><?= htmlspecialchars($provider['service_type'] ?? '') ?></div></div></div>
          <div class="bs-info-row"><div class="bs-info-ico">💼</div><div><div class="bs-info-lbl">Experience</div><div class="bs-info-val"><?= $provider['experience'] ?? 0 ?> years</div></div></div>
          <div class="bs-info-row"><div class="bs-info-ico">📍</div><div><div class="bs-info-lbl">City</div><div class="bs-info-val"><?= htmlspecialchars($provider['city'] ?? 'N/A') ?></div></div></div>
          <div class="bs-info-row"><div class="bs-info-ico">📞</div><div><div class="bs-info-lbl">Contact</div><div class="bs-info-val"><?= htmlspecialchars($provider['mobile'] ?? 'N/A') ?></div></div></div>
          <div class="bs-info-row">
            <div class="bs-info-ico">✅</div>
            <div><div class="bs-info-lbl">Availability</div>
            <div class="bs-info-val"><span style="display:inline-flex;align-items:center;gap:6px;background:var(--ok-bg);color:var(--ok);padding:3px 10px;border-radius:20px;font-size:12px;font-weight:700">● Available</span></div></div>
          </div>
          <?php if(!empty($menu_by_cat)): ?>
          <div class="bs-info-row"><div class="bs-info-ico">📋</div><div><div class="bs-info-lbl">Menu Categories</div><div class="bs-info-val" style="font-size:12.5px"><?= implode(', ', array_keys($menu_by_cat)) ?></div></div></div>
          <?php endif; ?>
        </div>
      </div>
      <div class="bs-card">
        <div class="bs-card-head"><div class="bs-card-title"><span class="dot"></span>Client <em>Reviews</em></div></div>
        <?php if(empty($reviews)): ?>
        <div class="bs-empty"><div class="ico">⭐</div><p>No reviews yet for this provider.</p></div>
        <?php else: foreach($reviews as $rv): ?>
        <div class="bs-review-item">
          <div class="bs-review-top">
            <div class="bs-review-name"><?= htmlspecialchars($rv['full_name']) ?></div>
            <div class="bs-review-stars"><?php for($i=1;$i<=5;$i++) echo $i<=$rv['rating']?'★':'☆'; ?></div>
          </div>
          <div class="bs-review-text"><?= htmlspecialchars($rv['comments']) ?></div>
          <div class="bs-review-date"><?= date('d M Y',strtotime($rv['feedback_date'])) ?></div>
        </div>
        <?php endforeach; endif; ?>
      </div>
    </div>

  </div>
</div>

<script>
const menuItems = <?= $menu_json ?>;
const hasMenu   = menuItems.length > 0;
let selectedItems = {}, itemsTotal = 0;

function isCateringProvider() {
  return <?= json_encode((string)($provider['service_type'] ?? '')) ?>.toLowerCase().includes('catering');
}
function getSelectedEventGuests() {
  const sel = document.getElementById('eventSelect');
  if (!sel || !sel.value) return 0;
  return Math.max(0, parseInt(sel.options[sel.selectedIndex]?.dataset?.guests || '0', 10) || 0);
}
function getDefaultMenuQty() {
  const guests = getSelectedEventGuests();
  return isCateringProvider() && guests > 0 ? guests : 1;
}

function syncBookingSections(scrollIntoView=false) {
  const sel         = document.getElementById('eventSelect');
  const menuSection = document.getElementById('menuSection');
  const step3       = document.getElementById('step3Section');
  if (!sel || !menuSection || !step3) return;
  menuSection.style.display = 'block';
  step3.style.display       = 'block';
  const hasEvent = Boolean(sel.value);
  if (hasEvent) {
    const opt = sel.options[sel.selectedIndex];
    const dateInput = document.getElementById('preferredDate');
    if (opt && opt.dataset.date && dateInput) dateInput.value = opt.dataset.date;
  }
  setStep(hasMenu ? 2 : 3);
  if (scrollIntoView) menuSection.scrollIntoView({behavior:'smooth',block:'nearest'});
}

function onEventChange() {
  const dateInput = document.getElementById('preferredDate');
  if (dateInput) dateInput.value = '';
  syncBookingSections(true);
}

function setStep(active) {
  for (let i=1;i<=3;i++) {
    const sn = document.getElementById('sn'+i);
    const st = document.getElementById('st'+i);
    if (!sn) continue;
    sn.className = 'bs-step-num' + (i<active?' done':i===active?' active':'');
    sn.textContent = i<active ? '✓' : i;
    st.className = 'bs-step-txt' + (i<active?' done':i===active?' active':'');
  }
  for (let i=1;i<=2;i++) {
    const sl = document.getElementById('sl'+i);
    if (sl) sl.className = 'bs-step-line' + (i<active?' done':'');
  }
}

function toggleItem(itemId, price) {
  const el  = document.getElementById('mitem-'+itemId);
  const chk = document.getElementById('chk-'+itemId);
  const qty = document.getElementById('qty-'+itemId);
  if (selectedItems[itemId]) {
    delete selectedItems[itemId];
    el.classList.remove('selected');
    chk.checked = false;
  } else {
    const defaultQty = getDefaultMenuQty();
    selectedItems[itemId] = {price, qty: defaultQty, name: el.dataset.name};
    el.classList.add('selected');
    chk.checked = true;
    if (qty) qty.value = defaultQty;
  }
  recalc();
}

function changeQty(itemId, price, delta) {
  const qtyEl = document.getElementById('qty-'+itemId);
  if (!qtyEl) return;
  let q = Math.max(1, (parseInt(qtyEl.value)||1) + delta);
  qtyEl.value = q;
  if (selectedItems[itemId]) { selectedItems[itemId].qty = q; recalc(); }
}

function onQtyInput(itemId, price) {
  const qtyEl = document.getElementById('qty-'+itemId);
  if (!qtyEl) return;
  let q = Math.max(1, parseInt(qtyEl.value)||1);
  qtyEl.value = q;
  if (selectedItems[itemId]) { selectedItems[itemId].qty = q; recalc(); }
}

function recalc() {
  itemsTotal = 0;
  const ids  = Object.keys(selectedItems);
  ids.forEach(id => { itemsTotal += selectedItems[id].price * selectedItems[id].qty; });

  // Cart
  const cartBox   = document.getElementById('cartBox');
  const cartItems = document.getElementById('cartItems');
  const cartCount = document.getElementById('cartCount');
  const cartTotal = document.getElementById('cartTotal');
  if (ids.length === 0) {
    if (cartBox) cartBox.classList.remove('has-items');
  } else {
    if (cartBox) cartBox.classList.add('has-items');
    let html = '';
    ids.forEach(id => {
      const it  = selectedItems[id];
      const sub = it.price * it.qty;
      html += `<div class="bs-cart-row"><span class="bs-cart-name">${escHtml(it.name)}</span><div class="bs-cart-row-right"><span class="bs-cart-qty">×${it.qty} @ ₹${fmt(it.price)}</span><span class="bs-cart-subtotal">₹${fmt(sub)}</span></div></div>`;
    });
    if (cartItems) cartItems.innerHTML = html;
    if (cartCount) cartCount.textContent = ids.length + ' item' + (ids.length>1?'s':'');
    if (cartTotal) cartTotal.textContent = '₹' + fmt(itemsTotal);
  }

  // Amount display (read-only)
  const amtDisplay = document.getElementById('amtDisplayVal');
  const hiddenAmt  = document.getElementById('hiddenAmt');
  const summaryItemCount = document.getElementById('summaryItemCount');
  const summaryAmt = document.getElementById('summaryAmt');
  const submitBtn  = document.getElementById('submitBtn');
  const submitHint = document.getElementById('submitHint');

  if (amtDisplay) amtDisplay.textContent = '₹' + fmt(itemsTotal);
  if (hiddenAmt)  hiddenAmt.value        = itemsTotal;
  if (summaryItemCount) summaryItemCount.textContent = ids.length + ' item' + (ids.length!==1?'s':'');
  if (summaryAmt) summaryAmt.textContent = '₹' + fmt(itemsTotal);

  // Enable submit only when items selected
  if (submitBtn) submitBtn.disabled = ids.length === 0;
  if (submitHint) submitHint.style.display = ids.length === 0 ? 'block' : 'none';

  setStep(ids.length > 0 ? 3 : 2);
}

function filterCat(cat, tabEl) {
  document.querySelectorAll('.bs-cat-tab').forEach(t => t.classList.remove('active'));
  if (tabEl) tabEl.classList.add('active');
  document.querySelectorAll('.bs-menu-item').forEach(el => {
    el.style.display = (cat === 'all' || el.dataset.cat === cat) ? '' : 'none';
  });
}

function fmt(n) { return Number(n).toLocaleString('en-IN', {maximumFractionDigits:0}); }
function escHtml(s) { return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

document.getElementById('eventSelect')?.addEventListener('change', onEventChange);

(function(){
  syncBookingSections(false);
  recalc();
})();
</script>

<?php endif; ?>
<?php require_once '../includes/footer.php'; ?>