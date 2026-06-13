<!-- ============================================
     HARMONIQ FOOTER
     Included at the bottom of every page
     ============================================ -->
</main>

<!-- Footer Section -->
<footer class="bg-dark text-white pt-5 pb-3 mt-5">
    <div class="container">
        <div class="row">

            <!-- About Column -->
            <div class="col-md-4 mb-3">
                <h5><i class="bi bi-music-note-beamed"></i> HARMONIQ</h5>
                <p class="text-white-50">
                    C-2-C marketplace for musical instruments and equipment.
                    Buy, sell, and trade safely within the music community.
                </p>
            </div>

            <!-- Quick Links Column -->
            <div class="col-md-4 mb-3">
                <h5>Quick Links</h5>
                <ul class="list-unstyled">
                    <li><a href="/harmoniq/listings/browse.php" class="text-white-50 text-decoration-none">Browse Instruments</a></li>
                    <li><a href="/harmoniq/auth/register.php" class="text-white-50 text-decoration-none">Create Account</a></li>
                    <li><a href="/harmoniq/listings/create.php" class="text-white-50 text-decoration-none">Sell an Instrument</a></li>
                    <li><a href="/harmoniq/reviews/report.php" class="text-white-50 text-decoration-none">Report a Problem</a></li>
                </ul>
            </div>

            <!-- Contact Column -->
            <div class="col-md-4 mb-3">
                <h5>Contact Us</h5>
                <ul class="list-unstyled text-white-50">
                    <li><i class="bi bi-envelope"></i> support@harmoniq.co.za</li>
                    <li><i class="bi bi-telephone"></i> +27 66 381 7895</li>
                    <li><i class="bi bi-geo-alt"></i> Johannesburg, South Africa</li>
                </ul>
            </div>
        </div>

        <hr class="border-secondary">

        <!-- Copyright -->
        <div class="text-center text-muted">
            <p class="mb-0">
                &copy; <?= date('Y') ?> Harmoniq. All rights reserved. | A C-2-C Music Instrument Platform
            </p>
        </div>
    </div>
</footer>

<!-- Bootstrap JS Bundle (required for navbar toggle, modals, etc.) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- Custom JavaScript -->
<script src="/harmoniq/assets/js/script.js"></script>
</body>

</html>