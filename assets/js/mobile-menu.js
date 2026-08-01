// Mobile Menu and Sidebar Toggle
document.addEventListener('DOMContentLoaded', function () {
    // Create mobile sidebar toggle button if it doesn't exist
    if (window.innerWidth <= 1024 && document.querySelector('.sidebar')) {
        createSidebarToggle();
    }

    // Handle window resize
    let resizeTimer;
    window.addEventListener('resize', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function () {
            if (window.innerWidth <= 1024 && document.querySelector('.sidebar')) {
                if (!document.querySelector('.sidebar-toggle')) {
                    createSidebarToggle();
                }
            } else {
                const toggle = document.querySelector('.sidebar-toggle');
                const overlay = document.querySelector('.sidebar-overlay');
                if (toggle) toggle.remove();
                if (overlay) overlay.remove();

                const sidebar = document.querySelector('.sidebar');
                if (sidebar) sidebar.classList.remove('active');
            }
        }, 250);
    });
});

function createSidebarToggle() {
    // Check if toggle already exists
    if (document.querySelector('.sidebar-toggle')) return;

    // Create toggle button
    const toggleBtn = document.createElement('button');
    toggleBtn.className = 'sidebar-toggle';
    toggleBtn.innerHTML = '☰';
    toggleBtn.setAttribute('aria-label', 'Toggle Sidebar');
    document.body.appendChild(toggleBtn);

    // Create overlay
    const overlay = document.createElement('div');
    overlay.className = 'sidebar-overlay';
    document.body.appendChild(overlay);

    const sidebar = document.querySelector('.sidebar');

    // Toggle sidebar on button click
    toggleBtn.addEventListener('click', function () {
        sidebar.classList.toggle('active');
        overlay.classList.toggle('active');
        toggleBtn.innerHTML = sidebar.classList.contains('active') ? '✕' : '☰';
    });

    // Close sidebar on overlay click
    overlay.addEventListener('click', function () {
        sidebar.classList.remove('active');
        overlay.classList.remove('active');
        toggleBtn.innerHTML = '☰';
    });

    // Close sidebar on menu item click (mobile)
    const menuLinks = sidebar.querySelectorAll('.sidebar-menu a');
    menuLinks.forEach(link => {
        link.addEventListener('click', function () {
            if (window.innerWidth <= 1024) {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
                toggleBtn.innerHTML = '☰';
            }
        });
    });
}

// Smooth scroll for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        const href = this.getAttribute('href');
        if (href !== '#' && document.querySelector(href)) {
            e.preventDefault();
            document.querySelector(href).scrollIntoView({
                behavior: 'smooth'
            });
        }
    });
});

// Auto-hide alerts after 5 seconds
document.querySelectorAll('.alert').forEach(alert => {
    setTimeout(() => {
        alert.style.animation = 'slideUp 0.3s ease-out forwards';
        setTimeout(() => alert.remove(), 300);
    }, 5000);
});

// Add animation for slideUp
const style = document.createElement('style');
style.textContent = `
    @keyframes slideUp {
        from {
            opacity: 1;
            transform: translateY(0);
        }
        to {
            opacity: 0;
            transform: translateY(-10px);
        }
    }
`;
document.head.appendChild(style);
