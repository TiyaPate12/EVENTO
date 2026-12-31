<?php
$page_title = "Find Services";
$base = "../";
require_once '../config/db.php';
require_once '../config/auth.php';
requireLogin();

$user_id  = (int)($_SESSION['user_id'] ?? 0);
$event_id = (int)($_GET['event_id'] ?? 0);

function dbAll(PDO $pdo, string $sql, array $p = []): array { $s=$pdo->prepare($sql);$s->execute($p);return $s->fetchAll(); }
function dbOne(PDO $pdo, string $sql, array $p = []): array { $s=$pdo->prepare($sql);$s->execute($p);return $s->fetch()?:[]; }
function dbVal(PDO $pdo, string $sql, array $p = [], $d = 0) { $s=$pdo->prepare($sql);$s->execute($p);$v=$s->fetchColumn();return $v!==false?$v:$d; }

$current_user = dbOne($pdo, "SELECT full_name, city FROM users WHERE user_id = ?", [$user_id]);
$user_city = trim((string)($current_user['city'] ?? ''));

$search      = trim($_GET['search']      ?? '');
$filter_type = $_GET['service_type']     ?? '';
$filter_city = $user_city;
$filter_price= $_GET['max_price']        ?? '';
$sort_by     = $_GET['sort']             ?? 'rating';

$where  = ["1=1"]; $params = [];
if ($search)       { $where[]="(sp.service_type LIKE ? OR u.full_name LIKE ? OR u.city LIKE ?)";$params[]="%$search%";$params[]="%$search%";$params[]="%$search%"; }
if ($filter_type)  { $where[]="sp.service_type = ?";  $params[]=$filter_type; }
if ($user_city !== '') { $where[]="u.city = ?"; $params[]=$user_city; }

$order = match($sort_by) {
    'price_asc'=>'sp.price ASC','price_desc'=>'sp.price DESC','exp'=>'sp.experience DESC',
    default=>'avg_rating DESC, sp.experience DESC',
};
$where_sql = implode(' AND ',$where);

$providers = [];
if ($user_city !== '') {
    $providers = dbAll($pdo,"
        SELECT sp.provider_id, sp.service_type, sp.experience, sp.availability,
               u.full_name, u.city, u.mobile,
               ROUND(AVG(f.rating),1) AS avg_rating,
               COUNT(DISTINCT f.feedback_id) AS review_count,
               COUNT(DISTINCT b.booking_id) AS total_bookings
        FROM service_providers sp
        JOIN users u ON sp.user_id = u.user_id
        LEFT JOIN feedback f ON f.provider_id = sp.provider_id
        LEFT JOIN bookings b ON b.provider_id = sp.provider_id AND b.booking_status='Approved'
        WHERE $where_sql
        GROUP BY sp.provider_id, sp.service_type, sp.experience, sp.availability, u.full_name, u.city, u.mobile
        ORDER BY $order
    ",$params);
}

$service_types = dbAll($pdo,"SELECT DISTINCT service_type FROM service_providers ORDER BY service_type");

$event = [];
if ($event_id) {
    try { $event = dbOne($pdo,"SELECT ev.event_id,ev.event_date,ev.location,ec.category_name FROM events ev LEFT JOIN event_categories ec ON ev.category_id=ec.category_id WHERE ev.event_id=? AND ev.user_id=?",[$event_id,$user_id]); }
    catch(Exception $e) { $event=[]; }
}

$booked_ids = [];
if ($event_id) {
    $booked     = dbAll($pdo,"SELECT provider_id FROM bookings WHERE event_id=? AND booking_status!='Cancelled'",[$event_id]);
    $booked_ids = array_column($booked,'provider_id');
}

$total_providers     = dbVal($pdo,"SELECT COUNT(*) FROM service_providers");
$avg_platform_rating = dbVal($pdo,"SELECT ROUND(AVG(rating),1) FROM feedback",[],0);
$total_service_types = dbVal($pdo,"SELECT COUNT(DISTINCT service_type) FROM service_providers");

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:wght@300;400;500;700&display=swap" rel="stylesheet">
<style>
:root{--ink:#0D0B1A;--cream:#F4F2FF;--gold:#E8A838;--gold2:#F5C76A;--navy:#1a1a6e;--violet:#6a0dad;--pl:#3b0f8c;--muted:#8A8799;--border:rgba(106,13,173,.11);--ok:#059669;--ok-bg:#d1fae5;--ff-d:'Cormorant Garamond',Georgia,serif;--ff-b:'DM Sans',sans-serif;--r:10px;--sh:0 2px 16px rgba(13,11,26,.06);--sh-lg:0 12px 40px rgba(106,13,173,.13);}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}body{background:var(--cream);font-family:var(--ff-b)}
.ss-hero{background:linear-gradient(110deg,var(--navy) 0%,#2D0E7A 55%,var(--pl) 100%);padding:44px 0 0;position:relative;overflow:hidden}
.ss-hero::before{content:'';position:absolute;inset:0;background-image:radial-gradient(circle,rgba(255,255,255,.035) 1px,transparent 1px);background-size:24px 24px;pointer-events:none}
.ss-inner{max-width:1280px;margin:0 auto;padding:0 32px;position:relative;z-index:2}
.ss-bc{display:flex;align-items:center;gap:8px;font-size:12px;color:rgba(255,255,255,.35);margin-bottom:20px}
.ss-bc a{color:rgba(255,255,255,.35)!important;text-decoration:none!important}.ss-bc a:hover{color:var(--gold)!important}.ss-bc .cur{color:var(--gold)}
.ss-hero-main{display:flex;align-items:flex-end;justify-content:space-between;gap:24px;flex-wrap:wrap;padding-bottom:28px}
.ss-hero-title{font-family:var(--ff-d);font-size:clamp(2rem,4vw,3rem);font-weight:300;color:#fff;line-height:1.1;margin-bottom:8px}
.ss-hero-title em{font-style:italic;color:var(--gold2)}
.ss-hero-sub{font-size:13px;font-weight:300;color:rgba(255,255,255,.4)}
.ss-event-ctx{display:inline-flex;align-items:center;gap:10px;padding:8px 16px;border-radius:8px;background:rgba(232,168,56,.1);border:1px solid rgba(232,168,56,.2);font-size:12.5px;font-weight:500;color:rgba(255,255,255,.7);margin-top:12px}
.ss-event-ctx strong{color:var(--gold2)}
.ss-stats{display:grid;grid-template-columns:repeat(3,1fr);background:rgba(255,255,255,.06);border-top:1px solid rgba(255,255,255,.08)}
.ss-hstat{padding:16px 22px;border-right:1px solid rgba(255,255,255,.07);display:flex;align-items:center;gap:14px}.ss-hstat:last-child{border-right:none}
.ss-hstat-ico{width:38px;height:38px;border-radius:9px;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:17px;background:rgba(255,255,255,.08)}
.ss-hstat-num{font-family:var(--ff-d);font-size:1.8rem;font-weight:300;color:#fff;line-height:1}.ss-hstat-lbl{font-size:10px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:rgba(255,255,255,.3);margin-top:2px}
.ss-searchbar-wrap{max-width:1280px;margin:-28px auto 0;padding:0 32px;position:relative;z-index:10}
.ss-searchbar{background:#fff;border-radius:var(--r);box-shadow:0 8px 40px rgba(13,11,26,.14);padding:18px 22px;display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.ss-sb-field{flex:1;min-width:180px;position:relative}.ss-sb-field .ico{position:absolute;left:12px;top:50%;transform:translateY(-50%);font-size:15px;pointer-events:none;opacity:.35}
.ss-sb-input{width:100%;padding:11px 12px 11px 38px;font-family:var(--ff-b);font-size:13.5px;font-weight:300;background:var(--cream);border:1px solid var(--border);border-radius:8px;color:var(--ink);outline:none;transition:border-color .2s}
.ss-sb-input:focus{border-color:var(--violet);box-shadow:0 0 0 3px rgba(106,13,173,.08)}
.ss-sb-select{flex:1;min-width:140px;font-family:var(--ff-b);font-size:13px;padding:11px 32px 11px 12px;background:var(--cream) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%238A8799' stroke-width='2'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E") no-repeat right 10px center;border:1px solid var(--border);border-radius:8px;color:var(--ink);outline:none;cursor:pointer;-webkit-appearance:none}
.ss-sb-search{font-family:var(--ff-b);font-size:12px;font-weight:700;letter-spacing:.09em;text-transform:uppercase;padding:12px 22px;border-radius:8px;border:none;cursor:pointer;background:linear-gradient(135deg,var(--navy),var(--violet));color:#fff;display:flex;align-items:center;gap:7px;box-shadow:0 4px 14px rgba(106,13,173,.25);transition:all .2s;white-space:nowrap}
.ss-sb-search:hover{transform:translateY(-1px)}
.ss-sb-reset{font-family:var(--ff-b);font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;padding:11px 16px;border-radius:8px;background:transparent;border:1px solid var(--border);color:var(--muted);cursor:pointer;transition:all .2s;white-space:nowrap;text-decoration:none!important;display:inline-flex;align-items:center}
.ss-sb-reset:hover{border-color:var(--violet);color:var(--violet)}
.ss-body{max-width:1280px;margin:0 auto;padding:32px 32px 60px}
.ss-toolbar{display:flex;align-items:center;justify-content:space-between;margin-bottom:22px;flex-wrap:wrap;gap:12px}
.ss-count{font-size:13.5px;color:var(--muted)}.ss-count strong{color:var(--ink);font-weight:700}
.ss-sort-select{font-family:var(--ff-b);font-size:12.5px;padding:8px 30px 8px 12px;background:#fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='11' height='11' viewBox='0 0 24 24' fill='none' stroke='%238A8799' stroke-width='2'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E") no-repeat right 9px center;border:1px solid var(--border);border-radius:7px;color:var(--ink);outline:none;cursor:pointer;-webkit-appearance:none}
.ss-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}
.ss-card{background:#fff;border-radius:var(--r);border:1px solid var(--border);box-shadow:var(--sh);overflow:hidden;transition:transform .25s,box-shadow .25s;display:flex;flex-direction:column;animation:pIn .4s ease both}
@keyframes pIn{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:none}}
.ss-card:hover{transform:translateY(-5px);box-shadow:var(--sh-lg)}
.ss-card-top{height:5px;background:linear-gradient(90deg,var(--navy),var(--violet))}
.ss-card-head{padding:22px 20px 16px;display:flex;align-items:flex-start;gap:14px;border-bottom:1px solid var(--border)}
.ss-avatar{width:52px;height:52px;border-radius:12px;flex-shrink:0;background:linear-gradient(135deg,var(--navy),var(--violet));display:flex;align-items:center;justify-content:center;font-family:var(--ff-d);font-size:1.4rem;font-weight:400;color:#fff;position:relative}
.ss-avail-dot{position:absolute;bottom:2px;right:2px;width:10px;height:10px;border-radius:50%;background:#10b981;border:2px solid #fff}
.ss-card-name{font-size:15px;font-weight:700;color:var(--ink);margin-bottom:3px}.ss-card-type{font-size:10.5px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--violet);margin-bottom:7px}.ss-card-city{font-size:12.5px;color:var(--muted)}
.ss-stars-row{display:flex;align-items:center;gap:6px;padding:12px 20px;border-bottom:1px solid var(--border)}
.ss-stars{color:var(--gold);font-size:14px;letter-spacing:1px}.ss-stars-num{font-family:var(--ff-d);font-size:1.1rem;font-weight:400;color:var(--ink)}.ss-review-count{font-size:11px;color:var(--muted)}
.ss-card-body{padding:14px 20px;flex:1}.ss-detail-row{display:flex;align-items:center;justify-content:space-between;padding:8px 0;border-bottom:1px solid rgba(106,13,173,.06);font-size:13px}.ss-detail-row:last-child{border-bottom:none}.ss-detail-lbl{color:var(--muted)}.ss-detail-val{font-weight:600;color:var(--ink)}
.ss-card-foot{padding:14px 20px;border-top:1px solid var(--border);background:rgba(247,245,255,.5);display:flex;gap:8px}
.ss-book-btn{flex:1;font-family:var(--ff-b);font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;padding:11px 14px;border-radius:8px;border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:7px;text-decoration:none!important;transition:all .2s}
.ss-book-btn.primary{background:linear-gradient(135deg,var(--navy),var(--violet));color:#fff!important;box-shadow:0 4px 14px rgba(106,13,173,.22)}.ss-book-btn.primary:hover{transform:translateY(-1px)}
.ss-book-btn.booked{background:var(--ok-bg);color:var(--ok)!important;pointer-events:none}
.ss-book-btn.secondary{flex:0;padding:11px 13px;background:transparent;border:1px solid var(--border);color:var(--muted)!important}.ss-book-btn.secondary:hover{border-color:var(--violet);color:var(--violet)!important}
.ss-empty{grid-column:1/-1;text-align:center;padding:80px 24px;background:#fff;border-radius:var(--r);border:1px dashed rgba(106,13,173,.2)}
.ss-empty-ico{font-size:54px;margin-bottom:16px;opacity:.35}.ss-empty-title{font-family:var(--ff-d);font-size:1.6rem;font-weight:300;color:var(--ink);margin-bottom:8px}.ss-empty-sub{font-size:13.5px;color:var(--muted);line-height:1.7;margin-bottom:20px}
.ss-empty-btn{display:inline-flex;align-items:center;gap:8px;font-family:var(--ff-b);font-size:12px;font-weight:700;letter-spacing:.09em;text-transform:uppercase;padding:12px 26px;border-radius:8px;background:linear-gradient(135deg,var(--navy),var(--violet));color:#fff!important;text-decoration:none!important}
@media(max-width:1100px){.ss-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:700px){.ss-grid{grid-template-columns:1fr}.ss-stats{grid-template-columns:1fr}.ss-inner,.ss-searchbar-wrap,.ss-body{padding-left:16px;padding-right:16px}.ss-searchbar{flex-direction:column}.ss-sb-field,.ss-sb-select{min-width:100%;width:100%}}
</style>

<div class="ss-hero">
  <div class="ss-inner">
    <div class="ss-bc">
      <a href="../dashboard.php">Dashboard</a><span style="opacity:.3">›</span>
      <?php if($event): ?><a href="event_details.php?id=<?=$event_id?>"><?=htmlspecialchars($event['category_name']??'Event')?></a><span style="opacity:.3">›</span><?php endif; ?>
      <span class="cur">Find Services</span>
    </div>
    <div class="ss-hero-main">
      <div>
        <h1 class="ss-hero-title">Find <em>Service Providers</em></h1>
        <p class="ss-hero-sub">Top-rated photographers, caterers, decorators & more across Gujarat.</p>
        <?php if($event): ?>
        <div class="ss-event-ctx">📅 &nbsp;Booking for: <strong><?=htmlspecialchars($event['category_name']??'')?></strong> &nbsp;·&nbsp; <?=date('d M Y',strtotime($event['event_date']))?> &nbsp;·&nbsp; 📍 <?=htmlspecialchars($event['location']??'')?></div>
        <?php endif; ?>
      </div>
    </div>
    <!-- Stats strip removed -->
  </div>
</div>

<div class="ss-searchbar-wrap">
  <form method="GET" action="">
    <?php if($event_id): ?><input type="hidden" name="event_id" value="<?=$event_id?>"><?php endif; ?>
    <div class="ss-searchbar">
      <div class="ss-sb-field" style="flex:2"><span class="ico">🔍</span>
        <input type="text" name="search" class="ss-sb-input" placeholder="Search by name or service..." value="<?=htmlspecialchars($search)?>">
      </div>
      <select name="service_type" class="ss-sb-select">
        <option value="">All Services</option>
        <?php foreach($service_types as $st): ?>
        <option value="<?=htmlspecialchars($st['service_type'])?>" <?=$filter_type===$st['service_type']?'selected':''?>><?=htmlspecialchars($st['service_type'])?></option>
        <?php endforeach; ?>
      </select>
      <input type="text" class="ss-sb-select" value="<?=htmlspecialchars($user_city ?: 'City not set')?>" readonly>
      <button type="submit" class="ss-sb-search">🔍 Search</button>
      <a href="search_services.php<?=$event_id?"?event_id=$event_id":''?>" class="ss-sb-reset">✕ Reset</a>
    </div>
  </form>
</div>

<div class="ss-body">
  <div class="ss-toolbar">
    <div class="ss-count">Showing <strong><?=count($providers)?></strong> provider<?=count($providers)!=1?'s':''?>
      <?php if($search||$filter_type||$filter_city||$filter_price): ?><span style="color:var(--violet);font-size:11px;font-weight:700;margin-left:4px">(filtered)</span><?php endif; ?>
    </div>
    <form method="GET" style="display:flex;align-items:center;gap:8px">
      <?php if($event_id):   ?><input type="hidden" name="event_id"     value="<?=$event_id?>"><?php endif; ?>
      <?php if($search):     ?><input type="hidden" name="search"        value="<?=htmlspecialchars($search)?>"><?php endif; ?>
      <?php if($filter_type):?><input type="hidden" name="service_type" value="<?=htmlspecialchars($filter_type)?>"><?php endif; ?>
      <?php if($filter_city):?><input type="hidden" name="city"         value="<?=htmlspecialchars($filter_city)?>"><?php endif; ?>
      <span style="font-size:12px;color:var(--muted);font-weight:600">Sort:</span>
      <select name="sort" class="ss-sort-select" onchange="this.form.submit()">
        <option value="rating"     <?=$sort_by==='rating'    ?'selected':''?>>Top Rated</option>
        <option value="price_asc"  <?=$sort_by==='price_asc' ?'selected':''?>>Experience: Low → High</option>
        <option value="exp"        <?=$sort_by==='exp'       ?'selected':''?>>Most Experienced</option>
      </select>
    </form>
  </div>

  <div class="ss-grid">
    <?php if(empty($providers)): ?>
    <div class="ss-empty">
      <div class="ss-empty-ico">🔍</div>
      <div class="ss-empty-title">No Providers Found</div>
      <div class="ss-empty-sub">
        <?php if($user_city === ''): ?>
          Please update your profile city first.<br>Providers are shown only from your city.
        <?php else: ?>
          No providers are available in <?=htmlspecialchars($user_city)?> right now.<br>Try a different service type or search term.
        <?php endif; ?>
      </div>
      <a href="search_services.php<?=$event_id?"?event_id=$event_id":''?>" class="ss-empty-btn">✕ Clear Filters</a>
    </div>
    <?php else: foreach($providers as $prov):
      $is_booked  = in_array($prov['provider_id'], $booked_ids);
      $rating     = (float)($prov['avg_rating'] ?? 0);
      $full_stars  = floor($rating);
      $initials   = strtoupper(substr($prov['full_name'], 0, 1));
      $svc_icons  = ['Catering Services'=>'🍽️','Decoration'=>'🎊','Photography'=>'📷','Venue Booking'=>'🏛️','Music & DJ'=>'🎵','Makeup Artist'=>'💄','Videography'=>'🎬','Transport'=>'🚗'];
      $svc_icon   = $svc_icons[$prov['service_type']] ?? '🎯';
    ?>
    <div class="ss-card">
      <div class="ss-card-top"></div>
      <div class="ss-card-head">
        <div class="ss-avatar"><?=$initials?><?php if($prov['availability']): ?><span class="ss-avail-dot"></span><?php endif; ?></div>
        <div style="flex:1;min-width:0">
          <div class="ss-card-name"><?=htmlspecialchars($prov['full_name'])?></div>
          <div class="ss-card-type"><?=$svc_icon?> &nbsp;<?=htmlspecialchars($prov['service_type'])?></div>
          <div class="ss-card-city">📍 <?=htmlspecialchars($prov['city']??'N/A')?></div>
        </div>
      </div>
      <div class="ss-stars-row">
        <div class="ss-stars"><?php for($i=1;$i<=5;$i++) echo $i<=$full_stars?'★':'☆'; ?></div>
        <span class="ss-stars-num"><?=$rating>0?$rating:'—'?></span>
        <span class="ss-review-count">(<?=$prov['review_count']?> reviews)</span>
        <?php if($prov['total_bookings']>0): ?><span style="margin-left:auto;font-size:11px;color:var(--muted)"><?=$prov['total_bookings']?> booked</span><?php endif; ?>
      </div>
      <div class="ss-card-body">
        <div class="ss-detail-row"><span class="ss-detail-lbl">💼 Experience</span><span class="ss-detail-val"><?=$prov['experience']??0?> yrs</span></div>
        <div class="ss-detail-row"><span class="ss-detail-lbl">📞 Contact</span><span class="ss-detail-val" style="font-size:12px"><?=htmlspecialchars($prov['mobile']??'N/A')?></span></div>
        <div class="ss-detail-row"><span class="ss-detail-lbl">🛒 Pricing</span><span class="ss-detail-val" style="color:var(--violet)">Select items to see price</span></div>
      </div>
      <div class="ss-card-foot">
        <?php if($is_booked): ?>
          <span class="ss-book-btn booked">✅ Already Booked</span>
        <?php elseif($event_id): ?>
          <a href="book_service.php?provider_id=<?=$prov['provider_id']?>&event_id=<?=$event_id?>" class="ss-book-btn primary">📋 Select Items & Book</a>
        <?php else: ?>
          <a href="book_service.php?provider_id=<?=$prov['provider_id']?>" class="ss-book-btn primary">📋 View & Book</a>
        <?php endif; ?>
        <a href="book_service.php?provider_id=<?=$prov['provider_id']?>&view=1" class="ss-book-btn secondary" title="View Profile">👁️</a>
      </div>
    </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>
