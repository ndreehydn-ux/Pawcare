<?php
/**
 * PawCare — Page Loader Component
 * Usage: <?php require_once ROOT . '/components/loader.php'; ?>
 * Place right after <body> opening tag.
 * JS removes it on window load.
 */
?>
<div class="page-loader" id="pageLoader" aria-hidden="true">
  <div class="loader-content">
    <div class="loader-logo">
      <div class="loader-logo-icon">🐾</div>
      <strong>PawCare</strong>
    </div>
    <div class="loader-spinner">
      <span></span><span></span><span></span>
    </div>
  </div>
</div>

<style>
.page-loader {
  position: fixed;
  inset: 0;
  background: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
  transition: opacity .4s ease, visibility .4s ease;
}

.page-loader.hidden {
  opacity: 0;
  visibility: hidden;
  pointer-events: none;
}

.loader-content {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 20px;
}

.loader-logo {
  display: flex;
  align-items: center;
  gap: 10px;
  animation: loaderPulse 1.2s ease-in-out infinite;
}

.loader-logo-icon {
  width: 44px; height: 44px;
  background: #E66419;
  border-radius: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 22px;
}

.loader-logo strong {
  font-size: 22px;
  font-weight: 800;
  color: #1a1a1a;
  font-family: 'Poppins', sans-serif;
}

/* Three-dot spinner */
.loader-spinner {
  display: flex;
  gap: 6px;
  align-items: center;
}

.loader-spinner span {
  display: block;
  width: 8px; height: 8px;
  background: #E66419;
  border-radius: 50%;
  animation: loaderDot .8s ease-in-out infinite;
}

.loader-spinner span:nth-child(2) { animation-delay: .15s; }
.loader-spinner span:nth-child(3) { animation-delay: .3s; }

@keyframes loaderPulse {
  0%,100% { opacity: 1; }
  50% { opacity: .6; }
}

@keyframes loaderDot {
  0%,80%,100% { transform: scale(.6); opacity: .4; }
  40% { transform: scale(1); opacity: 1; }
}
</style>

<script>
  (function() {
    function hideLoader() {
      var loader = document.getElementById('pageLoader');
      if (loader) loader.classList.add('hidden');
    }
    if (document.readyState === 'complete') {
      hideLoader();
    } else {
      window.addEventListener('load', hideLoader);
      // Fallback: hide after 2.5 s even if load event doesn't fire
      setTimeout(hideLoader, 2500);
    }
  })();
</script>