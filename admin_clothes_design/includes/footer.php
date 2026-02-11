<footer class="footer mt-5">
  <div class="container py-5">
    <div class="row gy-4">
      
      <!-- About -->
      <div class="col-md-4">
        <h5 class="footer-title">About Us</h5>
        <p class="footer-text">
          Your one-stop shop for custom t-shirts and accessories. 
          We offer high-quality products with unique designs.
        </p>
      </div>

      <!-- Links -->
      <div class="col-md-4">
        <h5 class="footer-title">Quick Links</h5>
        <ul class="footer-links list-unstyled">
          <li><a href="<?= base_url('about') ?>">About Us</a></li>
          <li><a href="<?= base_url('blog') ?>">Blog</a></li>
          <li><a href="<?= base_url('contact') ?>">Contact Us</a></li>
          <li><a href="<?= base_url('terms') ?>">Terms & Conditions</a></li>
          <li><a href="<?= base_url('privacy') ?>">Privacy Policy</a></li>
        </ul>
      </div>

      <!-- Contact -->
      <div class="col-md-4">
        <h5 class="footer-title">Contact Info</h5>
        <ul class="footer-contact list-unstyled">
          <li><i class="bi bi-geo-alt-fill"></i> 123 Street, City, Country</li>
          <li><i class="bi bi-telephone-fill"></i> +1 234 567 890</li>
          <li><i class="bi bi-envelope-fill"></i> info@example.com</li>
        </ul>
        <div class="footer-social mt-3">
          <a href="#"><i class="bi bi-facebook"></i></a>
          <a href="#"><i class="bi bi-instagram"></i></a>
          <a href="#"><i class="bi bi-twitter"></i></a>
        </div>
      </div>
    </div>
  </div>

  
</footer>

<style>
  .footer {
    background: #111;
    color: #ddd;
    padding: 1.5rem 0 0.5rem; /* Reduced top padding, kept small bottom padding */
  }

  .footer-title {
    font-weight: 600;
    text-transform: uppercase;
    margin-bottom: 0.75rem; /* Reduced margin */
    color: #f5c542;
    font-size: 1.1rem;
  }

  .footer-text {
    font-size: 0.9rem; /* Slightly smaller font */
    line-height: 1.5; /* Reduced line height */
    color: #aaa;
    margin-bottom: 0.75rem; /* Added controlled spacing */
  }

  .footer-links {
    padding-left: 0;
    list-style: none;
  }

  .footer-links li {
    margin-bottom: 0.4rem; /* Reduced spacing between links */
  }

  .footer-links a {
    color: #ddd;
    text-decoration: none;
    transition: color 0.3s;
    font-size: 0.9rem; /* Slightly smaller font */
  }

  .footer-links a:hover {
    color: #f5c542;
  }

  .footer-contact {
    padding-left: 0;
    list-style: none;
  }

  .footer-contact li {
    margin-bottom: 0.4rem; /* Reduced spacing */
    font-size: 0.9rem; /* Slightly smaller font */
    color: #bbb;
  }

  .footer-contact i {
    color: #f5c542;
    margin-right: 8px;
    width: 16px; /* Fixed width for alignment */
    text-align: center;
  }

  .footer-social {
    margin-top: 0.75rem; /* Reduced top margin */
  }

  .footer-social a {
    display: inline-block;
    margin-right: 12px;
    font-size: 1.1rem; /* Slightly smaller icons */
    color: #ddd;
    transition: color 0.3s;
  }

  .footer-social a:hover {
    color: #f5c542;
  }

  .footer-bottom {
    background: #0d0d0d;
    font-size: 0.8rem; /* Slightly smaller font */
    color: #888;
    padding: 0.6rem 0; /* Reduced padding */
    margin-top: 1.5rem; /* Reduced top margin */
  }

  /* Additional spacing control */
  .footer-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 1rem;
  }

  .footer-row {
    display: flex;
    flex-wrap: wrap;
    gap: 1.5rem; /* Controlled gap between columns */
  }

  .footer-col {
    flex: 1;
    min-width: 200px;
    margin-bottom: 0.5rem; /* Reduced bottom margin */
  }
</style>