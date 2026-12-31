<?php
$page_title = "Contact Us";
$base = "";
require_once 'config/db.php';
require_once 'config/auth.php';

$errors = [];
$old = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'event_type' => '',
    'subject' => '',
    'message' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = [
        'name' => trim((string)($_POST['name'] ?? '')),
        'email' => strtolower(trim((string)($_POST['email'] ?? ''))),
        'phone' => trim((string)($_POST['phone'] ?? '')),
        'event_type' => trim((string)($_POST['event_type'] ?? '')),
        'subject' => trim((string)($_POST['subject'] ?? '')),
        'message' => trim((string)($_POST['message'] ?? '')),
    ];

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null, 'contact_form')) {
        $errors[] = 'Your session expired. Please try again.';
    }
    if ($old['name'] === '') {
        $errors[] = 'Your name is required.';
    }
    if ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }
    if ($old['message'] === '') {
        $errors[] = 'Please enter your message.';
    }

    if (empty($errors)) {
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

        $stmt = $pdo->prepare(
            "INSERT INTO inquiries (name, email, phone, event_type, subject, message)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $old['name'],
            $old['email'],
            $old['phone'] !== '' ? $old['phone'] : null,
            $old['event_type'] !== '' ? $old['event_type'] : null,
            $old['subject'] !== '' ? $old['subject'] : null,
            $old['message'],
        ]);

        header('Location: contact.php?sent=1');
        exit;
    }
}

require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>
<link href="assets/css/evento-global.css" rel="stylesheet">

<main>

<section class="ev-page-hero ev-grain" style="position:relative;">
  <div class="container" style="position:relative;z-index:2;">
    <div class="ev-breadcrumb ev-reveal mb-3">
      <a href="index.php">Home</a> <span>/</span> Contact
    </div>
    <h1 class="ev-page-hero-title ev-reveal ev-d1">Get In <em>Touch</em></h1>
    <p class="ev-lead ev-reveal ev-d2">Have a question or want to plan your next event? We'd love to hear from you.</p>
  </div>
</section>

<section class="ev-section ev-section-cream">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-7">
        <span class="ev-section-label ev-reveal">Send Us a Message</span>
        <h2 class="ev-title ev-reveal ev-d1">Let's Plan Something <em>Extraordinary.</em></h2>
        <p class="ev-body-font ev-reveal ev-d2" style="font-size:15px;font-weight:300;color:#777;line-height:1.8;margin-bottom:40px;">
          Fill in the form and our team will get back to you within 24 hours.
        </p>

        <?php if (isset($_GET['sent'])): ?>
        <div style="background:#e6f9f0;border:1px solid #0a7a45;border-radius:4px;padding:16px 20px;margin-bottom:28px;font-family:var(--ff-body);font-size:14px;color:#0a7a45;" class="ev-reveal">
          Your message has been sent. We'll get back to you soon.
        </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
        <div style="background:#fef2f2;border:1px solid #ef4444;border-radius:4px;padding:16px 20px;margin-bottom:28px;font-family:var(--ff-body);font-size:14px;color:#b91c1c;" class="ev-reveal">
          <?= htmlspecialchars($errors[0]) ?>
        </div>
        <?php endif; ?>

        <form action="contact.php" method="POST" class="ev-reveal ev-d3">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken('contact_form')) ?>">
          <div class="row g-4">
            <div class="col-md-6">
              <div class="ev-form-group">
                <label class="ev-label">Your Name</label>
                <input type="text" name="name" class="ev-input" placeholder="Raj Mehta" value="<?= htmlspecialchars($old['name']) ?>" required>
              </div>
            </div>
            <div class="col-md-6">
              <div class="ev-form-group">
                <label class="ev-label">Email Address</label>
                <input type="email" name="email" class="ev-input" placeholder="raj@example.com" value="<?= htmlspecialchars($old['email']) ?>" required>
              </div>
            </div>
            <div class="col-md-6">
              <div class="ev-form-group">
                <label class="ev-label">Phone Number</label>
                <input type="tel" name="phone" class="ev-input" placeholder="+91 98765 43210" value="<?= htmlspecialchars($old['phone']) ?>">
              </div>
            </div>
            <div class="col-md-6">
              <div class="ev-form-group">
                <label class="ev-label">Event Type</label>
                <select name="event_type" class="ev-input ev-select">
                  <option value="">Select Event Type</option>
                  <?php foreach (['Wedding', 'Birthday Party', 'Corporate Event', 'Anniversary', 'Other'] as $eventType): ?>
                  <option value="<?= htmlspecialchars($eventType) ?>" <?= $old['event_type'] === $eventType ? 'selected' : '' ?>><?= htmlspecialchars($eventType) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="col-12">
              <div class="ev-form-group">
                <label class="ev-label">Subject</label>
                <input type="text" name="subject" class="ev-input" placeholder="How can we help you?" value="<?= htmlspecialchars($old['subject']) ?>">
              </div>
            </div>
            <div class="col-12">
              <div class="ev-form-group">
                <label class="ev-label">Your Message</label>
                <textarea name="message" class="ev-input ev-textarea" placeholder="Tell us about your event, budget, and expectations..." required><?= htmlspecialchars($old['message']) ?></textarea>
              </div>
            </div>
            <div class="col-12">
              <button type="submit" class="ev-btn ev-btn-gold" style="width:100%;"><span>Send Message</span></button>
            </div>
          </div>
        </form>
      </div>

      <div class="col-lg-5">
        <div style="position:sticky;top:100px;">
          <span class="ev-section-label ev-reveal">Contact Info</span>
          <h3 class="ev-title ev-reveal ev-d1" style="font-size:clamp(1.6rem,3vw,2.4rem)!important;">We're Always <em>Here to Help.</em></h3>

          <?php $info = [
              ['Office', 'Mota Gaam, Bardoli, Surat, Gujarat - 394345'],
              ['Phone', '+(91) 98765-43210'],
              ['Email', 'tiyapatel@gmail.com'],
              ['Working Hours', 'Mon-Sat: 9:00 AM - 7:00 PM'],
          ];
          foreach ($info as $i => [$label, $val]): ?>
          <div class="ev-reveal ev-d<?= $i + 2 ?>" style="display:flex;gap:16px;padding:20px 0;border-bottom:1px solid var(--ev-border);">
            <div style="width:44px;height:44px;border-radius:4px;background:var(--ev-cream);border:1px solid var(--ev-border);display:flex;align-items:center;justify-content:center;font-size:12px;flex-shrink:0;font-weight:700;color:var(--ev-violet);"><?= strtoupper(substr($label, 0, 2)) ?></div>
            <div>
              <div style="font-family:var(--ff-body);font-size:11px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--ev-muted);margin-bottom:4px;"><?= htmlspecialchars($label) ?></div>
              <div style="font-family:var(--ff-body);font-size:14px;color:var(--ev-ink);font-weight:400;"><?= htmlspecialchars($val) ?></div>
            </div>
          </div>
          <?php endforeach; ?>

          <div class="ev-reveal ev-d5" style="margin-top:32px;">
            <div style="font-family:var(--ff-body);font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--ev-muted);margin-bottom:16px;">Follow Us</div>
            <div style="display:flex;gap:10px;">
              <?php $socials = [['FB', '#'], ['IN', '#'], ['YT', '#'], ['IG', '#']];
              foreach ($socials as [$label, $url]): ?>
              <a href="<?= $url ?>" style="width:38px;height:38px;border-radius:4px;background:var(--ev-cream);border:1px solid var(--ev-border);display:flex;align-items:center;justify-content:center;font-family:var(--ff-body);font-size:12px;font-weight:700;color:var(--ev-violet)!important;-webkit-text-fill-color:var(--ev-violet)!important;transition:all .2s;" onmouseover="this.style.background='var(--ev-violet)';this.style.color='#fff';this.style.webkitTextFillColor='#fff'" onmouseout="this.style.background='var(--ev-cream)';this.style.color='var(--ev-violet)';this.style.webkitTextFillColor='var(--ev-violet)'">
                <?= htmlspecialchars($label) ?>
              </a>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

</main>

<button class="ev-scroll-top" id="evScrollTop" onclick="window.scrollTo({top:0,behavior:'smooth'})">
  <svg viewBox="0 0 24 24"><polyline points="18,15 12,9 6,15"/></svg>
</button>

<script>
const obs = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('ev-visible'); obs.unobserve(e.target); } }), { threshold: .1 });
document.querySelectorAll('.ev-reveal').forEach(el => obs.observe(el));
const st = document.getElementById('evScrollTop');
if (st) window.addEventListener('scroll', () => st.classList.toggle('visible', scrollY > 400));
</script>

<?php require_once 'includes/footer.php'; ?>
