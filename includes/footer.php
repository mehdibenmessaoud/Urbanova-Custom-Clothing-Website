<footer class="modern-footer">
  <div class="container">
    <div class="footer-content">
      
      <!-- About Section -->
      <div class="footer-section">
        <h5 class="footer-title">About <?= SITE_NAME ?></h5>
        <p class="footer-text">
          Create custom apparel that speaks your language. From trendy t-shirts to stylish hoodies, 
          bring your vision to life with our easy-to-use design studio.
        </p>
        <div class="footer-social">
          <a href="javascript:void(0)" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
          <a href="javascript:void(0)" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
          <a href="javascript:void(0)" aria-label="Twitter"><i class="bi bi-twitter"></i></a>
          <a href="javascript:void(0)" aria-label="LinkedIn"><i class="bi bi-linkedin"></i></a>
        </div>
      </div>

      <!-- Quick Links -->
      <div class="footer-section">
        <h5 class="footer-title">Quick Links</h5>
        <ul class="footer-links">
          <li><a href="<?= base_url('about') ?>">About Us</a></li>
          <li><a href="<?= base_url('shop') ?>">Shop</a></li>
          <li><a href="<?= base_url('design-studio') ?>">Design Studio</a></li>
          <li><a href="<?= base_url('blog') ?>">Blog</a></li>
          <li><a href="<?= base_url('contact') ?>">Contact Us</a></li>
        </ul>
      </div>

      <!-- Support -->
      <div class="footer-section">
        <h5 class="footer-title">Support</h5>
        <ul class="footer-links">
          <li><a href="<?= base_url('help') ?>">Help Center</a></li>
          <!-- Shipping Info and Returns links removed per request -->
          <li><a href="<?= base_url('size-guide') ?>">Size Guide</a></li>
          <li><a href="<?= base_url('faq') ?>">FAQ</a></li>
        </ul>
      </div>

      <!-- Contact Info -->
      <div class="footer-section">
        <h5 class="footer-title">Get in Touch</h5>
        <div class="footer-contact">
          <div class="contact-item">
            <i class="bi bi-geo-alt"></i>
            <span>bizerte</span>
          </div>
          <div class="contact-item">
            <i class="bi bi-telephone"></i>
            <span>+216 53515766</span>
          </div>
          <div class="contact-item">
            <i class="bi bi-envelope"></i>
            <span>support@urbanova.tn</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Footer Bottom -->
    <div class="footer-bottom">
      <div class="footer-bottom-content">
        <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
        <div class="footer-legal">
          <a href="<?= base_url('privacy') ?>">Privacy Policy</a>
          <a href="<?= base_url('terms') ?>">Terms of Service</a>
        </div>
      </div>
    </div>
  </div>
</footer>

<!-- Bootstrap JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php if (isset($footer_structured_data)) echo $footer_structured_data; ?>
</body>
</html>

<style>
.modern-footer {
    background: var(--surface);
    border-top: 1px solid var(--border);
    margin-top: 4rem;
    padding: 3rem 0 0;
}

.modern-footer .container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 1.5rem;
}

.footer-content {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 2rem;
    margin-bottom: 2rem;
}

.footer-section {
    display: flex;
    flex-direction: column;
}

.footer-title {
    font-family: 'Work Sans', sans-serif;
    font-weight: 600;
    font-size: 1.125rem;
    color: var(--text-primary);
    margin-bottom: 1rem;
}

.footer-text {
    color: var(--text-secondary);
    font-size: 0.875rem;
    line-height: 1.6;
    margin-bottom: 1.5rem;
}

.footer-social {
    display: flex;
    gap: 1rem;
}

.footer-social a {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 2.5rem;
    height: 2.5rem;
    background: var(--background);
    color: var(--text-secondary);
    border-radius: 50%;
    text-decoration: none;
    transition: all 0.3s ease;
    border: 1px solid var(--border);
}

.footer-social a:hover {
    background: var(--primary);
    color: white;
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
}

.footer-links {
    list-style: none;
    padding: 0;
    margin: 0;
}

.footer-links li {
    margin-bottom: 0.75rem;
}

.footer-links a {
    color: var(--text-secondary);
    text-decoration: none;
    font-size: 0.875rem;
    transition: color 0.3s ease;
}

.footer-links a:hover {
    color: var(--primary);
}

.footer-contact {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.contact-item {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    font-size: 0.875rem;
    color: var(--text-secondary);
}

.contact-item i {
    color: var(--primary);
    font-size: 1rem;
    margin-top: 0.125rem;
    flex-shrink: 0;
}

.footer-bottom {
    border-top: 1px solid var(--border);
    padding: 1.5rem 0;
}

.footer-bottom-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
}

.footer-bottom p {
    color: var(--text-muted);
    font-size: 0.875rem;
    margin: 0;
}

.footer-legal {
    display: flex;
    gap: 1.5rem;
}

.footer-legal a {
    color: var(--text-muted);
    text-decoration: none;
    font-size: 0.875rem;
    transition: color 0.3s ease;
}

.footer-legal a:hover {
    color: var(--primary);
}

@media (max-width: 768px) {
    .modern-footer {
        padding: 2rem 0 0;
    }
    
    .footer-content {
        grid-template-columns: 1fr;
        gap: 2rem;
    }
    
    .footer-bottom-content {
        flex-direction: column;
        text-align: center;
    }
    
    .footer-legal {
        justify-content: center;
    }
}
</style>
