// Main JavaScript file
document.addEventListener('DOMContentLoaded', function () {
    // Initialize tooltips
    initTooltips();

    // Initialize confirm dialogs
    initConfirmDialogs();

    // Initialize file uploads
    initFileUploads();
});

function initTooltips() {
    const tooltips = document.querySelectorAll('[data-tooltip]');
    tooltips.forEach(element => {
        element.addEventListener('mouseenter', function () {
            const tooltip = document.createElement('div');
            tooltip.className = 'tooltip';
            tooltip.textContent = this.getAttribute('data-tooltip');
            document.body.appendChild(tooltip);

            const rect = this.getBoundingClientRect();
            tooltip.style.top = (rect.top - tooltip.offsetHeight - 5) + 'px';
            tooltip.style.left = (rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2)) + 'px';
        });

        element.addEventListener('mouseleave', function () {
            const tooltip = document.querySelector('.tooltip');
            if (tooltip) {
                tooltip.remove();
            }
        });
    });
}

function initConfirmDialogs() {
    const confirmButtons = document.querySelectorAll('[data-confirm]');
    confirmButtons.forEach(button => {
        button.addEventListener('click', function (e) {
            const message = this.getAttribute('data-confirm');
            if (!confirm(message)) {
                e.preventDefault();
                return false;
            }
        });
    });
}

function initFileUploads() {
    const fileInputs = document.querySelectorAll('input[type="file"]');
    fileInputs.forEach(input => {
        input.addEventListener('change', function () {
            const fileName = this.files[0]?.name;
            const label = this.nextElementSibling;
            if (label && fileName) {
                label.textContent = fileName;
            }
        });
    });
}

function showAlert(message, type = 'info') {
    const alert = document.createElement('div');
    alert.className = `alert alert-${type}`;
    alert.textContent = message;

    const container = document.querySelector('.main-content') || document.body;
    container.insertBefore(alert, container.firstChild);

    setTimeout(() => {
        alert.remove();
    }, 5000);
}

function showLoader() {
    const loader = document.createElement('div');
    loader.id = 'loader';
    loader.innerHTML = '<div class="spinner"></div>';
    document.body.appendChild(loader);
}

function hideLoader() {
    const loader = document.getElementById('loader');
    if (loader) {
        loader.remove();
    }
}

// Sidebar collapse toggle (desktop) + mobile overlay
(function () {
    var STORAGE_KEY = 'sidebar_collapsed';

    function init() {
        var sidebarBtn = document.getElementById('sidebar-toggle');
        var layout = document.querySelector('.dashboard-layout');
        var sidebar = document.querySelector('.sidebar');

        // Inject overlay element once
        var overlay = document.getElementById('sidebar-overlay');
        if (!overlay && sidebar) {
            overlay = document.createElement('div');
            overlay.id = 'sidebar-overlay';
            overlay.className = 'sidebar-overlay';
            document.body.appendChild(overlay);
        }

        // ── Desktop sidebar collapse ──
        if (sidebarBtn && layout) {
            if (localStorage.getItem(STORAGE_KEY) === '1') {
                layout.classList.add('sidebar-collapsed');
            }

            sidebarBtn.addEventListener('click', function () {
                var isMobile = window.innerWidth <= 1024;

                if (isMobile && sidebar) {
                    var open = sidebar.classList.toggle('mobile-open');
                    if (overlay) overlay.classList.toggle('active', open);
                } else {
                    layout.classList.toggle('sidebar-collapsed');
                    var collapsed = layout.classList.contains('sidebar-collapsed');
                    localStorage.setItem(STORAGE_KEY, collapsed ? '1' : '0');
                }
            });
        }

        // Close mobile sidebar on overlay click
        if (overlay) {
            overlay.addEventListener('click', function () {
                if (sidebar) sidebar.classList.remove('mobile-open');
                overlay.classList.remove('active');
            });
        }

        // Close mobile sidebar on resize to desktop
        window.addEventListener('resize', function () {
            if (window.innerWidth > 1024 && sidebar) {
                sidebar.classList.remove('mobile-open');
                if (overlay) overlay.classList.remove('active');
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
