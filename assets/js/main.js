// Theme Management
function toggleDarkMode() {
    const body = document.body;
    const isDark = body.classList.toggle('dark-mode');
    localStorage.setItem('darkMode', isDark);
    
    // Update toggle button
    const toggleBtn = document.getElementById('themeToggle');
    if (toggleBtn) {
        const icon = toggleBtn.querySelector('i');
        const text = toggleBtn.querySelector('span');
        if (isDark) {
            icon.className = 'fas fa-sun';
            text.textContent = 'الوضع النهاري';
        } else {
            icon.className = 'fas fa-moon';
            text.textContent = 'الوضع الليلي';
        }
    }
    
    // Save to database if logged in
    if (typeof userId !== 'undefined') {
        fetch('/nuqtaha/api/settings.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'update_theme',
                dark_mode: isDark ? 1 : 0,
                user_id: userId
            })
        });
    }
}

// Load theme preference
document.addEventListener('DOMContentLoaded', function() {
    // Check local storage
    const savedTheme = localStorage.getItem('darkMode');
    if (savedTheme === 'true') {
        document.body.classList.add('dark-mode');
        const toggleBtn = document.getElementById('themeToggle');
        if (toggleBtn) {
            toggleBtn.querySelector('i').className = 'fas fa-sun';
            toggleBtn.querySelector('span').textContent = 'الوضع النهاري';
        }
    }
    
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});

// AJAX Helper Functions
async function fetchData(url, data = {}) {
    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        });
        return await response.json();
    } catch (error) {
        console.error('Error:', error);
        showNotification('حدث خطأ في الاتصال', 'error');
        return { success: false, message: 'خطأ في الاتصال' };
    }
}

// Notification System
function showNotification(message, type = 'info', duration = 3000) {
    // Remove existing notifications
    const existing = document.querySelector('.custom-notification');
    if (existing) existing.remove();
    
    // Create notification
    const notification = document.createElement('div');
    notification.className = `custom-notification alert alert-${type} alert-dismissible fade show`;
    notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>
    `;
    
    // Style notification
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        left: 20px;
        z-index: 9999;
        min-width: 300px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    `;
    
    document.body.appendChild(notification);
    
    // Auto remove
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, duration);
}

// Form Validation
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return false;
    
    const inputs = form.querySelectorAll('[required]');
    let isValid = true;
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.classList.add('is-invalid');
            isValid = false;
        } else {
            input.classList.remove('is-invalid');
        }
        
        // Email validation
        if (input.type === 'email' && input.value) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(input.value)) {
                input.classList.add('is-invalid');
                isValid = false;
            }
        }
        
        // Password strength
        if (input.type === 'password' && input.value.length < 8) {
            input.classList.add('is-invalid');
            isValid = false;
        }
    });
    
    return isValid;
}

// Rating System
function initializeRatingStars(containerId) {
    const container = document.getElementById(containerId);
    if (!container) return;
    
    const stars = container.querySelectorAll('.star');
    stars.forEach((star, index) => {
        star.addEventListener('click', () => {
            // Set all stars up to clicked star as active
            stars.forEach((s, i) => {
                if (i <= index) {
                    s.classList.add('active');
                    s.classList.remove('inactive');
                } else {
                    s.classList.remove('active');
                    s.classList.add('inactive');
                }
            });
            
            // Update hidden input value
            const ratingInput = container.querySelector('input[name="rating"]');
            if (ratingInput) {
                ratingInput.value = index + 1;
            }
        });
    });
}

// Restaurant Filtering
function filterRestaurants() {
    const city = document.getElementById('cityFilter').value;
    const category = document.getElementById('categoryFilter').value;
    const rating = document.getElementById('ratingFilter').value;
    
    const restaurants = document.querySelectorAll('.restaurant-card');
    restaurants.forEach(restaurant => {
        let show = true;
        
        // Filter by city
        if (city && restaurant.dataset.city !== city) {
            show = false;
        }
        
        // Filter by category
        if (category && restaurant.dataset.category !== category) {
            show = false;
        }
        
        // Filter by rating
        if (rating && parseFloat(restaurant.dataset.rating) < parseFloat(rating)) {
            show = false;
        }
        
        restaurant.style.display = show ? 'block' : 'none';
    });
}

// Points Calculator
function calculatePoints(amount) {
    const rate = 10; // 10 points = 1 SAR
    return Math.floor(amount * rate);
}

// Update points display
function updatePointsDisplay(points) {
    const elements = document.querySelectorAll('.user-points');
    elements.forEach(el => {
        el.textContent = points.toLocaleString() + ' نقطة';
    });
}

// Image Upload Preview
function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    const file = input.files[0];
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        }
        reader.readAsDataURL(file);
    }
}

// Auto Save Form Data
function setupAutoSave(formId, saveUrl) {
    const form = document.getElementById(formId);
    if (!form) return;
    
    let timeoutId;
    form.addEventListener('input', function() {
        clearTimeout(timeoutId);
        timeoutId = setTimeout(() => {
            const formData = new FormData(form);
            fetch(saveUrl, {
                method: 'POST',
                body: formData
            }).then(response => response.json())
              .then(data => {
                  if (data.success) {
                      console.log('تم الحفظ التلقائي');
                  }
              });
        }, 2000); // Save after 2 seconds of inactivity
    });
}

// Export functions to global scope
window.toggleDarkMode = toggleDarkMode;
window.showNotification = showNotification;
window.validateForm = validateForm;
window.initializeRatingStars = initializeRatingStars;
window.filterRestaurants = filterRestaurants;
window.calculatePoints = calculatePoints;
window.updatePointsDisplay = updatePointsDisplay;
window.previewImage = previewImage;
window.setupAutoSave = setupAutoSave;