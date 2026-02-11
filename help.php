<?php
session_name('ecommerce_session');
session_start();
require_once 'config/config.php';
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/url_helpers.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Help Center - Custom Clothing Platform</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Work+Sans:wght@300;400;500;600;700&family=Open+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --bg: #ffffff;
            --card: #ffffff;
            --muted: #6b7280;
            --accent-1: #ea580c;
            --accent-1-dark: #dc2626;
            --accent-2: #f97316;
            --accent-2-light: #fb923c;
            --success: #10b981;
            --success-dark: #0e9f6e;
            --success-light: #34d399;
            --danger: #ef4444;
            --warning: #f59e0b;
            --info: #3b82f6;
            --radius: 12px;
            --text-dark: #1f2937;
            --text-muted: #6b7280;
            --border-light: #e5e7eb;
            <?php
            session_name('ecommerce_session');
            session_start();
            require_once 'config/config.php';
            require_once 'config/db.php';
            require_once 'includes/auth.php';
            require_once 'includes/url_helpers.php';

            $page_title = 'Help Center - ' . (defined('SITE_NAME') ? SITE_NAME : 'Our Platform');
            include 'includes/header.php';
            ?>

            <!DOCTYPE html>
            <html lang="en">
            <head>
                <meta charset="utf-8">
                <meta name="viewport" content="width=device-width, initial-scale=1">
                <title><?= htmlspecialchars($page_title) ?></title>

                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
                <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
                <link href="https://fonts.googleapis.com/css2?family=Work+Sans:wght@400;600;700&family=Open+Sans:wght@300;400;600&display=swap" rel="stylesheet">

                <style>
                    :root{
                        --bg: #ffffff;
                        --muted: #6b7280;
                        --accent: #ea580c;
                        --accent-2: #f97316;
                        --surface: #ffffff;
                        --border: #e6e9ee;
                        --radius: 12px;
                        --text: #1f2937;
                    }
                    body{ font-family: 'Open Sans', system-ui, -apple-system, 'Segoe UI', Roboto, Arial; color:var(--text); background:var(--bg); }
                    h1,h2,h3{ font-family: 'Work Sans', sans-serif; }

                    .help-hero{ background: linear-gradient(135deg,var(--accent),var(--accent-2)); color:#fff; padding:3.5rem 0; }
                    .help-hero .lead{ opacity:0.95; }

                    .search-panel{ max-width:720px; margin:1.25rem auto 0; }
                    .search-input{ border-radius:8px; border:1px solid var(--border); }

                    .results { margin-top:1rem; }
                    .article-card{ border-radius:10px; border:1px solid var(--border); background:var(--surface); padding:1rem; box-shadow:0 6px 24px rgba(12,15,20,0.04); }

                    .category-card{ border-radius:10px; border:1px solid var(--border); padding:1rem; background:var(--surface); }

                    .contact-card{ border-radius:10px; padding:1rem; background:var(--surface); border:1px solid var(--border); }

                    @media (max-width:768px){ .help-hero{ padding:2rem 0; } }
                </style>
            </head>
            <body>

            <main class="container my-5" id="main">
                <nav aria-label="breadcrumb" class="mb-3">
                    <ol class="breadcrumb bg-transparent p-0">
                        <li class="breadcrumb-item"><a href="<?= base_url('') ?>">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Help</li>
                    </ol>
                </nav>

                <header class="help-hero text-center rounded-3">
                    <div class="container">
                        <h1 class="mb-2"><i class="fa-solid fa-circle-question me-2"></i> Help Center</h1>
                        <p class="lead mb-3">Find quick answers, guides, and support to help you design and order custom apparel.</p>

                        <div class="search-panel">
                            <div class="input-group shadow-sm">
                                <input id="helpSearch" type="search" class="form-control search-input" placeholder="Search help articles, e.g. 'shipping', 'refund'..." aria-label="Search help">
                                <button id="searchBtn" class="btn btn-dark" type="button"><i class="fa-solid fa-magnifying-glass"></i></button>
                            </div>
                            <div id="searchHint" class="text-white-50 small mt-2">Tip: Try keywords like "shipping", "size", "images".</div>
                        </div>
                    </div>
                </header>

                <section class="row mt-5">
                    <div class="col-lg-8">
                        <div id="searchResults" class="results" aria-live="polite"></div>

                        <section id="popular-articles" class="mt-4">
                            <h2 class="h5 mb-3">Popular articles</h2>
                            <div class="row g-3">
                                <div class="col-12">
                                    <div class="article-card d-flex justify-content-between align-items-start">
                                        <div>
                                            <h3 class="h6 mb-1">Getting started with your first design</h3>
                                            <p class="small text-muted mb-0">Step-by-step guide to create and save your first custom design.</p>
                                        </div>
                                        <div>
                                            <a href="#create-account" class="btn btn-outline-secondary btn-sm ms-3">Open</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- In-page article content (could be replaced by CMS or database driven templates) -->
                        <div id="helpArticles" class="d-none">
                            <article id="create-account" data-title="Creating your account">
                                <h3>Creating your account</h3>
                                <p>To register, click <strong>Sign up</strong>, enter your email and a secure password. Verify your email to activate your account.</p>
                                <h4>Steps</h4>
                                <ol>
                                    <li>Visit the registration page.</li>
                                    <li>Provide your details and choose a strong password.</li>
                                    <li>Confirm your email address.</li>
                                </ol>
                            </article>

                            <article id="first-design" data-title="Your first design">
                                <h3>Your first design</h3>
                                <p>Pick a product, open the design studio, add text and graphics, then save or add to cart.</p>
                                <h4>Tips</h4>
                                <ul>
                                    <li>Start with a template or blank canvas to get comfortable.</li>
                                    <li>Use high-contrast colors to ensure visibility on darker fabrics.</li>
                                    <li>Keep important elements at least 10 mm from edges to avoid cropping during production.</li>
                                </ul>
                            </article>

                            <article id="placing-order" data-title="Placing an order">
                                <h3>Placing an order</h3>
                                <p>Review your design, choose sizes and quantities, enter shipping details, and complete payment.</p>
                                <h4>Order checklist</h4>
                                <ol>
                                    <li>Confirm product, color, and size for each item.</li>
                                    <li>Preview the design and check spelling.</li>
                                    <li>Upload high-resolution images where needed.</li>
                                    <li>Provide a full shipping address and phone number for carriers.</li>
                                </ol>
                            </article>

                            <article id="shipping-returns" data-title="Shipping & Returns">
                                <h3>Shipping & Returns</h3>
                                <p>We offer multiple shipping options and a clear returns policy to make exchanges easy.</p>
                                <h4>Shipping</h4>
                                <p>Standard domestic shipping: 3-5 business days. Express shipping: 1-2 business days. International shipping times vary by country.</p>
                                <h4>Returns</h4>
                                <p>Non-custom items can be returned within 30 days in original condition. Custom printed items are eligible only for manufacturing defects.</p>
                            </article>

                            <article id="sizing-help" data-title="Sizing & Measurements">
                                <h3>Sizing & Measurements</h3>
                                <p>Refer to our <a href="size-guide.php">Size Guide</a> for product-specific dimensions. For the best fit, measure a garment you already own.</p>
                                <h4>How we measure</h4>
                                <ul>
                                    <li><strong>Chest:</strong> Measured around the fullest part of the chest.</li>
                                    <li><strong>Length:</strong> From highest shoulder point to hem.</li>
                                    <li><strong>Shoulder:</strong> From seam to seam across the back.</li>
                                </ul>
                            </article>

                            <article id="file-prep" data-title="Preparing files for print">
                                <h3>Preparing files for print</h3>
                                <p>To ensure the highest print quality, follow these guidelines when uploading artwork:</p>
                                <ul>
                                    <li>Use 300 DPI images for raster formats (JPG or PNG).</li>
                                    <li>Prefer PNG with transparent background for cutouts and overlays.</li>
                                    <li>For logos and vector art, upload SVG or PDF when possible.</li>
                                    <li>Convert text to outlines in vector files to avoid font issues.</li>
                                </ul>
                            </article>

                            <article id="payment-refunds" data-title="Payments & Refunds">
                                <h3>Payments & Refunds</h3>
                                <p>We accept major credit cards and popular online payment methods. Refunds are processed to the original payment method within 5-7 business days after approval.</p>
                            </article>

                            <article id="order-tracking" data-title="Order tracking">
                                <h3>Order tracking</h3>
                                <p>After your order ships, we send a tracking number by email. You can also track orders from your account under "Orders".</p>
                            </article>

                            <article id="troubleshooting" data-title="Troubleshooting & common issues">
                                <h3>Troubleshooting & common issues</h3>
                                <p>If you encounter any problems, try these steps first:</p>
                                <ul>
                                    <li>Clear your browser cache and reload the design studio.</li>
                                    <li>Use a recent version of Chrome, Firefox, or Edge for the best experience.</li>
                                    <li>If uploads fail, check file size and format (limit 10 MB per file).</li>
                                </ul>
                                <p>If the problem persists, contact support with screenshots and a description of the issue.</p>
                            </article>
                        </div>
                    </div>

                    <aside class="col-lg-4">
                        <div class="mb-3">
                            <h4 class="h6">Browse categories</h4>
                        </div>
                        <div class="list-group mb-4" role="navigation" aria-label="Help categories">
                            <a class="list-group-item list-group-item-action" href="#create-account">Getting started</a>
                            <a class="list-group-item list-group-item-action" href="#first-design">Design help</a>
                            <a class="list-group-item list-group-item-action" href="#placing-order">Orders & shipping</a>
                            <a class="list-group-item list-group-item-action" href="shipping.php">Shipping info</a>
                            <a class="list-group-item list-group-item-action" href="returns.php">Returns & refunds</a>
                        </div>

                        <div class="contact-card mb-3">
                            <h5 class="mb-2">Need more help?</h5>
                            <p class="small text-muted mb-2">Contact our support team — we're here to help.</p>
                            <div class="d-grid gap-2">
                                <a href="contact.php" class="btn btn-outline-secondary btn-sm">Email support</a>
                                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#supportModal">Contact support</button>
                            </div>
                        </div>

                        <div class="contact-card">
                            <h6 class="mb-1">Quick links</h6>
                            <ul class="small mb-0 ps-3">
                                <li><a href="faq.php">FAQ</a></li>
                                <li><a href="size-guide.php">Size guide</a></li>
                                <li><a href="terms.php">Terms & policies</a></li>
                            </ul>
                        </div>
                    </aside>
                </section>

                <!-- Support Modal -->
                <div class="modal fade" id="supportModal" tabindex="-1" aria-hidden="true">
                  <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                      <div class="modal-header">
                        <h5 class="modal-title">Contact support</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                      </div>
                      <div class="modal-body">
                        <form id="supportForm" novalidate>
                          <div class="mb-3">
                            <label class="form-label" for="supportName">Name</label>
                            <input id="supportName" class="form-control" type="text" required>
                          </div>
                          <div class="mb-3">
                            <label class="form-label" for="supportEmail">Email</label>
                            <input id="supportEmail" class="form-control" type="email" required>
                          </div>
                          <div class="mb-3">
                            <label class="form-label" for="supportMessage">Message</label>
                            <textarea id="supportMessage" class="form-control" rows="4" required></textarea>
                          </div>
                        </form>
                        <div id="supportAlert" class="alert d-none" role="alert"></div>
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                        <button id="supportSend" type="button" class="btn btn-primary">Send</button>
                      </div>
                    </div>
                  </div>
                </div>

            </main>

            <?php include 'includes/footer.php'; ?>

            <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
            <script>
            // Debounce helper
            function debounce(fn, wait){ let t; return (...a)=>{ clearTimeout(t); t=setTimeout(()=>fn(...a), wait); }; }

            // Simple client-side search over inlined articles
            const searchInput = document.getElementById('helpSearch');
            const searchBtn = document.getElementById('searchBtn');
            const resultsEl = document.getElementById('searchResults');
            const articles = Array.from(document.querySelectorAll('#helpArticles article'));

            function renderIntro(){
                resultsEl.innerHTML = '<div class="text-muted">Search our help articles or browse categories to find answers.</div>';
            }

            function doSearch(){
                const q = (searchInput.value || '').trim().toLowerCase();
                resultsEl.innerHTML = '';
                if(!q){ renderIntro(); return; }

                const matches = articles.map(a=>{
                    const title = (a.dataset.title|| a.querySelector('h3')?.textContent||'').trim();
                    const body = (a.textContent||'').trim();
                    const score = (title+ ' ' + body).toLowerCase().includes(q) ? 1:0;
                    return {a, title, snippet: body.slice(0,220), score};
                }).filter(m=>m.score>0);

                if(matches.length===0){
                    resultsEl.innerHTML = `<div class="alert alert-warning">No articles found for "${escapeHtml(q)}".</div>`;
                    return;
                }

                const fragment = document.createDocumentFragment();
                matches.forEach(m=>{
                    const row = document.createElement('div'); row.className='article-card mb-2';
                    row.innerHTML = `<div class="d-flex justify-content-between align-items-start">
                        <div><h3 class="h6 mb-1">${escapeHtml(m.title)}</h3><p class="small text-muted mb-0">${escapeHtml(m.snippet)}...</p></div>
                        <div><button class="btn btn-sm btn-outline-secondary open-article">Open</button></div>
                    </div>`;
                    row.querySelector('.open-article').addEventListener('click', ()=> openArticle(m.a.id));
                    fragment.appendChild(row);
                });
                resultsEl.appendChild(fragment);
            }

            const debouncedSearch = debounce(doSearch, 250);
            searchInput.addEventListener('input', debouncedSearch);
            searchInput.addEventListener('keydown', (e)=>{ if(e.key==='Enter'){ e.preventDefault(); doSearch(); } });
            searchBtn.addEventListener('click', doSearch);

            function openArticle(id){
                const art = document.getElementById(id); if(!art) return;
                const modalHtml = `\
                    <div class="modal fade" id="articleViewer" tabindex="-1" aria-hidden="true">\
                      <div class="modal-dialog modal-lg modal-dialog-centered">\
                        <div class="modal-content">\
                          <div class="modal-header">\
                            <h5 class="modal-title">${escapeHtml(art.dataset.title||'Article')}</h5>\
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>\
                          </div>\
                          <div class="modal-body">${art.innerHTML}</div>\
                          <div class="modal-footer">\
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>\
                          </div>\
                        </div>\
                      </div>\
                    </div>`;
                const existing = document.getElementById('articleViewer'); if(existing) existing.remove();
                document.body.insertAdjacentHTML('beforeend', modalHtml);
                const modal = new bootstrap.Modal(document.getElementById('articleViewer'));
                modal.show();
            }

            function escapeHtml(s){ return String(s).replace(/[&<>"']/g, c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

            // Support form (simulated). Replace with real ajax endpoint if available.
            document.getElementById('supportSend').addEventListener('click', ()=>{
                const name = document.getElementById('supportName').value.trim();
                const email = document.getElementById('supportEmail').value.trim();
                const message = document.getElementById('supportMessage').value.trim();
                const alertEl = document.getElementById('supportAlert');
                if(!name||!email||!message){ alertEl.className='alert alert-danger'; alertEl.textContent='Please complete all fields.'; alertEl.classList.remove('d-none'); return; }
                alertEl.className='alert alert-info'; alertEl.textContent='Sending...'; alertEl.classList.remove('d-none');
                setTimeout(()=>{ alertEl.className='alert alert-success'; alertEl.textContent='Message sent — we will reply within 24 hours.'; document.getElementById('supportForm').reset(); setTimeout(()=>{ const m=bootstrap.Modal.getInstance(document.getElementById('supportModal')); if(m) m.hide(); alertEl.classList.add('d-none'); },1200); },900);
            });

            // Initialize
            renderIntro();
            </script>
            </body>
            </html>
                    </a>
                    