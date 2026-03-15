<?php
// ============================================
// CAMS - LANDING PAGE
// ============================================

// Start session FIRST with proper configuration
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0);
    ini_set('session.gc_maxlifetime', 1800);
    session_start();
}

$pageTitle = "KCA University - Attachment Management System";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/x-icon" href="assets/images/favicon.ico">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <div class="logo">
                <img src="assets/images/logo.png" alt="KCA University Logo" height="40">
                <span>CAMS</span>
            </div>
            <ul class="nav-links">
                <li><a href="#home">Home</a></li>
                <li><a href="#about">About</a></li>
                <li><a href="#features">Features</a></li>
                <li><a href="#contact">Contact</a></li>
                <li><a href="login.php" class="btn-login">Login</a></li>
                <li><a href="register.php" class="btn-register">Register</a></li>
            </ul>
            <div class="hamburger">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="container">
            <div class="hero-content">
                <h1>Comprehensive Attachment Management System</h1>
                <p class="subtitle">Digitizing the entire student attachment lifecycle at KCA University</p>
                <p>Streamline your industrial attachment process with our comprehensive management system designed for students, supervisors, and administrators.</p>
                <div class="cta-buttons">
                    <a href="register.php" class="btn btn-primary">Get Started</a>
                    <a href="#features" class="btn btn-secondary">Learn More</a>
                </div>
            </div>
            <div class="hero-image">
                <img src="https://images.unsplash.com/photo-1523050854058-8df90110c9f1?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80" alt="Students collaborating">
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section class="section" id="about">
        <div class="container">
            <h2 class="section-title">About CAMS</h2>
            <p class="section-subtitle">A complete digital solution for managing student industrial attachments</p>
            
            <div class="about-grid">
                <div class="about-card">
                    <div class="about-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h3>For Students</h3>
                    <p>Apply for attachments, track attendance, submit reports, and communicate with supervisors seamlessly.</p>
                </div>
                
                <div class="about-card">
                    <div class="about-icon">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <h3>For Supervisors</h3>
                    <p>Monitor student progress, evaluate performance, provide feedback, and manage multiple students efficiently.</p>
                </div>
                
                <div class="about-card">
                    <div class="about-icon">
                        <i class="fas fa-cogs"></i>
                    </div>
                    <h3>For Administrators</h3>
                    <p>Oversee the entire process, assign supervisors, generate reports, and manage system settings.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="section bg-light" id="features">
        <div class="container">
            <h2 class="section-title">Key Features</h2>
            <p class="section-subtitle">Everything you need for effective attachment management</p>
            
            <div class="features-grid">
                <div class="feature">
                    <i class="fas fa-file-upload"></i>
                    <h3>Online Applications</h3>
                    <p>Students can apply for attachments online with all required documentation.</p>
                </div>
                
                <div class="feature">
                    <i class="fas fa-calendar-check"></i>
                    <h3>Attendance Tracking</h3>
                    <p>Real-time tracking of student attendance with supervisor verification.</p>
                </div>
                
                <div class="feature">
                    <i class="fas fa-chart-line"></i>
                    <h3>Progress Monitoring</h3>
                    <p>Monitor student progress throughout the attachment period.</p>
                </div>
                
                <div class="feature">
                    <i class="fas fa-comments"></i>
                    <h3>Communication Tools</h3>
                    <p>Built-in messaging system for seamless communication between all parties.</p>
                </div>
                
                <div class="feature">
                    <i class="fas fa-file-alt"></i>
                    <h3>Document Management</h3>
                    <p>Secure upload, storage, and management of all attachment-related documents.</p>
                </div>
                
                <div class="feature">
                    <i class="fas fa-chart-pie"></i>
                    <h3>Analytics & Reports</h3>
                    <p>Comprehensive analytics and reporting tools for data-driven decisions.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- User Types Section -->
    <section class="section" id="users">
        <div class="container">
            <h2 class="section-title">Designed for Everyone</h2>
            
            <div class="user-types">
                <div class="user-card student">
                    <div class="user-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <h3>Students</h3>
                    <ul>
                        <li>Apply for attachments</li>
                        <li>Track attendance</li>
                        <li>Submit reports</li>
                        <li>Receive evaluations</li>
                        <li>Communicate with supervisors</li>
                    </ul>
                    <a href="register.php?type=student" class="btn btn-outline">Register as Student</a>
                </div>
                
                <div class="user-card supervisor">
                    <div class="user-icon">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <h3>Supervisors</h3>
                    <ul>
                        <li>Monitor student progress</li>
                        <li>Evaluate performance</li>
                        <li>Verify attendance</li>
                        <li>Provide feedback</li>
                        <li>Generate reports</li>
                    </ul>
                    <a href="register.php?type=supervisor" class="btn btn-outline">Register as Supervisor</a>
                </div>
                
                <div class="user-card admin">
                    <div class="user-icon">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <h3>Administrators</h3>
                    <ul>
                        <li>Manage all users</li>
                        <li>Assign supervisors</li>
                        <li>Approve applications</li>
                        <li>System configuration</li>
                        <li>Generate analytics</li>
                    </ul>
                    <p class="note">*Admin registration requires approval</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <div class="logo">
                        <img src="assets/images/logo.png" alt="KCA University Logo" height="40">
                        <span>CAMS</span>
                    </div>
                    <p>Comprehensive Attachment Management System<br>KCA University</p>
                    <p>Email: cams@kca.ac.ke</p>
                </div>
                
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="login.php">Login</a></li>
                        <li><a href="register.php">Register</a></li>
                        <li><a href="#about">About System</a></li>
                        <li><a href="#contact">Contact Support</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Resources</h4>
                    <ul>
                        <li><a href="#">User Guide</a></li>
                        <li><a href="#">FAQ</a></li>
                        <li><a href="#">Policy Documents</a></li>
                        <li><a href="#">Help Center</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> KCA University - CAMS. All rights reserved.</p>
                <p>Version 1.0.0</p>
            </div>
        </div>
    </footer>

    <script src="assets/js/main.js"></script>
</body>
</html>