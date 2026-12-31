<?php
// includes/footer.php
// Har page ke end mein include karo
?>
    <footer>
        <div class="footer-area footer-padding">
            <div class="container">
                <div class="row d-flex justify-content-between">

                    <!-- About -->
                    <div class="col-xl-3 col-lg-3 col-md-4 col-sm-6">
                        <div class="single-footer-caption mb-50">
                            <div class="footer-tittle">
                                <h4>About Evento</h4>
                                <div class="footer-pera">
                                    <p>Evento is a smart freelance event organizer and budget management platform serving Gujarat's event planning community.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Links -->
                    <div class="col-xl-3 col-lg-3 col-md-4 col-sm-5">
                        <div class="single-footer-caption mb-50">
                            <div class="footer-tittle">
                                <h4>Quick Links</h4>
                                <ul>
                                    <li><a href="<?= $base ?>index.php">Home</a></li>
                                    <li><a href="<?= $base ?>about.php">About Us</a></li>
                                    <li><a href="<?= $base ?>register.php">Register</a></li>
                                    <li><a href="<?= $base ?>login.php">Login</a></li>
                                    <li><a href="<?= $base ?>contact.php">Contact Us</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Contact Info -->
                    <div class="col-xl-3 col-lg-3 col-md-4 col-sm-5">
                        <div class="single-footer-caption mb-50">
                            <div class="footer-tittle">
                                <h4>Contact Info</h4>
                                <ul>
                                    <li><p>📍 Bardoli,Surat, Gujarat, India</p></li>
                                    <li><a href="#">📞 +91 98765 43210</a></li>
                                    <li><a href="#">✉️ tiya@evento.com</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Services -->
                    <div class="col-xl-3 col-lg-3 col-md-4 col-sm-5">
                        <div class="single-footer-caption mb-50">
                            <div class="footer-tittle">
                                <h4>Our Services</h4>
                                <ul>
                                    <li><a href="#">Wedding Events</a></li>
                                    <li><a href="#">Corporate Events</a></li>
                                    <li><a href="#">Birthday Parties</a></li>
                                    <li><a href="#">Budget Management</a></li>
                                    <li><a href="#">Venue Booking</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Footer Stats -->
                <div class="row footer-wejed justify-content-between">
                    <div class="col-xl-3 col-lg-3 col-md-4 col-sm-6">
                        <div class="footer-logo mb-20">
                            <span style="font-size:22px; font-weight:800; color:#e94560;">EVENTO</span>
                        </div>
                    </div>
                    <div class="col-xl-3 col-lg-3 col-md-4 col-sm-5">
                        <div class="footer-tittle-bottom">
                            <span>500+</span>
                            <p>Events Managed</p>
                        </div>
                    </div>
                    <div class="col-xl-3 col-lg-3 col-md-4 col-sm-5">
                        <div class="footer-tittle-bottom">
                            <span>200+</span>
                            <p>Service Providers</p>
                        </div>
                    </div>
                    <div class="col-xl-3 col-lg-3 col-md-4 col-sm-5">
                        <div class="footer-tittle-bottom">
                            <span>7</span>
                            <p>Cities in Gujarat</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer Bottom -->
        <div class="footer-bottom-area footer-bg">
            <div class="container">
                <div class="footer-border">
                    <div class="row d-flex justify-content-between align-items-center">
                        <div class="col-xl-10 col-lg-8">
                            <div class="footer-copy-right">
                                <p>Copyright &copy; <?= date('Y') ?> <strong>Evento</strong> - Smart Freelance Event Organizer & Budget Management Platform. All rights reserved.</p>
                            </div>
                        </div>
                        <div class="col-xl-2 col-lg-4">
                            <div class="footer-social f-right">
                                <a href="#"><i class="fab fa-twitter"></i></a>
                                <a href="#"><i class="fab fa-facebook-f"></i></a>
                                <a href="#"><i class="fab fa-instagram"></i></a>
                                <a href="#"><i class="fab fa-linkedin"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </footer>


    <!-- JS Files -->
    <script src="<?= $base ?>assets/js/vendor/modernizr-3.5.0.min.js"></script>
    <script src="<?= $base ?>assets/js/vendor/jquery-1.12.4.min.js"></script>
    <script src="<?= $base ?>assets/js/popper.min.js"></script>
    <script src="<?= $base ?>assets/js/bootstrap.min.js"></script>
    <script src="<?= $base ?>assets/js/jquery.slicknav.min.js"></script>
    <script src="<?= $base ?>assets/js/owl.carousel.min.js"></script>
    <script src="<?= $base ?>assets/js/slick.min.js"></script>
    <script src="<?= $base ?>assets/js/wow.min.js"></script>
    <script src="<?= $base ?>assets/js/animated.headline.js"></script>
    <script src="<?= $base ?>assets/js/jquery.magnific-popup.js"></script>
    <script src="<?= $base ?>assets/js/gijgo.min.js"></script>
    <script src="<?= $base ?>assets/js/jquery.nice-select.min.js"></script>
    <script src="<?= $base ?>assets/js/jquery.sticky.js"></script>
    <script src="<?= $base ?>assets/js/jquery.counterup.min.js"></script>
    <script src="<?= $base ?>assets/js/waypoints.min.js"></script>
    <script src="<?= $base ?>assets/js/jquery.countdown.min.js"></script>
    <script src="<?= $base ?>assets/js/contact.js"></script>
    <script src="<?= $base ?>assets/js/jquery.form.js"></script>
    <script src="<?= $base ?>assets/js/jquery.validate.min.js"></script>
    <script src="<?= $base ?>assets/js/main.js"></script>
    <div id="ev-page-overlay"></div>
<script>
// ── EVENTO Global JS ──────────────────────────────────
// Scroll reveal animation
const revealEls = document.querySelectorAll('.ev-reveal');
if (revealEls.length) {
  const io = new IntersectionObserver((entries) => {
    entries.forEach((e, i) => {
      if (e.isIntersecting) {
        e.target.style.transitionDelay = (i * 0.07) + 's';
        e.target.classList.add('ev-visible');
        io.unobserve(e.target);
      }
    });
  }, { threshold: 0.1 });
  revealEls.forEach(el => io.observe(el));
}

// Auto-add hover-lift to all cards
document.querySelectorAll('.ev-card, [class*="card-wrap"]').forEach(el => {
  el.classList.add('hover-lift');
});

// Auto-add scroll reveal to section rows
document.querySelectorAll('.section-padding2 .row > div').forEach((el, i) => {
  el.classList.add('ev-reveal');
});
</script>
</body>
</html>