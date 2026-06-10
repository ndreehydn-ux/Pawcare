<?php
/**
 * PawCare — Customer Footer Component
 * Usage: <?php require_once ROOT . '/components/footer.php'; ?>
 */
?>
<footer class="site-footer">
  <div class="footer-inner">

    <div class="footer-brand">
      <div class="footer-logo">
        <div class="footer-logo-icon">🐾</div>
        <div>
          <strong>PawCare</strong>
          <span>All In One Dog Care</span>
        </div>
      </div>
      <p class="footer-tagline">
        Professional pet care for your beloved furry friends.<br>
        Trusted by 1,400+ pet owners across Indonesia.
      </p>
    </div>

    <div class="footer-social">
      <p class="footer-social-label">Find us on social media</p>
      <div class="footer-social-links">
        <a href="#" class="social-link" title="Instagram">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="2" y="2" width="20" height="20" rx="5" ry="5"/>
            <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/>
            <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/>
          </svg>
          <span>@pawcare.id</span>
        </a>
        <a href="#" class="social-link" title="TikTok">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor">
            <path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-2.88 2.5 2.89 2.89 0 0 1-2.89-2.89 2.89 2.89 0 0 1 2.89-2.89c.28 0 .54.04.79.1V9.01a6.34 6.34 0 0 0-.79-.05 6.34 6.34 0 0 0-6.34 6.34 6.34 6.34 0 0 0 6.34 6.34 6.34 6.34 0 0 0 6.33-6.34V8.69a8.21 8.21 0 0 0 4.79 1.52V6.76a4.85 4.85 0 0 1-1.02-.07z"/>
          </svg>
          <span>@pawcare.id</span>
        </a>
        <a href="#" class="social-link" title="X / Twitter">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor">
            <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
          </svg>
          <span>@pawcareid</span>
        </a>
        <a href="#" class="social-link" title="YouTube">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor">
            <path d="M23.495 6.205a3.007 3.007 0 0 0-2.088-2.088c-1.87-.501-9.396-.501-9.396-.501s-7.507-.01-9.396.501A3.007 3.007 0 0 0 .527 6.205a31.247 31.247 0 0 0-.522 5.805 31.247 31.247 0 0 0 .522 5.783 3.007 3.007 0 0 0 2.088 2.088c1.868.502 9.396.502 9.396.502s7.506 0 9.396-.502a3.007 3.007 0 0 0 2.088-2.088 31.247 31.247 0 0 0 .5-5.783 31.247 31.247 0 0 0-.5-5.805zM9.609 15.601V8.408l6.264 3.602z"/>
          </svg>
          <span>Paw Care</span>
        </a>
      </div>
    </div>

    <div class="footer-links">
      <a href="<?= APP_URL ?>/profile/privacy.php">Privacy Policy</a>
      <span>·</span>
      <a href="<?= APP_URL ?>/profile/terms.php">Terms &amp; Conditions</a>
      <span>·</span>
      <a href="<?= APP_URL ?>/profile/faq.php">FAQ</a>
    </div>

    <p class="footer-copy">© <?= date('Y') ?> PawCare. All rights reserved.</p>
  </div>
</footer>

<style>
.site-footer {
  background: #1A1108;
  color: #fff;
  padding: 28px 20px 20px;
  margin-top: 12px;
}

.footer-inner {
  max-width: 430px;
  margin: 0 auto;
}

.footer-brand { margin-bottom: 20px; }

.footer-logo {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 10px;
}

.footer-logo-icon {
  width: 38px; height: 38px;
  background: #E8742A;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 18px;
  flex-shrink: 0;
}

.footer-logo strong {
  display: block;
  font-size: 15px;
  font-weight: 800;
  color: #fff;
  line-height: 1.1;
}

.footer-logo span {
  font-size: 9px;
  color: rgba(255,255,255,.45);
  letter-spacing: 1px;
  text-transform: uppercase;
}

.footer-tagline {
  font-size: 12px;
  color: rgba(255,255,255,.50);
  line-height: 1.65;
}

.footer-social { margin-bottom: 20px; }

.footer-social-label {
  font-size: 10px;
  font-weight: 600;
  color: rgba(255,255,255,.35);
  text-transform: uppercase;
  letter-spacing: 1px;
  margin-bottom: 10px;
}

.footer-social-links {
  display: flex;
  flex-wrap: wrap;
  gap: 7px;
}

.social-link {
  display: flex;
  align-items: center;
  gap: 5px;
  color: rgba(255,255,255,.60);
  text-decoration: none;
  font-size: 11px;
  padding: 5px 10px;
  border-radius: 20px;
  border: 1px solid rgba(255,255,255,.10);
  transition: all .2s;
}

.social-link:hover {
  color: #fff;
  border-color: #E8742A;
  background: rgba(232,116,42,.12);
}

.footer-links {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
  margin-bottom: 12px;
}

.footer-links a {
  color: rgba(255,255,255,.50);
  text-decoration: none;
  font-size: 11px;
  transition: color .2s;
}

.footer-links a:hover { color: #E8742A; }
.footer-links span { color: rgba(255,255,255,.18); font-size: 11px; }

.footer-copy {
  font-size: 10px;
  color: rgba(255,255,255,.28);
}
</style>