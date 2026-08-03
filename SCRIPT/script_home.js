// === Toggle Sidebar (รองรับทั้งปุ่มใน sidebar และปุ่มบน topbar) ===
function toggleSidebar() {
  // 👉 ถ้าเป็นมือถือ ให้ไปใช้ mobile overlay แทนการย่อเหลือไอคอน
  if (window.innerWidth <= 767) {
    toggleMobileSidebar();
    return;
  }

  const container = document.getElementById('appContainer');
  container.classList.toggle('sidebar-collapsed');
  const isCollapsed = container.classList.contains('sidebar-collapsed');

  // อัปเดตไอคอนทุกปุ่มที่ใช้ toggle
  document.querySelectorAll('.sidebar-toggle i, .topbar-toggle i').forEach(el => {
    el.className = 'fas fa-bars';
  });

  // ✅ เก็บสถานะไว้เฉพาะเดสก์ท็อป (บันทึกค่า ไม่ใช่อ่าน)
  if (typeof Storage !== 'undefined' && window.innerWidth > 767) {
    localStorage.setItem('sidebarCollapsed', isCollapsed ? 'true' : 'false');
  }
}

// === Enhanced Mobile Sidebar Management ===
function toggleMobileSidebar() {
  const sidebar = document.getElementById('desktopSidebar');
  const overlay = document.getElementById('mobileOverlay');
  
  if (sidebar && overlay) {
    const isOpen = sidebar.classList.contains('mobile-show');
    
    if (isOpen) {
      closeMobileSidebar();
    } else {
      openMobileSidebar();
    }
  }
}

function openMobileSidebar() {
  const sidebar = document.getElementById('desktopSidebar');
  const overlay = document.getElementById('mobileOverlay');
  const menuButton = document.querySelector('.mobile-menu-btn');
  
  if (sidebar && overlay) {
    sidebar.classList.add('mobile-show');
    overlay.classList.add('show');
    
    // Update ARIA state
    if (menuButton) {
      menuButton.setAttribute('aria-expanded', 'true');
      menuButton.setAttribute('aria-label', 'ปิดเมนูหลัก');
    }
    
    // Prevent body scroll on mobile - better method
    document.body.classList.add('mobile-sidebar-open');
    
    // Add slight haptic feedback if available
    if (navigator.vibrate) {
      navigator.vibrate(10);
    }
  }
}

function closeMobileSidebar() {
  const sidebar = document.getElementById('desktopSidebar');
  const overlay = document.getElementById('mobileOverlay');
  const menuButton = document.querySelector('.mobile-menu-btn');
  
  if (sidebar && overlay) {
    sidebar.classList.remove('mobile-show');
    overlay.classList.remove('show');
    
    // Update ARIA state
    if (menuButton) {
      menuButton.setAttribute('aria-expanded', 'false');
      menuButton.setAttribute('aria-label', 'เปิดเมนูหลัก');
    }
    
    // Restore body scroll
    document.body.classList.remove('mobile-sidebar-open');
  }
}

// === Restore จาก localStorage + เซ็ตไอคอนเริ่มต้น ===
document.addEventListener('DOMContentLoaded', function() {
  const container = document.getElementById('appContainer');
  
  // ✅ Restore sidebar state from localStorage (เฉพาะเดสก์ท็อป)
  if (typeof(Storage) !== "undefined" && window.innerWidth > 767) {
    const collapsed = localStorage.getItem('sidebarCollapsed') === 'true';
    if (collapsed && container) {
      container.classList.add('sidebar-collapsed');
    }
  } else {
    // กันค้างในมือถือ
    if (container) container.classList.remove('sidebar-collapsed');
  }

  // ให้ทั้งสองปุ่มเป็นไอคอน 3 ขีดเสมอ
  document.querySelectorAll('.sidebar-toggle i, .topbar-toggle i').forEach(el => {
    el.className = 'fas fa-bars';
  });

  // Add fade-in animation to stats cards
  const statCards = document.querySelectorAll('.stat-card');
  statCards.forEach((card, index) => {
    setTimeout(() => {
      card.classList.add('fade-in');
    }, index * 100);
  });

  // Auto-focus search input (only if not on mobile)
  if (window.innerWidth > 768) {
    const searchInput = document.querySelector('input[name="search"]');
    if (searchInput && !searchInput.value) {
      searchInput.focus();
    }
  }

  // Handle window resize
  window.addEventListener('resize', handleWindowResize);

  // Close mobile sidebar when clicking overlay
  document.getElementById('mobileOverlay')?.addEventListener('click', closeMobileSidebar);

  // Close mobile sidebar when clicking outside
  document.addEventListener('click', function(e) {
    const sidebar = document.getElementById('desktopSidebar');
    const overlay = document.getElementById('mobileOverlay');
    const menuBtn = document.querySelector('.mobile-menu-btn');
    
    if (window.innerWidth <= 767 && 
        sidebar && overlay && menuBtn &&
        !sidebar.contains(e.target) && 
        !menuBtn.contains(e.target) && 
        sidebar.classList.contains('mobile-show')) {
      closeMobileSidebar();
    }
  });

  // Initialize responsive behavior
  handleWindowResize();
});

// === Handle Window Resize ===
function handleWindowResize() {
  const sidebar = document.getElementById('desktopSidebar');
  const overlay = document.getElementById('mobileOverlay');
  const container = document.getElementById('appContainer');

  if (window.innerWidth > 767) {
    // เดสก์ท็อป: เคลียร์สถานะมือถือ
    if (sidebar) sidebar.classList.remove('mobile-show');
    if (overlay) overlay.classList.remove('show');
    document.body.classList.remove('mobile-sidebar-open');
    const menuButton = document.querySelector('.mobile-menu-btn');
    if (menuButton) {
      menuButton.setAttribute('aria-expanded', 'false');
      menuButton.setAttribute('aria-label', 'เปิดเมนูหลัก');
    }
  } else {
    // มือถือ: ไม่ให้ค้างในโหมดย่อเหลือไอคอน
    if (container) container.classList.remove('sidebar-collapsed');
  }

  // Update table view based on screen size
  updateTableView();
  
  // Show/hide mobile menu button
  updateMobileButtonVisibility();
}

// === Update Mobile Button Visibility ===
function updateMobileButtonVisibility() {
  const mobileButton = document.querySelector('.mobile-menu-btn');
  if (mobileButton) {
    if (window.innerWidth <= 767) {
      mobileButton.style.display = 'flex';
    } else {
      mobileButton.style.display = 'none';
    }
  }
}

// === Update Table View ===
function updateTableView() {
  const desktopTable = document.querySelector('.data-table');
  const mobileCardView = document.querySelector('.mobile-card-view');
  
  if (desktopTable && mobileCardView) {
    if (window.innerWidth <= 767) {
      // Mobile/Tablet Portrait - show card view
      desktopTable.style.display = 'none';
      mobileCardView.style.display = 'block';
      
      // Force display for mobile
      if (desktopTable.parentElement) desktopTable.parentElement.style.display = 'none';
      mobileCardView.style.display = 'block';
    } else {
      // Desktop/Tablet Landscape - show table
      desktopTable.style.display = 'table';
      mobileCardView.style.display = 'none';
      
      // Show table container
      if (desktopTable.parentElement) desktopTable.parentElement.style.display = 'block';
    }
  }
}

// === Dropdown toggle functionality ===
function toggleDropdown(dropdownId, button) {
  const dropdown = document.getElementById(dropdownId);
  const chevron = button.querySelector('.chevron');
  
  if (dropdown && chevron) {
    if (dropdown.classList.contains('show')) {
      dropdown.classList.remove('show');
      chevron.classList.remove('rotate');
    } else {
      dropdown.classList.add('show');
      chevron.classList.add('rotate');
    }
  }
}

// === Notification toggle functionality ===
function toggleNotification() {
  const dropdown = document.getElementById('notificationDropdown');
  if (dropdown) {
    dropdown.classList.toggle('hidden');
  }
}

// === Close notification dropdown when clicking outside ===
document.addEventListener('click', function(event) {
  const dropdown = document.getElementById('notificationDropdown');
  const button = event.target.closest('.notification-btn');
  
  if (!button && dropdown && !dropdown.contains(event.target)) {
    dropdown.classList.add('hidden');
  }
});

// === Add loading state to buttons ===
document.querySelectorAll('form').forEach(form => {
  form.addEventListener('submit', function() {
    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) {
      const originalText = submitBtn.innerHTML;
      submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>กำลังค้นหา...';
      submitBtn.disabled = true;
      
      // Re-enable button after 3 seconds (in case form doesn't redirect)
      setTimeout(() => {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
      }, 3000);
    }
  });
});

// === Touch/Swipe Support for Mobile Sidebar ===
let touchStartX = 0;
let touchEndX = 0;
let touchStartY = 0;
let touchEndY = 0;
let isSwiping = false;
let touchStartTime = 0;

document.addEventListener('touchstart', function(e) {
  // Only handle touches on mobile
  if (window.innerWidth > 767) return;
  
  touchStartX = e.changedTouches[0].clientX; // Use clientX instead of screenX
  touchStartY = e.changedTouches[0].clientY;
  touchStartTime = Date.now();
  isSwiping = false;
}, { passive: true });

document.addEventListener('touchmove', function(e) {
  // Only handle touches on mobile
  if (window.innerWidth > 767) return;
  
  const currentX = e.changedTouches[0].clientX;
  const currentY = e.changedTouches[0].clientY;
  
  // Calculate distances
  const deltaX = Math.abs(currentX - touchStartX);
  const deltaY = Math.abs(currentY - touchStartY);
  
  // Determine if this is a horizontal swipe (more horizontal than vertical movement)
  if (deltaX > deltaY && deltaX > 10) {
    isSwiping = true;
    
    // Prevent default scroll behavior only for horizontal swipes
    const sidebar = document.getElementById('desktopSidebar');
    if (sidebar) {
      // Only prevent default if:
      // 1. Swiping from left edge to open sidebar, OR
      // 2. Sidebar is open and swiping left to close it
      if ((touchStartX < 50 && currentX > touchStartX) || 
          (sidebar.classList.contains('mobile-show') && currentX < touchStartX)) {
        e.preventDefault();
      }
    }
  }
}, { passive: false });

document.addEventListener('touchend', function(e) {
  // Only handle touches on mobile
  if (window.innerWidth > 767) return;
  
  touchEndX = e.changedTouches[0].clientX;
  touchEndY = e.changedTouches[0].clientY;
  
  // Only handle swipe if it was actually a swipe gesture
  if (isSwiping) {
    handleSwipeGesture();
  }
  
  // Reset
  isSwiping = false;
}, { passive: true });

function handleSwipeGesture() {
  const sidebar = document.getElementById('desktopSidebar');
  const overlay = document.getElementById('mobileOverlay');
  
  if (!sidebar || !overlay) return;
  
  const swipeDistance = touchEndX - touchStartX;
  const swipeTime = Date.now() - touchStartTime;
  const minSwipeDistance = 50;
  const maxSwipeTime = 300; // Maximum time for a valid swipe (ms)
  
  // Calculate vertical distance to ensure it's primarily horizontal swipe
  const verticalDistance = Math.abs(touchEndY - touchStartY);
  const horizontalDistance = Math.abs(swipeDistance);
  
  // Only proceed if this is primarily a horizontal swipe
  if (horizontalDistance < minSwipeDistance || verticalDistance > horizontalDistance) {
    return;
  }
  
  // Only proceed if swipe was fast enough
  if (swipeTime > maxSwipeTime) {
    return;
  }
  
  // Swipe right to open sidebar (from left edge only)
  if (swipeDistance > minSwipeDistance && touchStartX < 50 && !sidebar.classList.contains('mobile-show')) {
    openMobileSidebar();
  }
  
  // Swipe left to close sidebar (only if sidebar is open)
  else if (swipeDistance < -minSwipeDistance && sidebar.classList.contains('mobile-show')) {
    closeMobileSidebar();
  }
}

// === Keyboard Navigation Support ===
document.addEventListener('keydown', function(e) {
  const sidebar = document.getElementById('desktopSidebar');
  
  // Close mobile sidebar with Escape key
  if (e.key === 'Escape' && window.innerWidth <= 767 && sidebar && sidebar.classList.contains('mobile-show')) {
    e.preventDefault();
    closeMobileSidebar();
  }
  
  // Toggle sidebar with Ctrl/Cmd + B
  if ((e.ctrlKey || e.metaKey) && e.key === 'b') {
    e.preventDefault();
    if (window.innerWidth > 767) {
      toggleSidebar();
    } else {
      toggleMobileSidebar();
    }
  }
});

// === Optimize Performance on Scroll ===
let ticking = false;

function updateOnScroll() {
  // Add any scroll-based functionality here
  // For example, changing header appearance
  const header = document.querySelector('.main-header');
  if (header) {
    if (window.scrollY > 50) {
      header.style.backdropFilter = 'blur(20px)';
      header.style.borderBottom = '1px solid var(--border-color)';
    } else {
      header.style.backdropFilter = 'blur(10px)';
    }
  }
  ticking = false;
}

document.addEventListener('scroll', function() {
  if (!ticking) {
    requestAnimationFrame(updateOnScroll);
    ticking = true;
  }
});

// === Enhanced Search Functionality ===
function enhanceSearchInput() {
  const searchInput = document.querySelector('input[name="search"]');
  if (searchInput) {
    let searchTimer;
    
    // Add real-time search suggestions (if needed)
    searchInput.addEventListener('input', function() {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => {
        // Add live search functionality here if needed
        console.log('Search query:', this.value);
      }, 300);
    });
    
    // Clear search on Escape
    searchInput.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        this.value = '';
        this.blur();
      }
    });
  }
}

// Initialize enhanced search
document.addEventListener('DOMContentLoaded', enhanceSearchInput);

// === Accessibility Enhancements ===
document.addEventListener('DOMContentLoaded', function() {
  // Add ARIA labels for better screen reader support
  const menuButton = document.querySelector('.mobile-menu-btn');
  if (menuButton) {
    menuButton.setAttribute('aria-label', 'เปิดเมนูหลัก');
    menuButton.setAttribute('aria-expanded', 'false');
  }
  
  const sidebar = document.getElementById('desktopSidebar');
  if (sidebar) {
    sidebar.setAttribute('aria-label', 'เมนูหลัก');
  }
  
  // Handle focus management for mobile sidebar
  const sidebarLinks = sidebar ? sidebar.querySelectorAll('a, button') : [];
  
  // Trap focus in mobile sidebar when open
  document.addEventListener('keydown', function(e) {
    if (window.innerWidth <= 767 && sidebar && sidebar.classList.contains('mobile-show') && e.key === 'Tab') {
      const focusableElements = Array.from(sidebarLinks).filter(el => {
        return !el.hasAttribute('disabled') && 
               el.offsetParent !== null && 
               getComputedStyle(el).visibility !== 'hidden';
      });
      
      if (focusableElements.length > 0) {
        const firstElement = focusableElements[0];
        const lastElement = focusableElements[focusableElements.length - 1];
        
        if (e.shiftKey && document.activeElement === firstElement) {
          e.preventDefault();
          lastElement.focus();
        } else if (!e.shiftKey && document.activeElement === lastElement) {
          e.preventDefault();
          firstElement.focus();
        }
      }
    }
  });
});

// === Error Handling ===
window.addEventListener('error', function(e) {
  console.error('JavaScript error:', e.error);
  // You can add error reporting here if needed
});

// === Performance Monitoring (Development) ===
if (typeof performance !== 'undefined' && performance.mark) {
  document.addEventListener('DOMContentLoaded', function() {
    performance.mark('app-ready');
    console.log('App initialization completed');
  });
}
