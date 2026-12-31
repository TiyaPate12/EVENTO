<?php
require_once 'config/db.php';
require_once 'config/auth.php';
require_once 'includes/budget_helpers.php';
require_once 'provider/payment_helpers.php';

$pdo->exec(
  "CREATE TABLE IF NOT EXISTS inquiries (
    inquiry_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(191) NOT NULL,
    phone VARCHAR(50) DEFAULT NULL,
    event_type VARCHAR(100) DEFAULT NULL,
    subject VARCHAR(191) DEFAULT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

requireLogin();
$role    = $_SESSION['user_role'] ?? 'user';
$user_id = (int)($_SESSION['user_id'] ?? 0);
function q1($p,$s,$a=[]){$x=$p->prepare($s);$x->execute($a);return $x->fetch()?:[];}
function qa($p,$s,$a=[]){$x=$p->prepare($s);$x->execute($a);return $x->fetchAll();}
function qv($p,$s,$a=[],$d=0){$x=$p->prepare($s);$x->execute($a);$v=$x->fetchColumn();return $v!==false?$v:$d;}
$user = q1($pdo,"SELECT * FROM users WHERE user_id=?",[$user_id]);
$display_name = $user['full_name'] ?? ($_SESSION['user_name'] ?? 'User');
$first = explode(' ',$display_name)[0];
$init  = strtoupper(substr($display_name ?: 'U',0,1));
$greet = date('H')<12?'Good Morning':(date('H')<17?'Good Afternoon':'Good Evening');
// USER stats
$my_ev=$my_bk=0;$tot_bud=$used_bud=0;$u_events=$u_books=[];
if($role==='user'){
  $my_ev=qv($pdo,"SELECT COUNT(*) FROM events WHERE user_id=?",[$user_id]);
  $my_bk=qv($pdo,"SELECT COUNT(*) FROM bookings b JOIN events e ON b.event_id=e.event_id WHERE e.user_id=?",[$user_id]);
  $br=getUserBudgetSummary($pdo,$user_id);
  $tot_bud=$br['total_budget']??0;$used_bud=$br['total_spent']??0;
  $u_events=qa($pdo,"SELECT ev.*,ec.category_name FROM events ev JOIN event_categories ec ON ev.category_id=ec.category_id WHERE ev.user_id=? ORDER BY ev.event_date DESC LIMIT 5",[$user_id]);
  $u_books=qa($pdo,"SELECT b.*,sp.service_type,u2.full_name pname FROM bookings b JOIN service_providers sp ON b.provider_id=sp.provider_id JOIN users u2 ON sp.user_id=u2.user_id JOIN events e ON b.event_id=e.event_id WHERE e.user_id=? ORDER BY b.booking_date DESC LIMIT 5",[$user_id]);
}
$pct=$tot_bud>0?min(100,round($used_bud/$tot_bud*100)):0;
$rem=$tot_bud-$used_bud;
// ADMIN stats
$a_users=$a_prov=$a_ev=$a_bk=$a_pend=$a_inq=0;$a_books=$a_regs=[];
if($role==='admin'){
  $a_users=qv($pdo,"SELECT COUNT(*) FROM users WHERE role='user'");
  $a_prov=qv($pdo,"SELECT COUNT(*) FROM users WHERE role='provider'");
  $a_ev=qv($pdo,"SELECT COUNT(*) FROM events");
  $a_bk=qv($pdo,"SELECT COUNT(*) FROM bookings");
  $a_pend=qv($pdo,"SELECT COUNT(*) FROM bookings WHERE booking_status='Pending'");
  $a_inq=qv($pdo,"SELECT COUNT(*) FROM inquiries");
  $a_books=qa($pdo,"SELECT b.booking_id,b.booking_status,b.booking_date,u.full_name uname,sp.service_type FROM bookings b JOIN events e ON b.event_id=e.event_id JOIN users u ON e.user_id=u.user_id JOIN service_providers sp ON b.provider_id=sp.provider_id ORDER BY b.booking_date DESC LIMIT 8");
  $a_regs=qa($pdo,"SELECT full_name,email,city,role,created_at FROM users ORDER BY created_at DESC LIMIT 6");
}
// PROVIDER stats
$prov=[];$pid=null;$p_tot=$p_pend=$p_appr=0;$p_rat=0;$p_books=$p_feed=[];$p_new_pay=0;
if($role==='provider'){
  $prov=q1($pdo,"SELECT * FROM service_providers WHERE user_id=?",[$user_id]);
  $pid=$prov['provider_id']??null;
  if($pid){
    $p_tot=qv($pdo,"SELECT COUNT(*) FROM bookings WHERE provider_id=?",[$pid]);
    $p_pend=qv($pdo,"SELECT COUNT(*) FROM bookings WHERE provider_id=? AND booking_status='Pending'",[$pid]);
    $p_appr=qv($pdo,"SELECT COUNT(*) FROM bookings WHERE provider_id=? AND booking_status='Approved'",[$pid]);
    $p_rat=round((float)qv($pdo,"SELECT AVG(rating) FROM feedback WHERE provider_id=?",[$pid],0),1);
    $p_new_pay=getProviderUnreadPaymentCount($pdo,(int)$pid);
    $p_books=qa($pdo,"SELECT b.*,u.full_name uname,ec.category_name,e.event_date,e.location FROM bookings b JOIN events e ON b.event_id=e.event_id JOIN users u ON e.user_id=u.user_id JOIN event_categories ec ON e.category_id=ec.category_id WHERE b.provider_id=? ORDER BY b.booking_date DESC LIMIT 6",[$pid]);
    $p_feed=qa($pdo,"SELECT f.*,u.full_name FROM feedback f JOIN users u ON f.user_id=u.user_id WHERE f.provider_id=? ORDER BY f.feedback_date DESC LIMIT 4",[$pid]);
  }
}
$pend_all=($role==='admin'?$a_pend:0)+($role==='provider'?($p_pend+$p_new_pay):0);
?><!doctype html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard — Evento</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link href="assets/css/evento-global.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
/* ─────────────────────────────────────────────
   DASHBOARD — Evento Design System
   Uses: --ev-ink, --ev-navy, --ev-purple, --ev-violet,
         --ev-gold, --ev-gold2, --ff-display, --ff-body
───────────────────────────────────────────── */
:root {
  --db-bg:    #f4f2fb;
  --db-s1:    #ffffff;
  --db-s2:    #faf9ff;
  --db-bd:    rgba(106,13,173,.10);
  --db-bd2:   rgba(106,13,173,.20);
  --sb-w:     256px;
  --tb-h:     62px;
  --rad:      10px;
  --ease:     cubic-bezier(.22,1,.36,1);
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html,body{height:100%;overflow:hidden}
body{font-family:var(--ff-body);background:var(--db-bg);color:var(--ev-ink);font-size:14px}

/* ── SHELL ── */
.shell{display:flex;height:100vh;overflow:hidden}

/* ── SIDEBAR ── */
.sb{
  width:var(--sb-w);flex-shrink:0;
  background:linear-gradient(180deg,var(--ev-navy) 0%,#0d0b2e 100%);
  border-right:1px solid rgba(255,255,255,.05);
  display:flex;flex-direction:column;
  height:100vh;overflow-y:auto;overflow-x:hidden;
  position:relative;z-index:20;
}
.sb::-webkit-scrollbar{width:0}

/* logo strip */
.sb-logo{
  display:flex;align-items:center;gap:11px;
  padding:24px 20px 20px;
  border-bottom:1px solid rgba(255,255,255,.06);
}
.sb-mark{
  width:34px;height:34px;border-radius:8px;
  background:linear-gradient(135deg,var(--ev-gold),var(--ev-gold2));
  display:flex;align-items:center;justify-content:center;flex-shrink:0;
}
.sb-mark svg{width:16px;height:16px}
.sb-wordmark{font-family:var(--ff-display);font-size:20px;font-weight:400;
  color:#fff;letter-spacing:.06em}
.sb-wordmark b{color:var(--ev-gold);font-weight:600}

/* section label */
.sb-sec{
  font-size:9px;font-weight:700;letter-spacing:.22em;text-transform:uppercase;
  color:rgba(255,255,255,.22);padding:18px 20px 6px;
}

/* nav link */
.sb-a{
  display:flex;align-items:center;gap:10px;
  padding:10px 12px 10px 16px;margin:1px 8px;
  border-radius:8px;font-size:13px;font-weight:400;
  color:rgba(255,255,255,.50);text-decoration:none;
  border:1px solid transparent;
  transition:all .18s;
}
.sb-a:hover{
  background:rgba(106,13,173,.22);
  color:rgba(255,255,255,.88);
  border-color:rgba(106,13,173,.3);
}
.sb-a.on{
  background:rgba(232,168,56,.12);
  color:var(--ev-gold2);
  border-color:rgba(232,168,56,.22);
}
.sb-a.on .ic{background:rgba(232,168,56,.15);color:var(--ev-gold)}
.sb-a.danger{color:rgba(239,68,68,.45)}
.sb-a.danger:hover{color:rgba(239,68,68,.8);background:rgba(239,68,68,.08);border-color:rgba(239,68,68,.15)}

/* icon bubble */
.ic{
  width:30px;height:30px;border-radius:7px;
  display:flex;align-items:center;justify-content:center;
  flex-shrink:0;color:rgba(255,255,255,.35);
  background:rgba(255,255,255,.04);
  transition:all .18s;
}
.sb-a:hover .ic{background:rgba(106,13,173,.25);color:rgba(255,255,255,.8)}
.ic svg{width:14px;height:14px}

/* badge */
.sb-badge{
  margin-left:auto;
  background:var(--ev-gold);color:var(--ev-ink);
  font-size:9px;font-weight:700;
  padding:2px 7px;border-radius:20px;
}

/* user foot */
.sb-foot{margin-top:auto;padding:14px;border-top:1px solid rgba(255,255,255,.06)}
.sb-user{
  display:flex;align-items:center;gap:10px;
  padding:10px 11px;border-radius:9px;
  background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.07);
}
.sb-av{
  width:34px;height:34px;border-radius:50%;flex-shrink:0;
  background:linear-gradient(135deg,var(--ev-gold),var(--ev-gold2));
  display:flex;align-items:center;justify-content:center;
  font-family:var(--ff-display);font-size:15px;color:var(--ev-ink);
}
.sb-uname{font-size:12.5px;font-weight:600;color:#fff;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.sb-urole{font-size:10px;color:rgba(255,255,255,.35);margin-top:2px;display:flex;align-items:center;gap:5px}
.sb-rdot{width:5px;height:5px;border-radius:50%;background:var(--ev-gold);flex-shrink:0}

/* ── MAIN ── */
.main{flex:1;min-width:0;display:flex;flex-direction:column;height:100vh;overflow:hidden}

/* topbar */
.tb{
  height:var(--tb-h);flex-shrink:0;
  background:var(--db-s1);border-bottom:1px solid var(--db-bd);
  display:flex;align-items:center;justify-content:space-between;
  padding:0 28px;z-index:5;
  box-shadow:0 1px 12px rgba(26,26,110,.05);
}
.tb-l{display:flex;align-items:center;gap:12px}
.ham{
  width:32px;height:32px;border-radius:7px;
  background:transparent;border:1px solid var(--db-bd);
  display:none;align-items:center;justify-content:center;
  cursor:pointer;color:var(--ev-muted);transition:all .15s;
}
.ham:hover{background:var(--ev-cream);color:var(--ev-ink)}
.ham svg{width:14px;height:14px}
.tb-title{font-family:var(--ff-display);font-size:1.25rem;font-weight:300;color:var(--ev-ink)}
.tb-sub{font-size:10.5px;color:var(--ev-muted);margin-top:1px}

/* topbar right */
.tb-r{display:flex;align-items:center;gap:9px}
.btn{
  display:inline-flex;align-items:center;gap:6px;
  font-family:var(--ff-body);font-size:12px;font-weight:600;
  letter-spacing:.05em;text-transform:uppercase;
  padding:8px 18px;border-radius:4px;
  cursor:pointer;text-decoration:none;border:none;
  transition:all .2s;
}
.btn svg{width:12px;height:12px}
.btn-gold{
  background:var(--ev-gold);color:var(--ev-ink);
  box-shadow:0 4px 14px rgba(232,168,56,.25);
}
.btn-gold:hover{background:var(--ev-gold2);transform:translateY(-1px);box-shadow:0 8px 20px rgba(232,168,56,.35);color:var(--ev-ink)}
.btn-ghost{
  background:transparent;border:1px solid var(--db-bd2);
  color:var(--ev-muted);
}
.btn-ghost:hover{border-color:var(--ev-violet);color:var(--ev-violet)}
.nb{
  width:32px;height:32px;border-radius:8px;
  background:var(--db-s2);border:1px solid var(--db-bd);
  display:flex;align-items:center;justify-content:center;
  cursor:pointer;position:relative;color:var(--ev-muted);
  transition:all .15s;
}
.nb:hover{border-color:var(--ev-violet);color:var(--ev-violet)}
.nb svg{width:14px;height:14px}
.nb-dot{position:absolute;top:5px;right:5px;width:7px;height:7px;border-radius:50%;
  background:var(--ev-gold);border:2px solid #fff}

/* ── SCROLL BODY ── */
.body{flex:1;overflow-y:auto;padding:24px 28px 60px;scroll-behavior:smooth}
.body::-webkit-scrollbar{width:5px}
.body::-webkit-scrollbar-track{background:transparent}
.body::-webkit-scrollbar-thumb{background:var(--db-bd2);border-radius:3px}

/* ── SECTION HEADING ── */
.sec-h{display:flex;align-items:center;gap:10px;margin-bottom:16px}
.sec-h-title{font-family:var(--ff-display);font-size:1.3rem;font-weight:300;color:var(--ev-ink)}
.sec-h-title em{font-style:italic;color:var(--ev-violet)}
.sec-h::after{content:'';flex:1;height:1px;background:var(--db-bd)}
.sec-h-link{
  font-size:10px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;
  color:var(--ev-violet);text-decoration:none;
  padding:5px 12px;border-radius:4px;
  border:1px solid rgba(106,13,173,.18);background:rgba(106,13,173,.05);
  display:flex;align-items:center;gap:5px;
  flex-shrink:0;transition:all .18s;
}
.sec-h-link:hover{background:rgba(106,13,173,.1);color:var(--ev-violet);border-color:rgba(106,13,173,.3)}
.sec-h-link svg{width:11px;height:11px}

/* ── HERO BANNER ── */
.hero{
  position:relative;border-radius:14px;overflow:hidden;
  margin-bottom:22px;min-height:270px;
  display:flex;align-items:flex-end;
  animation:riseUp .7s var(--ease) both;
  box-shadow:0 16px 48px rgba(26,26,110,.18);
}
.hero-img{
  position:absolute;inset:0;
  background:url('https://images.unsplash.com/photo-1519671482749-fd09be7ccebf?w=1400&q=80') center/cover;
  transition:transform 9s ease;
}
.hero:hover .hero-img{transform:scale(1.04)}
.hero-grad{
  position:absolute;inset:0;
  background:linear-gradient(to top,rgba(10,8,46,.98) 0%,rgba(26,26,110,.65) 50%,rgba(26,26,110,.25) 100%);
}
/* decorative grain */
.hero::after{
  content:'';position:absolute;inset:0;
  background-image:url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.04'/%3E%3C/svg%3E");
  background-size:200px;opacity:.35;pointer-events:none;z-index:1;
}
.hero-body{position:relative;z-index:2;padding:28px 34px}
.hero-tag{
  display:inline-flex;align-items:center;gap:9px;
  font-size:9.5px;font-weight:600;letter-spacing:.28em;text-transform:uppercase;
  color:var(--ev-gold);margin-bottom:10px;
}
.hero-tag::before{content:'';width:18px;height:1px;background:var(--ev-gold)}
.hero-h{
  font-family:var(--ff-display);
  font-size:clamp(1.9rem,3.2vw,3.1rem);
  font-weight:300;line-height:1.08;color:#fff;margin-bottom:9px;
}
.hero-h em{font-style:italic;color:var(--ev-gold2)}
.hero-sub{
  font-size:13.5px;font-weight:300;
  color:rgba(255,255,255,.48);max-width:400px;line-height:1.75;margin-bottom:22px;
}
.hero-btns{display:flex;gap:10px;flex-wrap:wrap}

/* ── STAT STRIP ── */
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:22px}
.stat{
  background:var(--db-s1);border:1px solid var(--db-bd);
  border-radius:var(--rad);padding:16px 18px;
  display:flex;align-items:center;gap:13px;
  animation:riseUp .5s var(--ease) both;
  transition:all .22s;
  box-shadow:0 2px 10px rgba(26,26,110,.05);
}
.stat:hover{border-color:var(--db-bd2);transform:translateY(-2px);box-shadow:0 8px 24px rgba(26,26,110,.1)}
.stat-ico{width:42px;height:42px;border-radius:9px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.stat-ico svg{width:18px;height:18px}
.stat-num{font-family:var(--ff-display);font-size:1.75rem;line-height:1}
.stat-lbl{font-size:10px;font-weight:600;letter-spacing:.12em;text-transform:uppercase;color:var(--ev-muted);margin-top:3px}

/* ── EXPANDABLE CARDS ── */
.cards-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(285px,1fr));gap:14px;margin-bottom:22px}
.xcard{
  background:var(--db-s1);border:1px solid var(--db-bd);
  border-radius:var(--rad);overflow:hidden;
  animation:riseUp .55s var(--ease) both;
  transition:all .25s;
  box-shadow:0 2px 12px rgba(26,26,110,.05);
}
.xcard:hover{border-color:var(--db-bd2);box-shadow:0 12px 36px rgba(26,26,110,.12)}
.xcard-img{position:relative;height:152px;overflow:hidden;flex-shrink:0}
.xcard-img img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .65s var(--ease)}
.xcard:hover .xcard-img img{transform:scale(1.08)}
.xcard-img-over{position:absolute;inset:0;background:linear-gradient(to top,rgba(13,11,26,.92),transparent 55%)}
.xcard-pill{
  position:absolute;top:10px;right:10px;
  background:rgba(13,11,26,.7);backdrop-filter:blur(8px);
  border:1px solid rgba(232,168,56,.3);border-radius:30px;
  padding:3px 11px;font-size:9px;font-weight:700;letter-spacing:.1em;
  text-transform:uppercase;color:var(--ev-gold);
}
.xcard-top{
  display:flex;align-items:center;gap:12px;
  padding:15px 18px;cursor:pointer;transition:background .18s;user-select:none;
}
.xcard-top:hover{background:rgba(106,13,173,.03)}
.xcard-ico{width:40px;height:40px;border-radius:9px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.xcard-ico svg{width:18px;height:18px}
.xcard-label{font-size:13.5px;font-weight:600;color:var(--ev-ink)}
.xcard-sub{font-size:11px;color:var(--ev-muted);margin-top:2px;letter-spacing:.06em;text-transform:uppercase;font-weight:500}
.xcard-chev{margin-left:auto;color:var(--ev-muted);flex-shrink:0;transition:transform .35s var(--ease)}
.xcard-chev svg{width:16px;height:16px}
.xcard.open .xcard-chev{transform:rotate(180deg)}
.xcard-body{max-height:0;overflow:hidden;transition:max-height .5s var(--ease),opacity .35s ease;opacity:0}
.xcard.open .xcard-body{max-height:600px;opacity:1}
.xcard-inner{padding:0 18px 18px;border-top:1px solid var(--db-bd)}
.xcard-desc{font-size:12.5px;color:var(--ev-muted);line-height:1.7;padding:13px 0 14px;font-weight:300}
.xcard-btn{
  display:inline-flex;align-items:center;gap:6px;
  font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;
  color:var(--ev-violet);text-decoration:none;
  padding:8px 16px;border-radius:4px;
  border:1px solid rgba(106,13,173,.2);background:rgba(106,13,173,.05);
  transition:all .2s;
}
.xcard-btn:hover{background:rgba(106,13,173,.1);border-color:rgba(106,13,173,.35);color:var(--ev-violet)}
.xcard-btn svg{width:12px;height:12px;transition:transform .18s}
.xcard:hover .xcard-btn svg{transform:translateX(3px)}
.xcard-meta{display:flex;gap:16px;flex-wrap:wrap;padding-top:13px;margin-top:13px;border-top:1px solid var(--db-bd)}
.xcard-kv{display:flex;flex-direction:column;gap:3px}
.xcard-k{font-size:9px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--ev-muted)}
.xcard-v{font-size:13px;font-weight:600;color:var(--ev-ink)}

/* ── PANELS ── */
.panels{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:22px}
.panel{
  background:var(--db-s1);border:1px solid var(--db-bd);
  border-radius:var(--rad);overflow:hidden;
  animation:riseUp .6s var(--ease) both;animation-delay:.1s;
  box-shadow:0 2px 12px rgba(26,26,110,.05);
}
.panel-h{
  display:flex;align-items:center;justify-content:space-between;
  padding:14px 18px;border-bottom:1px solid var(--db-bd);
  background:linear-gradient(135deg,rgba(26,26,110,.025),rgba(106,13,173,.015));
}
.panel-t{
  font-family:var(--ff-display);font-size:1.05rem;font-weight:300;color:var(--ev-ink);
  display:flex;align-items:center;gap:8px;
}
.panel-t em{font-style:italic;color:var(--ev-violet)}
.pt-dot{width:5px;height:5px;border-radius:50%;background:linear-gradient(135deg,var(--ev-gold),var(--ev-gold2));flex-shrink:0}

/* ── TABLE ── */
.t{width:100%;border-collapse:collapse}
.t thead th{
  font-size:8.5px;font-weight:700;letter-spacing:.2em;text-transform:uppercase;
  color:var(--ev-muted);padding:9px 18px;
  border-bottom:1px solid var(--db-bd);
  background:rgba(106,13,173,.025);text-align:left;white-space:nowrap;
}
.t tbody td{
  padding:11px 18px;color:var(--ev-ink);font-size:12.5px;
  border-bottom:1px solid rgba(106,13,173,.05);vertical-align:middle;
}
.t tbody tr:last-child td{border-bottom:none}
.t tbody tr{transition:background .12s}
.t tbody tr:hover td{background:rgba(106,13,173,.025)}
.fw{font-weight:600}.mt{color:var(--ev-muted);font-size:11.5px}

/* ── STATUS BADGE ── */
.bx{
  display:inline-flex;align-items:center;gap:4px;
  font-size:9px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;
  padding:3px 10px;border-radius:20px;
}
.bx::before{content:'';width:4px;height:4px;border-radius:50%;background:currentColor}
.b-ok{background:rgba(10,122,69,.08);color:#0a7a45;border:1px solid rgba(10,122,69,.18)}
.b-wn{background:rgba(180,83,9,.07);color:#b45309;border:1px solid rgba(180,83,9,.18)}
.b-er{background:rgba(192,57,43,.07);color:#c0392b;border:1px solid rgba(192,57,43,.18)}
.b-in{background:rgba(106,13,173,.07);color:var(--ev-violet);border:1px solid rgba(106,13,173,.2)}

/* ── EMPTY STATE ── */
.empty{padding:28px;text-align:center}
.empty-ico{width:44px;height:44px;border-radius:10px;background:rgba(106,13,173,.06);border:1px solid var(--db-bd);display:flex;align-items:center;justify-content:center;margin:0 auto 11px}
.empty-ico svg{width:20px;height:20px;color:var(--ev-muted)}
.empty-txt{font-size:12px;color:var(--ev-muted);line-height:1.7}
.empty-txt a{color:var(--ev-violet);font-weight:600;text-decoration:none}
.empty-txt a:hover{text-decoration:underline}

/* ── BUDGET CARD ── */
.bud-wrap{padding:18px}
.bud-ring{display:flex;align-items:center;gap:18px;margin-bottom:16px}
.bud-row{display:flex;justify-content:space-between;align-items:center;padding:9px 0;border-bottom:1px solid var(--db-bd)}
.bud-row:last-child{border-bottom:none}
.bud-lbl{font-size:12px;color:var(--ev-muted);display:flex;align-items:center;gap:8px;font-weight:400}
.bud-dot{width:7px;height:7px;border-radius:2px}
.bud-val{font-family:var(--ff-display);font-size:1.25rem;color:var(--ev-ink)}

/* ── STAT CARDS (admin/provider) ── */
.sc{
  background:var(--db-s1);border:1px solid var(--db-bd);
  border-radius:var(--rad);padding:20px 18px;
  position:relative;overflow:hidden;
  animation:riseUp .5s var(--ease) both;
  transition:all .22s;
  box-shadow:0 2px 12px rgba(26,26,110,.05);
}
.sc:hover{border-color:var(--db-bd2);transform:translateY(-3px);box-shadow:0 10px 30px rgba(26,26,110,.1)}
.sc-glow{position:absolute;top:-28px;right:-28px;width:90px;height:90px;border-radius:50%;filter:blur(28px);opacity:.12}
.sc-h{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:15px}
.sc-ico{width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center}
.sc-ico svg{width:18px;height:18px}
.sc-tag{font-size:9px;font-weight:700;padding:3px 10px;border-radius:20px;letter-spacing:.06em}
.sc-num{font-family:var(--ff-display);font-size:2.6rem;line-height:1;margin-bottom:4px;font-weight:300}
.sc-lbl{font-size:9.5px;font-weight:600;letter-spacing:.14em;text-transform:uppercase;color:var(--ev-muted)}

/* ── ALERT BAR ── */
.alert-bar{
  display:flex;align-items:center;gap:13px;
  padding:13px 18px;border-radius:var(--rad);
  margin-bottom:20px;
  border:1px solid rgba(180,83,9,.2);
  background:rgba(180,83,9,.05);
  animation:riseUp .4s var(--ease) both;
}
.alert-ico{width:34px;height:34px;border-radius:8px;background:rgba(180,83,9,.1);display:flex;align-items:center;justify-content:center;flex-shrink:0}
.alert-ico svg{width:16px;height:16px;color:#b45309}
.alert-txt{font-size:13px;font-weight:400;color:var(--ev-ink)}
.alert-txt strong{font-weight:700}
.alert-a{
  margin-left:auto;font-size:9.5px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;
  color:var(--ev-violet);text-decoration:none;
  padding:7px 14px;border-radius:4px;border:1px solid rgba(106,13,173,.2);
  background:rgba(106,13,173,.06);white-space:nowrap;transition:all .18s;
}
.alert-a:hover{background:rgba(106,13,173,.12);color:var(--ev-violet)}

/* ── QUICK LINKS ── */
.ql{padding:6px}
.ql-a{
  display:flex;align-items:center;gap:11px;
  padding:10px 11px;border-radius:8px;
  text-decoration:none;transition:all .16s;border:1px solid transparent;
}
.ql-a:hover{background:rgba(106,13,173,.04);border-color:var(--db-bd)}
.ql-ico{
  width:34px;height:34px;border-radius:8px;
  display:flex;align-items:center;justify-content:center;flex-shrink:0;
  background:rgba(106,13,173,.06);border:1px solid var(--db-bd);
}
.ql-ico svg{width:14px;height:14px;color:var(--ev-muted)}
.ql-a:hover .ql-ico{background:rgba(232,168,56,.1);border-color:rgba(232,168,56,.2)}
.ql-a:hover .ql-ico svg{color:var(--ev-gold)}
.ql-t{font-size:12.5px;font-weight:600;color:var(--ev-ink)}
.ql-s{font-size:10.5px;color:var(--ev-muted);margin-top:1px}
.ql-arr{margin-left:auto;color:var(--ev-muted)}
.ql-arr svg{width:13px;height:13px}

/* ── FEEDBACK ── */
.fb{padding:13px 18px;border-bottom:1px solid var(--db-bd)}
.fb:last-child{border-bottom:none}
.fb-top{display:flex;justify-content:space-between;margin-bottom:5px}
.fb-name{font-size:12.5px;font-weight:600;color:var(--ev-ink)}
.stars{display:flex;gap:2px}
.star{width:11px;height:11px}
.star.on path{fill:var(--ev-gold);stroke:var(--ev-gold)}
.star.off path{fill:rgba(0,0,0,.07);stroke:rgba(0,0,0,.1)}
.fb-text{font-size:12px;color:var(--ev-muted);line-height:1.65;font-weight:300}
.fb-date{font-size:10px;color:rgba(138,135,153,.6);margin-top:4px}

/* ── PROVIDER PROFILE ── */
.prof{padding:18px}
.prof-top{display:flex;align-items:center;gap:12px;padding-bottom:14px;border-bottom:1px solid var(--db-bd);margin-bottom:12px}
.prof-av{
  width:48px;height:48px;border-radius:50%;flex-shrink:0;
  background:linear-gradient(135deg,var(--ev-navy),var(--ev-violet));
  display:flex;align-items:center;justify-content:center;
  font-family:var(--ff-display);font-size:20px;color:#fff;
}
.prof-name{font-size:13px;font-weight:700;color:var(--ev-ink)}
.prof-type{font-size:11px;color:var(--ev-violet);margin-top:2px;font-weight:500}
.prof-row{display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--db-bd);font-size:12.5px}
.prof-row:last-child{border-bottom:none}
.prof-row .l{color:var(--ev-muted)}.prof-row .v{font-weight:600;color:var(--ev-ink)}

/* ── GRID HELPERS ── */
.g4{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:22px}
.g2{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr);gap:14px;margin-bottom:22px}
.col{display:flex;flex-direction:column;gap:14px}

/* summary row (admin) */
.sum-row{
  display:flex;justify-content:space-between;align-items:center;
  padding:11px 18px;border-bottom:1px solid var(--db-bd);
}
.sum-row:last-child{border-bottom:none}
.sum-row span:first-child{font-size:12.5px;color:var(--ev-muted)}
.sum-num{font-family:var(--ff-display);font-size:1.3rem}

/* ── ANIMATIONS ── */
@keyframes riseUp{from{opacity:0;transform:translateY(16px)}to{opacity:1;transform:translateY(0)}}

/* ── OVERLAY ── */
.ov{display:none;position:fixed;inset:0;background:rgba(13,11,26,.55);z-index:15;backdrop-filter:blur(3px)}
.ov.show{display:block}

/* ── RESPONSIVE ── */
@media(max-width:1100px){.panels{grid-template-columns:1fr}.g2{grid-template-columns:1fr}.cards-grid{grid-template-columns:1fr 1fr}}
@media(max-width:900px){
  .sb{position:fixed;left:calc(-1*var(--sb-w));top:0;transition:left .35s var(--ease)}
  .sb.open{left:0}
  .ham{display:flex}
  .stats{grid-template-columns:1fr 1fr}
  .g4{grid-template-columns:1fr 1fr}
  .cards-grid{grid-template-columns:1fr}
  .body{padding:18px 16px 50px}
}
@media(max-width:500px){
  .stats{grid-template-columns:1fr 1fr}
  .tb{padding:0 14px}
  .btn-ghost{display:none}
}
</style>
</head>
<body>
<div class="ov" id="ov" onclick="closeSb()"></div>

<div class="shell">
<!-- ══════════ SIDEBAR ══════════ -->
<aside class="sb" id="sb">
  <div class="sb-logo">
    <div class="sb-mark">
      <svg viewBox="0 0 24 24" fill="none" stroke="#0d0b1a" stroke-width="2.5" stroke-linecap="round">
        <path d="M12 2L2 7l10 5 10-5-10-5z"/>
        <path d="M2 17l10 5 10-5"/>
        <path d="M2 12l10 5 10-5"/>
      </svg>
    </div>
    <div class="sb-wordmark">EV<b>ENTO</b></div>
  </div>

  <div class="sb-sec">Main</div>
  <a href="dashboard.php" class="sb-a on">
    <div class="ic">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
        <rect x="3" y="3" width="7" height="7" rx="1.5"/>
        <rect x="14" y="3" width="7" height="7" rx="1.5"/>
        <rect x="3" y="14" width="7" height="7" rx="1.5"/>
        <rect x="14" y="14" width="7" height="7" rx="1.5"/>
      </svg>
    </div>Dashboard
  </a>

<?php if($role==='user'): ?>
  <div class="sb-sec">Events</div>
  <a href="user/create_event.php" class="sb-a"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg></div>Create Event</a>
  <a href="user/my_events.php" class="sb-a"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></div>My Events</a>
  <div class="sb-sec">Services</div>
  <a href="user/search_services.php" class="sb-a"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></div>Find Services</a>
  <a href="user/bookings.php" class="sb-a"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/></svg></div>My Bookings<?php if($my_bk>0):?><span class="sb-badge"><?=$my_bk?></span><?php endif;?></a>
  <a href="user/book_service.php" class="sb-a"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg></div>Book a Service</a>
  <div class="sb-sec">Finance</div>
  <a href="user/view_budget.php" class="sb-a"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div>Budget</a>
  <a href="user/expenses.php" class="sb-a"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg></div>Expenses</a>
  <div class="sb-sec">Account</div>
  <a href="user/Feedback.php" class="sb-a"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></div>Feedback</a>
  <a href="user/profile.php" class="sb-a"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>Profile</a>

<?php elseif($role==='provider'): ?>
  <div class="sb-sec">Services</div>
  <a href="provider/Manage_services.php" class="sb-a"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="3"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14M4.93 4.93a10 10 0 0 0 0 14.14"/></svg></div>My Services</a>
  <a href="provider/Booking_requests.php" class="sb-a"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></div>Requests<?php if($p_pend>0):?><span class="sb-badge"><?=$p_pend?></span><?php endif;?></a>
  <a href="provider/payments.php" class="sb-a"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg></div>Payments<?php if($p_new_pay>0):?><span class="sb-badge"><?=$p_new_pay?></span><?php endif;?></a>
  <a href="provider/availability.php" class="sb-a"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></div>Availability</a>
  <a href="provider/reviews.php" class="sb-a"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></div>Reviews</a>
  <div class="sb-sec">Account</div>
  <a href="provider/profile.php" class="sb-a"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>Profile</a>

<?php elseif($role==='admin'): ?>
  <div class="sb-sec">Manage</div>
  <a href="admin/manage_users.php" class="sb-a"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>Users</a>
  <a href="admin/manage_providers.php" class="sb-a"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="3"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14M4.93 4.93a10 10 0 0 0 0 14.14"/></svg></div>Providers</a>
  <a href="admin/manage_events.php" class="sb-a"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></div>Events</a>
  <a href="admin/manage_bookings.php" class="sb-a"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></div>Bookings<?php if($a_pend>0):?><span class="sb-badge"><?=$a_pend?></span><?php endif;?></a>
  <div class="sb-sec">More</div>
  <a href="admin/manage_payments.php" class="sb-a"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg></div>Payments</a>
  <a href="admin/Inquiries.php" class="sb-a"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></div>Inquiries</a>
  <a href="admin/manage_venues.php" class="sb-a"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg></div>Venues</a>
  <a href="admin/logs.php" class="sb-a"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg></div>Logs</a>
<?php endif; ?>

  <div style="padding:5px 7px 3px">
    <a href="logout.php" class="sb-a danger">
      <div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg></div>Sign Out
    </a>
  </div>

  <div class="sb-foot">
    <div class="sb-user">
      <div class="sb-av"><?=$init?></div>
      <div style="min-width:0">
        <div class="sb-uname"><?=htmlspecialchars($user['full_name']??'User')?></div>
        <div class="sb-urole"><span class="sb-rdot"></span><?=ucfirst($role)?></div>
      </div>
    </div>
  </div>
</aside>

<!-- ══════════ MAIN ══════════ -->
<div class="main">
  <!-- Topbar -->
  <div class="tb">
    <div class="tb-l">
      <button class="ham" id="ham" onclick="openSb()">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
          <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
        </svg>
      </button>
      <div>
        <div class="tb-title"><?=$greet?>, <em style="font-style:italic;color:var(--ev-violet)"><?=htmlspecialchars($first)?></em></div>
        <div class="tb-sub"><?=date('l, d F Y')?></div>
      </div>
    </div>
    <div class="tb-r">
      <div class="nb">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
          <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
          <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
        </svg>
        <?php if($pend_all>0):?><div class="nb-dot"></div><?php endif;?>
      </div>
      <?php if($role==='user'):?>
        <a href="user/create_event.php" class="btn btn-gold">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>New Event
        </a>
      <?php elseif($role==='provider'):?>
        <a href="provider/Booking_requests.php" class="btn btn-gold">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>Requests
        </a>
      <?php else:?>
        <a href="admin/manage_users.php" class="btn btn-gold">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>Manage
        </a>
      <?php endif;?>
      <a href="logout.php" class="btn btn-ghost">Sign Out</a>
    </div>
  </div>

  <!-- Scrollable body -->
  <div class="body">

<?php if($role==='user'): ?>
<!-- ── HERO ── -->
<div class="hero">
  <div class="hero-img"></div>
  <div class="hero-grad"></div>
  <div class="hero-body">
    <div class="hero-tag">Event Planning Platform</div>
    <div class="hero-h">Create your <em>perfect</em><br>event today</div>
    <div class="hero-sub">Plan weddings, birthdays, corporate events &amp; more. Connect with top vendors, track budgets — all in one place.</div>
    <div class="hero-btns">
      <a href="user/create_event.php" class="btn btn-gold">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" style="width:12px;height:12px"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Start Planning
      </a>
      <a href="user/search_services.php" class="btn btn-ghost" style="color:rgba(255,255,255,.6);border-color:rgba(255,255,255,.2)">Browse Providers</a>
    </div>
  </div>
</div>

<!-- ── USER STATS ── -->
<div class="stats">
  <div class="stat" style="animation-delay:.04s">
    <div class="stat-ico" style="background:rgba(26,26,110,.08)">
      <svg viewBox="0 0 24 24" fill="none" stroke="var(--ev-navy)" stroke-width="1.8" stroke-linecap="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
    </div>
    <div><div class="stat-num" style="color:var(--ev-navy)"><?=$my_ev?></div><div class="stat-lbl">My Events</div></div>
  </div>
  <div class="stat" style="animation-delay:.09s">
    <div class="stat-ico" style="background:rgba(10,122,69,.07)">
      <svg viewBox="0 0 24 24" fill="none" stroke="#0a7a45" stroke-width="1.8" stroke-linecap="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/></svg>
    </div>
    <div><div class="stat-num" style="color:#0a7a45"><?=$my_bk?></div><div class="stat-lbl">Bookings</div></div>
  </div>
  <div class="stat" style="animation-delay:.14s">
    <div class="stat-ico" style="background:rgba(232,168,56,.09)">
      <svg viewBox="0 0 24 24" fill="none" stroke="var(--ev-gold)" stroke-width="1.8" stroke-linecap="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
    </div>
    <div><div class="stat-num" style="color:var(--ev-gold)">&#8377;<?=number_format($tot_bud,0)?></div><div class="stat-lbl">Budget</div></div>
  </div>
  <div class="stat" style="animation-delay:.19s">
    <div class="stat-ico" style="background:rgba(<?=$pct>=80?'192,57,43':'180,83,9'?>,.07)">
      <svg viewBox="0 0 24 24" fill="none" stroke="<?=$pct>=80?'#c0392b':'#b45309'?>" stroke-width="1.8" stroke-linecap="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
    </div>
    <div><div class="stat-num" style="color:<?=$pct>=80?'#c0392b':'#b45309'?>"><?=$pct?>%</div><div class="stat-lbl">Used</div></div>
  </div>
</div>

<!-- ── QUICK ACTION CARDS ── -->
<div class="sec-h">
  <div class="sec-h-title">Quick <em>Actions</em></div>
</div>
<div class="cards-grid">
<?php
$xcards=[
  ['user/create_event.php','https://images.unsplash.com/photo-1511578314322-379afb476865?w=700&q=80','Event Planning','Create an Event','Start planning your next celebration. Choose a date, venue, category and budget in minutes.',$my_ev.' Created','rgba(26,26,110,.09)','var(--ev-navy)','<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',['Events',$my_ev,'Category','All Types']],
  ['user/search_services.php','https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=700&q=80','Services','Find Providers','Browse photographers, caterers, decorators &amp; more. Compare ratings &amp; book instantly.','200+ Providers','rgba(106,13,173,.08)','var(--ev-violet)','<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',['Providers','200+','Bookings',$my_bk]],
  ['user/view_budget.php','https://images.unsplash.com/photo-1554224155-6726b3ff858f?w=700&q=80','Finance','Budget Tracker','Track every rupee. Set category limits and get alerts before you overspend.',$pct.'% Used','rgba(232,168,56,.09)','var(--ev-gold)','<line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',['Total','&#8377;'.number_format($tot_bud,0),'Remaining','&#8377;'.number_format($rem,0)]],
];
foreach($xcards as $i=>[$href,$img,$tag,$title,$desc,$pill,$ibg,$icol,$ipath,$meta]):?>
<div class="xcard" id="xc<?=$i?>" style="animation-delay:<?=($i*.09+.05)?>s">
  <div class="xcard-img">
    <img src="<?=$img?>" alt="<?=$title?>" loading="lazy">
    <div class="xcard-img-over"></div>
    <div class="xcard-pill"><?=$pill?></div>
  </div>
  <div class="xcard-top" onclick="toggleCard('xc<?=$i?>')">
    <div class="xcard-ico" style="background:<?=$ibg?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="<?=$icol?>" stroke-width="1.8" stroke-linecap="round"><?=$ipath?></svg>
    </div>
    <div>
      <div class="xcard-label"><?=$title?></div>
      <div class="xcard-sub"><?=$tag?></div>
    </div>
    <div class="xcard-chev"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="6 9 12 15 18 9"/></svg></div>
  </div>
  <div class="xcard-body">
    <div class="xcard-inner">
      <div class="xcard-desc"><?=$desc?></div>
      <a href="<?=$href?>" class="xcard-btn">Open<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></a>
      <div class="xcard-meta">
        <div class="xcard-kv"><div class="xcard-k"><?=$meta[0]?></div><div class="xcard-v"><?=$meta[1]?></div></div>
        <div class="xcard-kv"><div class="xcard-k"><?=$meta[2]?></div><div class="xcard-v"><?=$meta[3]?></div></div>
      </div>
    </div>
  </div>
</div>
<?php endforeach;?>
</div>

<!-- ── USER ACTIVITY ── -->
<div class="sec-h">
  <div class="sec-h-title">My <em>Activity</em></div>
</div>
<div class="g2">
  <div class="col">
    <!-- Events Table -->
    <div class="panel">
      <div class="panel-h">
        <div class="panel-t"><span class="pt-dot"></span>My <em>Events</em></div>
        <a href="user/my_events.php" class="sec-h-link">All<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></a>
      </div>
      <table class="t"><thead><tr><th>Type</th><th>Date</th><th>Location</th><th>Status</th></tr></thead><tbody>
      <?php if(empty($u_events)):?>
        <tr><td colspan="4"><div class="empty"><div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><rect x="3" y="4" width="18" height="18" rx="2"/></svg></div><div class="empty-txt">No events yet. <a href="user/create_event.php">Create one</a></div></div></td></tr>
      <?php else:foreach($u_events as $ev):?>
        <tr><td class="fw"><?=htmlspecialchars($ev['category_name'])?></td><td class="mt"><?=date('d M Y',strtotime($ev['event_date']))?></td><td><?=htmlspecialchars($ev['location'])?></td><td><span class="bx <?=$ev['status']==='Completed'?'b-ok':'b-in'?>"><?=$ev['status']?></span></td></tr>
      <?php endforeach;endif;?>
      </tbody></table>
    </div>
    <!-- Bookings Table -->
    <div class="panel">
      <div class="panel-h">
        <div class="panel-t"><span class="pt-dot"></span>My <em>Bookings</em></div>
        <a href="user/bookings.php" class="sec-h-link">All<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></a>
      </div>
      <table class="t"><thead><tr><th>Service</th><th>Provider</th><th>Date</th><th>Status</th></tr></thead><tbody>
      <?php if(empty($u_books)):?>
        <tr><td colspan="4"><div class="empty"><div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></div><div class="empty-txt">No bookings yet. <a href="user/search_services.php">Find services</a></div></div></td></tr>
      <?php else:foreach($u_books as $bk):?>
        <tr><td class="fw"><?=htmlspecialchars($bk['service_type'])?></td><td><?=htmlspecialchars($bk['pname'])?></td><td class="mt"><?=$bk['booking_date']?></td><td><?php $bs=['Approved'=>'b-ok','Pending'=>'b-wn','Cancelled'=>'b-er'];echo '<span class="bx '.($bs[$bk['booking_status']]??'b-in').'">'.$bk['booking_status'].'</span>';?></td></tr>
      <?php endforeach;endif;?>
      </tbody></table>
    </div>
  </div>
  <div class="col">
    <!-- Budget Ring -->
    <div class="panel">
      <div class="panel-h">
        <div class="panel-t"><span class="pt-dot"></span>Budget <em>Overview</em></div>
        <a href="user/view_budget.php" class="sec-h-link">Details<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></a>
      </div>
      <div class="bud-wrap">
        <?php
          $r=50;$c=round(2*M_PI*$r,2);$d=round($c*$pct/100,2);
          $ringCol=$pct>=90?'stroke:#c0392b':($pct>=70?'stroke:#b45309':'stroke:url(#gev1)');
        ?>
        <div class="bud-ring">
          <svg width="108" height="108" viewBox="0 0 118 118">
            <defs>
              <linearGradient id="gev1" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0%" stop-color="var(--ev-navy)"/>
                <stop offset="100%" stop-color="var(--ev-violet)"/>
              </linearGradient>
            </defs>
            <circle fill="none" stroke="rgba(106,13,173,.1)" stroke-width="9" cx="59" cy="59" r="<?=$r?>"/>
            <circle fill="none" stroke-width="9" stroke-linecap="round" cx="59" cy="59" r="<?=$r?>"
              style="<?=$ringCol?>"
              stroke-dasharray="<?=$d?> <?=$c?>"
              stroke-dashoffset="<?=round($c/4,2)?>"
              transform="rotate(-90 59 59)"/>
          </svg>
          <div>
            <div style="font-family:var(--ff-display);font-size:2rem;color:var(--ev-violet);line-height:1"><?=$pct?>%</div>
            <div style="font-size:9px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--ev-muted);margin-top:4px">Budget Used</div>
          </div>
        </div>
        <div class="bud-row"><span class="bud-lbl"><span class="bud-dot" style="background:var(--ev-navy)"></span>Total Budget</span><span class="bud-val">&#8377;<?=number_format($tot_bud,0)?></span></div>
        <div class="bud-row"><span class="bud-lbl"><span class="bud-dot" style="background:var(--ev-violet)"></span>Used</span><span class="bud-val">&#8377;<?=number_format($used_bud,0)?></span></div>
        <div class="bud-row"><span class="bud-lbl"><span class="bud-dot" style="background:#0a7a45"></span>Remaining</span><span class="bud-val" style="color:<?=$rem<0?'#c0392b':'#0a7a45'?>"><?=$rem<0?'-':''?>&#8377;<?=number_format(abs($rem),0)?></span></div>
      </div>
    </div>
    <!-- Quick Links -->
    <div class="panel">
      <div class="panel-h"><div class="panel-t"><span class="pt-dot"></span>More <em>Actions</em></div></div>
      <div class="ql">
        <?php foreach([
          ['user/book_service.php','<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>','Book a Service','Confirm a provider'],
          ['user/set_budget.php','<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/>','Set Budget','Allocate funds'],
          ['user/expenses.php','<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>','Track Expenses','Monitor spending'],
          ['user/Feedback.php','<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>','Give Feedback','Rate providers'],
          ['user/profile.php','<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>','My Profile','Update details'],
        ] as [$href,$p,$t,$s]):?>
        <a href="<?=$href?>" class="ql-a">
          <div class="ql-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><?=$p?></svg></div>
          <div><div class="ql-t"><?=$t?></div><div class="ql-s"><?=$s?></div></div>
          <div class="ql-arr"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><polyline points="9 18 15 12 9 6"/></svg></div>
        </a>
        <?php endforeach;?>
      </div>
    </div>
  </div>
</div>

<?php elseif($role==='admin'): ?>
<!-- ── ADMIN ALERT ── -->
<?php if($a_pend>0):?>
<div class="alert-bar">
  <div class="alert-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg></div>
  <div class="alert-txt"><strong><?=$a_pend?></strong> bookings awaiting review</div>
  <a href="admin/manage_bookings.php" class="alert-a">Review Now</a>
</div>
<?php endif;?>

<!-- ── ADMIN STAT CARDS ── -->
<div class="g4">
  <?php foreach([
    ['#1a1a6e','rgba(26,26,110,.09)',$a_users,'Registered Users','Users','<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>'],
    ['#b45309','rgba(180,83,9,.08)',$a_prov,'Service Providers','Providers','<circle cx="12" cy="12" r="3"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14M4.93 4.93a10 10 0 0 0 0 14.14"/>'],
    ['#0a7a45','rgba(10,122,69,.07)',$a_ev,'Total Events','Events','<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>'],
    ['#6a0dad','rgba(106,13,173,.08)',$a_bk,'Total Bookings',$a_pend.' Pending','<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>'],
  ] as $i=>[$c,$bg,$n,$l,$tag,$p]):?>
  <div class="sc" style="animation-delay:<?=($i*.06)?>s">
    <div class="sc-glow" style="background:<?=$c?>"></div>
    <div class="sc-h">
      <div class="sc-ico" style="background:<?=$bg?>"><svg viewBox="0 0 24 24" fill="none" stroke="<?=$c?>" stroke-width="1.8" stroke-linecap="round"><?=$p?></svg></div>
      <span class="sc-tag" style="background:<?=$bg?>;color:<?=$c?>"><?=$tag?></span>
    </div>
    <div class="sc-num" style="color:<?=$c?>"><?=$n?></div>
    <div class="sc-lbl"><?=$l?></div>
  </div>
  <?php endforeach;?>
</div>

<!-- ── ADMIN TABLES ── -->
<div class="g2">
  <div class="col">
    <div class="panel">
      <div class="panel-h">
        <div class="panel-t"><span class="pt-dot"></span>Recent <em>Bookings</em></div>
        <a href="admin/manage_bookings.php" class="sec-h-link">All<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></a>
      </div>
      <table class="t"><thead><tr><th>#</th><th>User</th><th>Service</th><th>Date</th><th>Status</th></tr></thead><tbody>
      <?php if(empty($a_books)):?>
        <tr><td colspan="5"><div class="empty"><div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></div><div class="empty-txt">No bookings yet</div></div></td></tr>
      <?php else:foreach($a_books as $b):?>
        <tr><td class="mt">#<?=$b['booking_id']?></td><td class="fw"><?=htmlspecialchars($b['uname'])?></td><td><?=htmlspecialchars($b['service_type'])?></td><td class="mt"><?=$b['booking_date']?></td><td><?php $bs=['Approved'=>'b-ok','Pending'=>'b-wn','Cancelled'=>'b-er'];echo '<span class="bx '.($bs[$b['booking_status']]??'b-in').'">'.$b['booking_status'].'</span>';?></td></tr>
      <?php endforeach;endif;?>
      </tbody></table>
    </div>
    <div class="panel">
      <div class="panel-h">
        <div class="panel-t"><span class="pt-dot"></span>New <em>Registrations</em></div>
        <a href="admin/manage_users.php" class="sec-h-link">All<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></a>
      </div>
      <table class="t"><thead><tr><th>Name</th><th>Email</th><th>City</th><th>Role</th><th>Joined</th></tr></thead><tbody>
      <?php if(empty($a_regs)):?>
        <tr><td colspan="5"><div class="empty"><div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div><div class="empty-txt">No users yet</div></div></td></tr>
      <?php else:foreach($a_regs as $u):?>
        <tr><td class="fw"><?=htmlspecialchars($u['full_name'])?></td><td class="mt"><?=htmlspecialchars($u['email'])?></td><td><?=$u['city']?></td><td><span class="bx <?=$u['role']==='provider'?'b-wn':'b-in'?>"><?=$u['role']?></span></td><td class="mt"><?=date('d M Y',strtotime($u['created_at']))?></td></tr>
      <?php endforeach;endif;?>
      </tbody></table>
    </div>
  </div>
  <div class="col">
    <div class="panel">
      <div class="panel-h"><div class="panel-t"><span class="pt-dot"></span>Platform <em>Summary</em></div></div>
      <?php foreach([['Total Events',$a_ev,'#1a1a6e'],['Total Inquiries',$a_inq,'#0a7a45'],['Pending Bookings',$a_pend,'#b45309'],['Total Members',($a_users+$a_prov),'#6a0dad']] as [$l,$v,$c]):?>
      <div class="sum-row"><span><?=$l?></span><span class="sum-num" style="color:<?=$c?>"><?=$v?></span></div>
      <?php endforeach;?>
    </div>
    <div class="panel">
      <div class="panel-h"><div class="panel-t"><span class="pt-dot"></span>Quick <em>Actions</em></div></div>
      <div class="ql">
        <?php foreach([
          ['admin/manage_users.php','<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>','Manage Users',''],
          ['admin/manage_providers.php','<circle cx="12" cy="12" r="3"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14M4.93 4.93a10 10 0 0 0 0 14.14"/>','Manage Providers',''],
          ['admin/manage_events.php','<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>','Manage Events',''],
          ['admin/manage_venues.php','<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>','Manage Venues',''],
          ['admin/logs.php','<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/>','Activity Logs',''],
        ] as [$href,$p,$t,$s]):?>
        <a href="<?=$href?>" class="ql-a">
          <div class="ql-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><?=$p?></svg></div>
          <div><div class="ql-t"><?=$t?></div></div>
          <div class="ql-arr"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><polyline points="9 18 15 12 9 6"/></svg></div>
        </a>
        <?php endforeach;?>
      </div>
    </div>
  </div>
</div>

<?php elseif($role==='provider'): ?>
<!-- ── PROVIDER ALERT ── -->
<?php if($p_new_pay>0):?>
<div class="alert-bar">
  <div class="alert-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg></div>
  <div class="alert-txt"><strong><?=$p_new_pay?></strong> new payment<?=$p_new_pay>1?'s':''?> received from users</div>
  <a href="provider/payments.php" class="alert-a">View Payments</a>
</div>
<?php endif;?>
<?php if($p_pend>0):?>
<div class="alert-bar">
  <div class="alert-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg></div>
  <div class="alert-txt"><strong><?=$p_pend?></strong> booking request<?=$p_pend>1?'s':''?> awaiting your response</div>
  <a href="provider/Booking_requests.php" class="alert-a">Respond Now</a>
</div>
<?php endif;?>

<!-- ── PROVIDER STAT CARDS ── -->
<div class="g4">
  <?php foreach([
    ['#1a1a6e','rgba(26,26,110,.09)',$p_tot,'All Requests','Total','<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>'],
    ['#b45309','rgba(180,83,9,.08)',$p_pend,'Pending','Awaiting','<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>'],
    ['#0a7a45','rgba(10,122,69,.07)',$p_appr,'Approved','Confirmed','<polyline points="20 6 9 17 4 12"/>'],
    ['#e8a838','rgba(232,168,56,.09)',$p_rat>0?$p_rat:'—','Avg Rating','Rating','<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>'],
  ] as $i=>[$c,$bg,$n,$l,$tag,$p]):?>
  <div class="sc" style="animation-delay:<?=($i*.06)?>s">
    <div class="sc-glow" style="background:<?=$c?>"></div>
    <div class="sc-h">
      <div class="sc-ico" style="background:<?=$bg?>"><svg viewBox="0 0 24 24" fill="none" stroke="<?=$c?>" stroke-width="1.8" stroke-linecap="round"><?=$p?></svg></div>
      <span class="sc-tag" style="background:<?=$bg?>;color:<?=$c?>"><?=$tag?></span>
    </div>
    <div class="sc-num" style="color:<?=$c?>"><?=$n?></div>
    <div class="sc-lbl"><?=$l?></div>
  </div>
  <?php endforeach;?>
</div>

<!-- ── PROVIDER TABLES ── -->
<div class="g2">
  <div class="col">
    <div class="panel">
      <div class="panel-h">
        <div class="panel-t"><span class="pt-dot"></span>Booking <em>Requests</em></div>
        <a href="provider/Booking_requests.php" class="sec-h-link">All<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></a>
      </div>
      <table class="t"><thead><tr><th>Client</th><th>Event</th><th>Date</th><th>City</th><th>Status</th></tr></thead><tbody>
      <?php if(empty($p_books)):?>
        <tr><td colspan="5"><div class="empty"><div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></div><div class="empty-txt">No requests yet</div></div></td></tr>
      <?php else:foreach($p_books as $bk):?>
        <tr><td class="fw"><?=htmlspecialchars($bk['uname'])?></td><td><?=$bk['category_name']?></td><td class="mt"><?=date('d M Y',strtotime($bk['event_date']))?></td><td class="mt"><?=$bk['location']?></td><td><?php $bs=['Approved'=>'b-ok','Pending'=>'b-wn','Cancelled'=>'b-er'];echo '<span class="bx '.($bs[$bk['booking_status']]??'b-in').'">'.$bk['booking_status'].'</span>';?></td></tr>
      <?php endforeach;endif;?>
      </tbody></table>
    </div>
    <!-- Feedback -->
    <div class="panel">
      <div class="panel-h"><div class="panel-t"><span class="pt-dot"></span>Client <em>Feedback</em></div></div>
      <?php if(empty($p_feed)):?>
        <div class="empty"><div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></div><div class="empty-txt">No feedback yet</div></div>
      <?php else:foreach($p_feed as $fb):?>
      <div class="fb">
        <div class="fb-top">
          <div class="fb-name"><?=htmlspecialchars($fb['full_name'])?></div>
          <div class="stars"><?php for($s=1;$s<=5;$s++):?><svg class="star <?=$s<=$fb['rating']?'on':'off'?>" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg><?php endfor;?></div>
        </div>
        <div class="fb-text"><?=htmlspecialchars($fb['comments'])?></div>
        <div class="fb-date"><?=date('d M Y',strtotime($fb['feedback_date']))?></div>
      </div>
      <?php endforeach;endif;?>
    </div>
  </div>
  <div class="col">
    <?php if($prov):?>
    <div class="panel">
      <div class="panel-h">
        <div class="panel-t"><span class="pt-dot"></span>My <em>Profile</em></div>
        <a href="provider/profile.php" class="sec-h-link">Edit<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></a>
      </div>
      <div class="prof">
        <div class="prof-top">
          <div class="prof-av"><?=$init?></div>
          <div>
            <div class="prof-name"><?=htmlspecialchars($user['full_name']??'')?></div>
            <div class="prof-type"><?=htmlspecialchars($prov['service_type']??'')?></div>
          </div>
        </div>
        <?php foreach([['Experience',($prov['experience']??0).' yrs'],['City',$user['city']??''],['Status',($prov['availability']??1)?'Available':'Unavailable']] as [$l,$v]):?>
        <div class="prof-row"><span class="l"><?=$l?></span><span class="v"><?=htmlspecialchars($v)?></span></div>
        <?php endforeach;?>
      </div>
    </div>
    <?php endif;?>
    <div class="panel">
      <div class="panel-h"><div class="panel-t"><span class="pt-dot"></span>Quick <em>Actions</em></div></div>
      <div class="ql">
        <?php foreach([
          ['provider/Booking_requests.php','<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>','Booking Requests','Review &amp; respond'],
          ['provider/payments.php','<rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/>','Payments','Track received amount'],
          ['provider/Manage_services.php','<circle cx="12" cy="12" r="3"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14M4.93 4.93a10 10 0 0 0 0 14.14"/>','My Services','Update offerings'],
          ['provider/availability.php','<rect x="3" y="4" width="18" height="18" rx="2"/>','Availability','Set schedule'],
          ['provider/profile.php','<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>','My Profile','Update details'],
        ] as [$href,$p,$t,$s]):?>
        <a href="<?=$href?>" class="ql-a">
          <div class="ql-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><?=$p?></svg></div>
          <div><div class="ql-t"><?=$t?></div><div class="ql-s"><?=$s?></div></div>
          <div class="ql-arr"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><polyline points="9 18 15 12 9 6"/></svg></div>
        </a>
        <?php endforeach;?>
      </div>
    </div>
  </div>
</div>
<?php endif;?>

  </div><!-- /body -->
</div><!-- /main -->
</div><!-- /shell -->

<script>
// Sidebar toggle
function openSb(){document.getElementById('sb').classList.add('open');document.getElementById('ov').classList.add('show');document.body.style.overflow='hidden'}
function closeSb(){document.getElementById('sb').classList.remove('open');document.getElementById('ov').classList.remove('show');document.body.style.overflow=''}
window.addEventListener('resize',()=>{if(window.innerWidth>900)closeSb()});

// Expandable action cards
function toggleCard(id){
  const el=document.getElementById(id);
  const wasOpen=el.classList.contains('open');
  document.querySelectorAll('.xcard').forEach(c=>c.classList.remove('open'));
  if(!wasOpen)el.classList.add('open');
}

// Stagger animations on scroll
const io=new IntersectionObserver(entries=>{
  entries.forEach(e=>{if(e.isIntersecting)e.target.style.animationPlayState='running'});
},{threshold:.08});
document.querySelectorAll('.xcard,.panel,.sc,.stat,.hero,.alert-bar').forEach(el=>{
  el.style.animationPlayState='paused';io.observe(el);
});

// Auto-open first expandable card
setTimeout(()=>{const f=document.querySelector('.xcard');if(f)f.classList.add('open')},600);
</script>

</body>
</html>

