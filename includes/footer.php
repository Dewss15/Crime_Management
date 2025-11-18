    </main>
    
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3><i class="fas fa-shield-alt"></i> CrimeDB</h3>
                    <p>Modern Crime Management System for efficient law enforcement operations.</p>
                </div>
                
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="/Crime_Management/dashboard.php">Dashboard</a></li>
                        <li><a href="/Crime_Management/pages/feedback.php">Feedback</a></li>
                        <li><a href="/Crime_Management/index.php">Home</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Contact</h4>
                    <ul>
                        <li><i class="fas fa-phone"></i> Emergency: 911</li>
                        <li><i class="fas fa-envelope"></i> info@crimedb.com</li>
                        <li><i class="fas fa-map-marker-alt"></i> Police Headquarters</li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Crime Management System. All rights reserved.</p>
                <p>Built with ❤️ for DBMS Mini Project</p>
            </div>
        </div>
    </footer>
    
    <script src="/Crime_Management/assets/js/main.js"></script>
    <?php if (isset($include_charts) && $include_charts): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="/Crime_Management/assets/js/dashboard.js"></script>
    <?php endif; ?>
</body>
</html>
