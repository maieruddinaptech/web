</main>

    <!-- Newsletter Section -->
    <section class="newsletter-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-4 mb-lg-0" data-aos="fade-right">
                    <h3 class="newsletter-title">Join the Private Circle</h3>
                    <p class="newsletter-text mb-0">Be the first to discover new releases, exclusive events, and private client invitations.</p>
                </div>
                <div class="col-lg-6" data-aos="fade-left">
                    <form id="newsletterForm" class="newsletter-form d-flex gap-2">
                        <?= csrfField() ?>
                        <input type="email" name="email" class="form-control newsletter-input" placeholder="Your email address" required>
                        <button type="submit" class="btn btn-gold px-4">Subscribe</button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="croulex-footer">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-4">
                    <div class="footer-brand mb-4">
                        <span class="brand-crown"><i class="fas fa-crown"></i></span>
                        <span class="brand-text">CROULEX</span>
                    </div>
                    <p class="footer-desc">A legacy of precision, craftsmanship, and timeless elegance. Each timepiece is a testament to the art of watchmaking.</p>
                    <div class="social-links mt-4">
                        <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                <div class="col-6 col-lg-2">
                    <h6 class="footer-heading">Collections</h6>
                    <ul class="footer-links">
                        <li><a href="<?= APP_URL ?>/products/index.php?collection=Submariner">Submariner</a></li>
                        <li><a href="<?= APP_URL ?>/products/index.php?collection=Daytona">Daytona</a></li>
                        <li><a href="<?= APP_URL ?>/products/index.php?collection=GMT-Master">GMT-Master</a></li>
                        <li><a href="<?= APP_URL ?>/products/index.php?collection=Datejust">Datejust</a></li>
                        <li><a href="<?= APP_URL ?>/products/index.php?collection=Day-Date">Day-Date</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-2">
                    <h6 class="footer-heading">Client Services</h6>
                    <ul class="footer-links">
                        <li><a href="<?= APP_URL ?>/contact.php">Contact Us</a></li>
                        <li><a href="#">Shipping & Delivery</a></li>
                        <li><a href="#">Returns & Exchanges</a></li>
                        <li><a href="#">Warranty</a></li>
                        <li><a href="#">Care Guide</a></li>
                    </ul>
                </div>
                <div class="col-lg-4">
                    <h6 class="footer-heading">Visit Our Boutiques</h6>
                    <p class="footer-desc mb-2">Geneva · London · New York · Dubai · Tokyo · Singapore</p>
                    <p class="footer-desc"><i class="fas fa-phone-alt me-2"></i>+1 800 CROULEX</p>
                    <p class="footer-desc"><i class="fas fa-envelope me-2"></i>concierge@croulex.com</p>
                </div>
            </div>

            <hr class="footer-divider">

            <div class="row align-items-center">
                <div class="col-md-6 text-center text-md-start">
                    <p class="copyright mb-0">&copy; <?= date('Y') ?> Croulex. All rights reserved. Inspired by excellence.</p>
                </div>
                <div class="col-md-6 text-center text-md-end mt-3 mt-md-0">
                    <div class="payment-icons">
                        <i class="fab fa-cc-visa"></i>
                        <i class="fab fa-cc-mastercard"></i>
                        <i class="fab fa-cc-amex"></i>
                        <i class="fab fa-cc-paypal"></i>
                        <i class="fab fa-cc-apple-pay"></i>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        // Global config
        const APP_URL = '<?= APP_URL ?>';
        const CSRF_TOKEN = '<?= e($_SESSION[CSRF_TOKEN_NAME] ?? '') ?>';

        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true,
            offset: 50
        });

        // Flash messages via SweetAlert2
        <?php if ($flash): ?>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: '<?= e($flash['type'] === 'error' ? 'error' : ($flash['type'] === 'warning' ? 'warning' : 'success')) ?>',
                title: '<?= e(ucfirst($flash['type'])) ?>',
                text: '<?= e($flash['text']) ?>',
                background: '#1a1a1a',
                color: '#f5f5f5',
                confirmButtonColor: '#d4af37',
                customClass: {
                    popup: 'swal-croulex'
                }
            });
        });
        <?php endif; ?>
    </script>
    <script src="<?= APP_URL ?>/assets/js/main.js"></script>

    <?php if (!empty($extraJs)): ?>
        <?= $extraJs ?>
    <?php endif; ?>
</body>
</html>
