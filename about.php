<?php
$page_title = "About Us";
$base = "";
require_once 'config/db.php';
require_once 'config/auth.php';
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>
<link href="assets/css/evento-global.css" rel="stylesheet">

<main>

<!-- PAGE HERO -->
<section class="ev-page-hero ev-grain" style="position:relative;">
  <div class="container" style="position:relative;z-index:2;">
    <div class="ev-breadcrumb ev-reveal mb-3">
      <a href="index.php">Home</a> <span>/</span> About
    </div>
    <h1 class="ev-page-hero-title ev-reveal ev-d1">
      About <em>Evento</em>
    </h1>
    <p class="ev-lead ev-reveal ev-d2">
      Gujarat's most trusted event planning platform — connecting planners with the finest service providers since day one.
    </p>
  </div>
</section>

<!-- WHO WE ARE -->
<section class="ev-section ev-section-cream">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <div style="position:relative;border-radius:4px;overflow:hidden;box-shadow:0 24px 60px rgba(45,27,105,.18);" class="ev-reveal">
          <img src="assets/img/gallery/about1.png" alt="About Evento" style="width:100%;display:block;filter:saturate(.85);">
          <div style="position:absolute;bottom:28px;left:28px;background:var(--ev-navy);border-left:3px solid var(--ev-gold);padding:22px 28px;border-radius:4px;">
            <span style="font-family:var(--ff-display);font-size:2.6rem;color:var(--ev-gold);display:block;line-height:1;">500+</span>
            <span style="font-family:var(--ff-body);font-size:12px;color:rgba(255,255,255,.5);margin-top:4px;display:block;">Events Successfully Managed</span>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <span class="ev-section-label ev-reveal">Who We Are</span>
        <h2 class="ev-title ev-reveal ev-d1">Gujarat's <em>Premier</em> Event Management Platform.</h2>
        <p class="ev-body-font ev-reveal ev-d2" style="font-size:15.5px;font-weight:300;color:#555;line-height:1.9;margin-bottom:20px;">
          Evento was built with one simple mission — make event planning effortless. We connect event planners across Gujarat with verified caterers, decorators, photographers, venue managers and more.
        </p>
        <p class="ev-body-font ev-reveal ev-d3" style="font-size:15.5px;font-weight:300;color:#555;line-height:1.9;margin-bottom:36px;">
          Whether it's an intimate wedding or a large corporate conference, Evento brings all the tools you need — provider search, real-time budget tracking, and seamless booking — under one elegant platform.
        </p>
        <a href="register.php" class="ev-btn ev-btn-gold ev-reveal ev-d4"><span>Get Started Free →</span></a>
      </div>
    </div>
  </div>
</section>

<!-- STATS -->
<section class="ev-section" style="background:var(--grad-dark);padding:80px 0;">
  <div class="container">
    <div class="row g-4 text-center">
      <?php $stats=[['500+','Events Managed'],['200+','Service Providers'],['7','Cities Covered'],['100%','Verified Providers']];
      foreach($stats as $i=>[$num,$lbl]): ?>
      <div class="col-6 col-md-3">
        <div class="ev-reveal ev-d<?=$i+1?>">
          <span style="font-family:var(--ff-display);font-size:3.5rem;font-weight:300;color:var(--ev-gold);display:block;line-height:1;"><?=$num?></span>
          <span style="font-family:var(--ff-body);font-size:12px;font-weight:500;letter-spacing:.12em;text-transform:uppercase;color:rgba(255,255,255,.4);margin-top:8px;display:block;"><?=$lbl?></span>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- WHAT WE OFFER -->
<section class="ev-section ev-section-white">
  <div class="container">
    <div class="text-center mb-5">
      <span class="ev-section-label ev-reveal" style="justify-content:center;">What We Offer</span>
      <h2 class="ev-title ev-reveal ev-d1">Everything You Need for <em>One Perfect Event</em></h2>
    </div>
    <div class="row g-4">
      <?php $features=[
        ['🍽️','Catering Services','Multi-cuisine menus, live counters, veg & non-veg options — customized for your guest count.'],
        ['🎊','Decoration','Theme-based decor, floral arrangements, stage & mandap setup, lighting & draping.'],
        ['📷','Photography','Professional photography, videography & reels, drone coverage, same-day highlights.'],
        ['🏛️','Venue Booking','Banquet halls, open grounds, rooftops — verified venues across all 7 cities.'],
        ['🎵','Music & DJ','Live bands, DJ setups, sound systems — entertainment for every vibe.'],
        ['💄','Makeup Artist','Bridal & party makeup, hairstyling — professional artists at your doorstep.'],
      ];
      foreach($features as $i=>[$icon,$title,$desc]): ?>
      <div class="col-lg-4 col-md-6">
        <div class="ev-card ev-reveal ev-d<?=($i%3)+1?>">
          <span style="font-size:2.2rem;display:block;margin-bottom:16px;"><?=$icon?></span>
          <h4 style="font-family:var(--ff-body);font-size:15px;font-weight:700;color:var(--ev-ink);margin-bottom:10px;"><?=$title?></h4>
          <p style="font-family:var(--ff-body);font-size:13.5px;font-weight:300;color:var(--ev-muted);line-height:1.75;margin:0;"><?=$desc?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CITIES -->
<section class="ev-section" style="background:var(--grad-city);">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-5">
        <span class="ev-section-label light ev-reveal">Where We Operate</span>
        <h2 class="ev-title light ev-reveal ev-d1">Cities We Serve Across <em>Gujarat.</em></h2>
        <p class="ev-reveal ev-d2" style="font-family:var(--ff-body);font-size:15px;font-weight:300;color:rgba(255,255,255,.4);line-height:1.8;margin-bottom:32px;">
          Evento is live in 7 major cities with verified service providers ready to make your event unforgettable.
        </p>
        <a href="register.php" class="ev-btn ev-btn-gold ev-reveal ev-d3"><span>Find Providers Near You</span></a>
      </div>
      <div class="col-lg-7">
        <div class="row g-2 ev-reveal ev-d2">
          <?php foreach(['Ahmedabad','Surat','Vadodara','Rajkot','Gandhinagar','Anand'] as $city): ?>
          <div class="col-6 col-md-4">
            <div style="padding:24px 28px;border:1px solid rgba(106,13,173,.25);display:flex;align-items:center;gap:14px;border-radius:4px;transition:all .25s;" onmouseover="this.style.background='rgba(106,13,173,.15)';this.style.borderColor='rgba(106,13,173,.5)'" onmouseout="this.style.background='transparent';this.style.borderColor='rgba(106,13,173,.25)'">
              <div style="width:7px;height:7px;border-radius:50%;background:var(--ev-gold);flex-shrink:0;box-shadow:0 0 10px rgba(232,168,56,.6);"></div>
              <span style="font-family:var(--ff-display);font-size:1.3rem;font-weight:300;color:rgba(255,255,255,.8);"><?=htmlspecialchars($city)?></span>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- CTA -->
<section class="ev-section" style="background:var(--grad-hero);text-align:center;position:relative;overflow:hidden;">
  <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);font-family:var(--ff-display);font-size:clamp(8rem,18vw,16rem);font-weight:300;color:rgba(255,255,255,.025);white-space:nowrap;pointer-events:none;letter-spacing:.1em;">EVENTO</div>
  <div class="container" style="position:relative;z-index:2;">
    <div class="ev-eyebrow ev-reveal" style="justify-content:center;">Join Us Today</div>
    <h2 class="ev-hero-title ev-reveal ev-d1" style="font-size:clamp(2.4rem,5vw,4rem)!important;">Ready to Plan Your<br><em>Perfect Event?</em></h2>
    <p class="ev-reveal ev-d2" style="font-family:var(--ff-body);font-size:16px;color:rgba(255,255,255,.4);max-width:440px;margin:0 auto 48px;line-height:1.75;">Join thousands of event planners across Gujarat who trust Evento.</p>
    <div style="display:flex;gap:16px;justify-content:center;flex-wrap:wrap;" class="ev-reveal ev-d3">
      <a href="register.php" class="ev-btn ev-btn-gold"><span>Create Free Account</span></a>
      <a href="contact.php" class="ev-btn ev-btn-outline">Talk to Us</a>
    </div>
  </div>
</section>

</main>

<button class="ev-scroll-top" id="evScrollTop" onclick="window.scrollTo({top:0,behavior:'smooth'})">
  <svg viewBox="0 0 24 24"><polyline points="18,15 12,9 6,15"/></svg>
</button>

<script>
const obs=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add('ev-visible');obs.unobserve(e.target);}}),{threshold:.1});
document.querySelectorAll('.ev-reveal').forEach(el=>obs.observe(el));
const st=document.getElementById('evScrollTop');
if(st) window.addEventListener('scroll',()=>st.classList.toggle('visible',scrollY>400));
</script>

<?php require_once 'includes/footer.php'; ?>