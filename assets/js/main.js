// ============================================
// MAIN JAVASCRIPT - SISTEM INFORMASI KOST
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    initSidebar();
    initModals();
    initToast();
    initSearch();
    initDeleteConfirm();
    initScrollAnimations();
    initLandingNav();
});

// ============================================
// SIDEBAR TOGGLE
// ============================================
function initSidebar() {
    // Sidebar toggle handled by inline toggleSidebar() in sidebar.php
    // Also close sidebar when nav items are clicked on mobile
    var sidebar = document.getElementById('sidebar');
    if (sidebar) {
        sidebar.querySelectorAll('.nav-item').forEach(function(item) {
            item.addEventListener('click', function() {
                if (window.innerWidth <= 1024) {
                    sidebar.classList.remove('open');
                    var overlay = document.getElementById('sidebarOverlay');
                    if (overlay) overlay.classList.remove('open');
                }
            });
        });
    }
}
function initModals() {
    // Open modal
    document.querySelectorAll('[data-modal]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const modalId = this.getAttribute('data-modal');
            openModal(modalId);
        });
    });
    
    // Close modal
    document.querySelectorAll('.modal-close, [data-dismiss="modal"]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const modal = this.closest('.modal-overlay');
            if (modal) closeModal(modal.id);
        });
    });
    
    // Close on overlay click
    document.querySelectorAll('.modal-overlay').forEach(function(overlay) {
        overlay.addEventListener('click', function(e) {
            if (e.target === this) closeModal(this.id);
        });
    });
}

function openModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }
}

// ============================================
// TOAST NOTIFICATION
// ============================================
function initToast() {
    // Auto-show flash messages
    const flashToast = document.getElementById('flashToast');
    if (flashToast) {
        setTimeout(function() {
            flashToast.style.animation = 'toastSlideIn 0.4s ease reverse forwards';
            setTimeout(function() {
                flashToast.remove();
            }, 400);
        }, 4000);
    }
}

function showToast(type, message) {
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    
    const icons = {
        success: '✓',
        danger: '✕',
        warning: '⚠',
        info: 'ℹ'
    };
    
    const toast = document.createElement('div');
    toast.className = 'toast toast-' + type;
    toast.innerHTML = 
        '<span class="toast-icon">' + (icons[type] || 'ℹ') + '</span>' +
        '<span class="toast-message">' + message + '</span>' +
        '<button class="toast-close" onclick="this.parentElement.remove()">✕</button>';
    
    container.appendChild(toast);
    
    setTimeout(function() {
        toast.style.animation = 'toastSlideIn 0.4s ease reverse forwards';
        setTimeout(function() {
            toast.remove();
        }, 400);
    }, 4000);
}

// ============================================
// TABLE SEARCH
// ============================================
function initSearch() {
    const searchInput = document.getElementById('tableSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase();
            const table = document.querySelector('table tbody');
            if (!table) return;
            
            const rows = table.querySelectorAll('tr');
            rows.forEach(function(row) {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(query) ? '' : 'none';
            });
        });
    }
}

// ============================================
// DELETE CONFIRMATION
// ============================================
function initDeleteConfirm() {
    document.querySelectorAll('[data-delete]').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const url = this.getAttribute('data-delete');
            const name = this.getAttribute('data-name') || 'item ini';
            
            openModal('deleteModal');
            const confirmBtn = document.getElementById('confirmDelete');
            const nameSpan = document.getElementById('deleteName');
            
            if (nameSpan) nameSpan.textContent = name;
            if (confirmBtn) confirmBtn.href = url;
        });
    });
}

function confirmDelete(url) {
    window.location.href = url;
}

// ============================================
// FORMAT RUPIAH
// ============================================
function formatRupiah(input) {
    let value = input.value.replace(/\D/g, '');
    value = new Intl.NumberFormat('id-ID').format(value);
    input.value = value;
}

function unformatRupiah(value) {
    return value.replace(/\./g, '');
}

// ============================================
// LANDING PAGE - NAVBAR SCROLL
// ============================================
function initLandingNav() {
    const nav = document.querySelector('.landing-nav');
    const navToggle = document.querySelector('.nav-toggle');
    const navLinks = document.querySelector('.nav-links');
    
    if (nav) {
        window.addEventListener('scroll', function() {
            if (window.scrollY > 50) {
                nav.classList.add('scrolled');
            } else {
                nav.classList.remove('scrolled');
            }
        });
    }
    
    if (navToggle && navLinks) {
        navToggle.addEventListener('click', function() {
            navLinks.classList.toggle('active');
        });
        
        // Close nav on link click (mobile)
        navLinks.querySelectorAll('a').forEach(function(link) {
            link.addEventListener('click', function() {
                navLinks.classList.remove('active');
            });
        });
    }
}

// ============================================
// SCROLL ANIMATIONS
// ============================================
function initScrollAnimations() {
    const elements = document.querySelectorAll('.scroll-animate');
    
    if (elements.length === 0) return;
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(function(entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    });
    
    elements.forEach(function(el) {
        observer.observe(el);
    });
}

// ============================================
// EDIT MODAL - PRE-FILL FORM
// ============================================
function editItem(modalId, data) {
    const modal = document.getElementById(modalId);
    if (!modal) return;
    
    Object.keys(data).forEach(function(key) {
        const input = modal.querySelector('[name="' + key + '"]');
        if (input) {
            input.value = data[key];
        }
    });
    
    openModal(modalId);
}

// ============================================
// FILTER TABLE BY SELECT
// ============================================
function filterTable(selectElement, columnIndex) {
    const value = selectElement.value.toLowerCase();
    const table = document.querySelector('table tbody');
    if (!table) return;
    
    const rows = table.querySelectorAll('tr');
    rows.forEach(function(row) {
        const cell = row.querySelectorAll('td')[columnIndex];
        if (cell) {
            const text = cell.textContent.toLowerCase();
            if (value === '' || text.includes(value)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        }
    });
}
