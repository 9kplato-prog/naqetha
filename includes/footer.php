        </main> <!-- Closing main content -->
        
        <!-- Footer -->
        <footer class="footer mt-5" style="background-color: var(--dark-color); color: white; padding: 60px 0 30px;">
            <div class="container">
                <div class="row">
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="footer-logo">
                            <h2 style="color: white; margin-bottom: 20px;">نقطها</h2>
                            <p>منصة مهام وتقييمات ذكية تربط بين الأعضاء وأصحاب المطاعم لتحسين تجربة الطعام في المملكة.</p>
                        </div>
                    </div>
                    
                    <div class="col-lg-2 col-md-6 mb-4">
                        <div class="footer-links">
                            <h4 style="color: white; margin-bottom: 20px;">روابط سريعة</h4>
                            <ul class="list-unstyled">
                                <li class="mb-2"><a href="index.php?page=landing" style="color: #ddd;">الرئيسية</a></li>
                                <li class="mb-2"><a href="index.php?page=restaurants" style="color: #ddd;">المطاعم</a></li>
                                <li class="mb-2"><a href="#" style="color: #ddd;">كيف تعمل</a></li>
                                <li class="mb-2"><a href="#" style="color: #ddd;">الأسئلة الشائعة</a></li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-md-6 mb-4">
                        <div class="footer-links">
                            <h4 style="color: white; margin-bottom: 20px;">المطاعم</h4>
                            <ul class="list-unstyled">
                                <li class="mb-2"><a href="#" style="color: #ddd;">انضم كمطعم</a></li>
                                <li class="mb-2"><a href="#" style="color: #ddd;">مميزات المطاعم</a></li>
                                <li class="mb-2"><a href="#" style="color: #ddd;">خطط الأسعار</a></li>
                                <li class="mb-2"><a href="#" style="color: #ddd;">شروط المطاعم</a></li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-md-6 mb-4">
                        <div class="footer-contact">
                            <h4 style="color: white; margin-bottom: 20px;">تواصل معنا</h4>
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="fas fa-envelope me-2"></i> info@nuqtaha.com</li>
                                <li class="mb-2"><i class="fas fa-phone me-2"></i> 966500000000</li>
                                <li class="mb-2"><i class="fas fa-map-marker-alt me-2"></i> المملكة العربية السعودية</li>
                            </ul>
                            <div class="social-links mt-3">
                                <a href="#" class="me-3" style="color: white;"><i class="fab fa-twitter"></i></a>
                                <a href="#" class="me-3" style="color: white;"><i class="fab fa-instagram"></i></a>
                                <a href="#" class="me-3" style="color: white;"><i class="fab fa-snapchat"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="copyright text-center mt-4 pt-4" style="border-top: 1px solid rgba(255,255,255,0.1); color: #aaa;">
                    <p>&copy; 2024 جميع الحقوق محفوظة - منصة نقطها</p>
                </div>
            </div>
        </footer>
        
        <!-- Bootstrap JS -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
        
        <!-- Custom JS -->
        <script src="assets/js/main.js"></script>
        
        <!-- Page-specific JS -->
        <script>
        // Sidebar toggle
        $(document).ready(function() {
            // Sidebar toggle
            $('#sidebarToggle').click(function() {
                $('#mainSidebar').toggleClass('sidebar-open');
                $('#sidebarOverlay').fadeToggle();
                $('body').toggleClass('sidebar-open');
            });
            
            // Close sidebar when clicking overlay
            $('#sidebarOverlay').click(function() {
                $('#mainSidebar').removeClass('sidebar-open');
                $(this).fadeOut();
                $('body').removeClass('sidebar-open');
            });
            
            // Close sidebar when clicking outside on mobile
            $(document).on('click', function(event) {
                if ($(window).width() <= 768) {
                    if (!$(event.target).closest('#mainSidebar').length && 
                        !$(event.target).closest('#sidebarToggle').length && 
                        $('#mainSidebar').hasClass('sidebar-open')) {
                        $('#mainSidebar').removeClass('sidebar-open');
                        $('#sidebarOverlay').fadeOut();
                        $('body').removeClass('sidebar-open');
                    }
                }
            });
            
            // Update dark mode toggle based on current state
            function updateDarkModeToggle() {
                const isDark = $('body').hasClass('dark-mode');
                const icon = $('#mainSidebar .fa-moon, #mainSidebar .fa-sun');
                const toggleKnob = $('.toggle-knob');
                
                if (isDark) {
                    icon.removeClass('fa-moon').addClass('fa-sun');
                    toggleKnob.css('transform', 'translateX(20px)');
                } else {
                    icon.removeClass('fa-sun').addClass('fa-moon');
                    toggleKnob.css('transform', 'translateX(0)');
                }
            }
            
            // Initial update
            updateDarkModeToggle();
            
            // Theme toggle
            window.toggleDarkMode = function() {
                $('body').toggleClass('dark-mode');
                const isDark = $('body').hasClass('dark-mode');
                localStorage.setItem('darkMode', isDark);
                
                // Save to database if logged in
                if (typeof userId !== 'undefined') {
                    $.ajax({
                        url: 'api/settings.php',
                        method: 'POST',
                        data: JSON.stringify({
                            action: 'update_theme',
                            dark_mode: isDark ? 1 : 0,
                            user_id: userId
                        }),
                        contentType: 'application/json',
                        success: function(response) {
                            console.log('Theme saved');
                        }
                    });
                }
                
                updateDarkModeToggle();
            };
            
            // Menu item active state
            const currentPage = '<?php echo $_GET["page"] ?? "landing"; ?>';
            $('.menu-item').each(function() {
                const href = $(this).attr('href');
                if (href && href.includes(currentPage)) {
                    $(this).addClass('active');
                }
            });
            
            // Initialize tooltips
            $('[data-bs-toggle="tooltip"]').tooltip();
            
            // Auto-hide alerts after 5 seconds
            setTimeout(function() {
                $('.alert:not(.alert-permanent)').fadeTo(500, 0).slideUp(500, function() {
                    $(this).remove();
                });
            }, 5000);
        });
        
        // Global variables
        const userId = <?php echo $_SESSION['user_id'] ?? 'null'; ?>;
        const userRole = '<?php echo $_SESSION["role"] ?? ""; ?>';
        const siteUrl = '<?php echo "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']); ?>';
        </script>
        
        <!-- Display notifications -->
        <?php if (isset($_SESSION['notification'])): ?>
        <script>
        $(document).ready(function() {
            const notification = <?php echo json_encode($_SESSION['notification']); ?>;
            showNotification(notification.message, notification.type);
        });
        </script>
        <?php 
        unset($_SESSION['notification']);
        endif; 
        ?>
        
        <!-- Google Analytics (optional) -->
        <!--
        <script async src="https://www.googletagmanager.com/gtag/js?id=UA-XXXXXXXXX-X"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', 'UA-XXXXXXXXX-X');
        </script>
        -->
    </body>
</html>