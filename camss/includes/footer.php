<?php
// Enhanced footer.php with proper path handling
$basePath = '';
if (strpos($_SERVER['PHP_SELF'], '/student/') !== false ||
    strpos($_SERVER['PHP_SELF'], '/supervisor/') !== false ||
    strpos($_SERVER['PHP_SELF'], '/admin/') !== false) {
    $basePath = '../';
}

$isDashboard = isset($isDashboard) ? $isDashboard : false;
$year = date('Y');
?>
                </div> <!-- End page-content -->
            </main> <!-- End content-area -->
            
<?php if ($isDashboard): ?>
            <!-- Dashboard Footer -->
            <footer class="dashboard-footer">
                <div class="footer-content">
                    <div class="footer-left">
                        <p>
                            <i class="fas fa-copyright me-1"></i> <?php echo $year; ?> KCA University - 
                            Comprehensive Attachment Management System (CAMS)
                        </p>
                        <p class="version">Version 2.0.0</p>
                    </div>
                    <div class="footer-right">
                        <div class="system-status">
                            <i class="fas fa-circle text-success me-1"></i>
                            <span>System Online</span>
                        </div>
                        <div class="server-time">
                            <i class="fas fa-clock me-1"></i>
                            <span id="liveTime"><?php echo date('H:i:s'); ?></span>
                        </div>
                        <div class="footer-links">
                            <a href="<?php echo $basePath; ?>help.php" class="text-muted me-2" title="Help">
                                <i class="fas fa-question-circle"></i>
                            </a>
                            <a href="<?php echo $basePath; ?>about.php" class="text-muted" title="About">
                                <i class="fas fa-info-circle"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </footer>
<?php endif; ?>
            
        </div> <!-- End main-content -->
    </div> <!-- End dashboard-container -->
    
<?php if (!$isDashboard): ?>
    <!-- Public Footer -->
    <footer class="public-footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-section">
                    <div class="logo mb-3">
                        <img src="<?php echo $basePath; ?>assets/images/logo.png" alt="KCA University Logo" height="40">
                        <span>CAMS</span>
                    </div>
                    <p class="text-muted">
                        Comprehensive Attachment Management System<br>
                        KCA University
                    </p>
                </div>
                
                <div class="footer-section">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo $basePath; ?>index.php">Home</a></li>
                        <li><a href="<?php echo $basePath; ?>index.php#about">About</a></li>
                        <li><a href="<?php echo $basePath; ?>index.php#features">Features</a></li>
                        <li><a href="<?php echo $basePath; ?>index.php#contact">Contact</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h5>Support</h5>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo $basePath; ?>help.php">Help Center</a></li>
                        <li><a href="<?php echo $basePath; ?>faq.php">FAQ</a></li>
                        <li><a href="<?php echo $basePath; ?>privacy.php">Privacy Policy</a></li>
                        <li><a href="<?php echo $basePath; ?>terms.php">Terms of Service</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h5>Contact</h5>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-envelope me-2"></i> cams@kca.ac.ke</li>
                        <li><i class="fas fa-phone me-2"></i> +254 712 345 678</li>
                        <li><i class="fas fa-map-marker-alt me-2"></i> Nairobi, Kenya</li>
                    </ul>
                    <div class="social-links mt-3">
                        <a href="#" class="text-muted me-2"><i class="fab fa-facebook fa-lg"></i></a>
                        <a href="#" class="text-muted me-2"><i class="fab fa-twitter fa-lg"></i></a>
                        <a href="#" class="text-muted me-2"><i class="fab fa-linkedin fa-lg"></i></a>
                        <a href="#" class="text-muted"><i class="fab fa-youtube fa-lg"></i></a>
                    </div>
                </div>
            </div>
            
            <hr class="my-4">
            
            <div class="footer-bottom">
                <div class="row">
                    <div class="col-md-6">
                        <p class="mb-0">
                            <i class="fas fa-copyright me-1"></i> <?php echo $year; ?> KCA University. 
                            All rights reserved.
                        </p>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <p class="mb-0">
                            Version 2.0.0 | 
                            <span class="text-success">
                                <i class="fas fa-circle fa-xs"></i> System Online
                            </span>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </footer>
<?php endif; ?>
    
    <!-- Required JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo $basePath; ?>assets/js/main.js"></script>
    
    <!-- Live Time Update Script -->
    <script>
        function updateLiveTime() {
            const timeElement = document.getElementById('liveTime');
            if (timeElement) {
                const now = new Date();
                const hours = now.getHours().toString().padStart(2, '0');
                const minutes = now.getMinutes().toString().padStart(2, '0');
                const seconds = now.getSeconds().toString().padStart(2, '0');
                timeElement.textContent = `${hours}:${minutes}:${seconds}`;
            }
        }
        setInterval(updateLiveTime, 1000);
    </script>
    
</body>
</html>