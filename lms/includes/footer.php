<?php /** Common footer — included at bottom of every public page */ ?>
</main>

<!-- ═══════════ FOOTER ═══════════ -->
<footer class="lms-footer mt-auto pt-5 pb-4">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2 mb-3" href="<?= BASE_URL ?>/index.php">
          <span class="brand-icon"><i class="bi bi-mortarboard-fill"></i></span>
          <span>Learn<span class="text-accent">Hub</span></span>
        </a>
        <p class="text-light small">A learning platform where students discover great courses and instructors share their expertise.</p>
        <div class="d-flex gap-3 mt-3">
          <a href="#" class="social-link"><i class="bi bi-facebook"></i></a>
          <a href="#" class="social-link"><i class="bi bi-twitter-x"></i></a>
          <a href="https://www.linkedin.com/in/trupti-ramanuj-03747a289?utm_source=share_via&utm_content=profile&utm_medium=member_android" class="social-link"><i class="bi bi-linkedin"></i></a>
          <a href="https://www.instagram.com/code.on89_?igsh=cDg4c3RibWZqMTJk" class="social-link"><i class="bi bi-instagram"></i></a>
        </div>
      </div>
      <div class="col-6 col-lg-2">
        <h6 class="fw-semibold mb-3">Explore</h6>
        <ul class="list-unstyled footer-links">
          <li><a href="<?= BASE_URL ?>/courses.php">All Courses</a></li>
          <li><a href="<?= BASE_URL ?>/courses.php?category=1">Web Dev</a></li>
          <li><a href="<?= BASE_URL ?>/courses.php?category=2">Data Science</a></li>
          <li><a href="<?= BASE_URL ?>/courses.php?price=free">Free Courses</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-2">
        <h6 class="fw-semibold mb-3">Teach</h6>
        <ul class="list-unstyled footer-links">
          <li><a href="<?= BASE_URL ?>/register.php">Become Instructor</a></li>
          <li><a href="<?= BASE_URL ?>/instructor/dashboard.php">Instructor Login</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-2">
        <h6 class="fw-semibold mb-3">Company</h6>
        <ul class="list-unstyled footer-links">
          <li><a href="#">About Us</a></li>
          <li><a href="#">Careers</a></li>
          <li><a href="#">Blog</a></li>
          <li><a href="#">Press</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-2">
        <h6 class="fw-semibold mb-3">Support</h6>
        <ul class="list-unstyled footer-links">
          <li><a href="#">Help Center</a></li>
          <li><a href="#">Terms</a></li>
          <li><a href="#">Privacy</a></li>
          <li><a href="<?= BASE_URL ?>/admin/login.php">Admin</a></li>
        </ul>
      </div>
    </div>
    <hr class="my-4 border-secondary">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
      <small class="text-light">© <?= date('Y') ?> LearnHub. All rights reserved.</small>
      <!-- <small class="text-light">Built with PHP, MySQL & Bootstrap 5</small> -->
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
