// StudySpace - Custom JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Sidebar toggle for mobile
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
        });
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            if (window.innerWidth <= 991) {
                if (!sidebar.contains(event.target) && !sidebarToggle.contains(event.target)) {
                    sidebar.classList.remove('active');
                }
            }
        });
    }
    
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert:not(.alert-static)');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
    
    // Form validation feedback
    const forms = document.querySelectorAll('form[data-validate]');
    forms.forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
    
    // Character counter for textarea
    const textareas = document.querySelectorAll('textarea[maxlength]');
    textareas.forEach(function(textarea) {
        const maxLength = textarea.getAttribute('maxlength');
        const counter = document.createElement('small');
        counter.className = 'text-muted d-block mt-1';
        textarea.parentNode.appendChild(counter);
        
        function updateCounter() {
            const currentLength = textarea.value.length;
            counter.textContent = currentLength + ' / ' + maxLength + ' characters';
        }
        
        textarea.addEventListener('input', updateCounter);
        updateCounter();
    });
    
    // Confirm logout
    const logoutForms = document.querySelectorAll('form[action*="logout.php"]');
    logoutForms.forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!confirm('Are you sure you want to logout?')) {
                event.preventDefault();
            }
        });
    });
    
    // Password strength indicator (optional enhancement)
    const passwordInput = document.getElementById('password');
    if (passwordInput && passwordInput.name === 'new_password') {
        const strengthIndicator = document.createElement('div');
        strengthIndicator.className = 'password-strength mt-2';
        passwordInput.parentNode.appendChild(strengthIndicator);
        
        passwordInput.addEventListener('input', function() {
            const password = passwordInput.value;
            let strength = 0;
            
            if (password.length >= 8) strength++;
            if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;
            
            const strengthTexts = ['', 'Weak', 'Fair', 'Good', 'Strong'];
            const strengthColors = ['', 'danger', 'warning', 'info', 'success'];
            
            if (password.length > 0) {
                strengthIndicator.innerHTML = '<small class="text-' + strengthColors[strength] + '">Password Strength: ' + strengthTexts[strength] + '</small>';
            } else {
                strengthIndicator.innerHTML = '';
            }
        });
    }
    
    // Smooth scroll to top
    const scrollTopBtn = document.createElement('button');
    scrollTopBtn.innerHTML = '<i class="bi bi-arrow-up"></i>';
    scrollTopBtn.className = 'btn btn-primary scroll-top-btn';
    scrollTopBtn.style.cssText = 'position: fixed; bottom: 2rem; right: 2rem; display: none; z-index: 1000; border-radius: 50%; width: 50px; height: 50px;';
    document.body.appendChild(scrollTopBtn);
    
    window.addEventListener('scroll', function() {
        if (window.pageYOffset > 300) {
            scrollTopBtn.style.display = 'block';
        } else {
            scrollTopBtn.style.display = 'none';
        }
    });
    
    scrollTopBtn.addEventListener('click', function() {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
});

    
    // Live date and time update with server time awareness
    function updateDateTime() {
        const dateElements = document.querySelectorAll('.live-date');
        const timeElements = document.querySelectorAll('.live-time');
        
        // Use client's system date/time
        const now = new Date();
        
        // Format date: Saturday, December 20, 2026
        const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        const dateString = now.toLocaleDateString('en-US', dateOptions);
        
        // Format time: 12:34:56 AM
        const timeOptions = { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true };
        const timeString = now.toLocaleTimeString('en-US', timeOptions);
        
        dateElements.forEach(el => {
            if (el.textContent !== dateString) {
                el.textContent = dateString;
            }
        });
        timeElements.forEach(el => {
            if (el.textContent !== timeString) {
                el.textContent = timeString;
            }
        });
    }
    
    // Update immediately and then every second
    if (document.querySelector('.live-date') || document.querySelector('.live-time')) {
        updateDateTime();
        setInterval(updateDateTime, 1000);
    }
});
