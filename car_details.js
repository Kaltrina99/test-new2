const images = JSON.parse(document.body.dataset.images) || [];
let idx = 0;
const slide = document.getElementById('slide');
const thumbs = document.getElementById('thumbs');
const overlay = document.getElementById('modalOverlay');
const closeBtn = document.getElementById('modalClose');

function show(index){
    if(!slide) return;
    if(!images.length){ slide.src = 'uploads/placeholder.png'; return; }
    idx = (index + images.length) % images.length;
    // fade transition
    try{ slide.classList.remove('fade-in'); }catch(e){}
    void slide.offsetWidth;
    slide.src = 'uploads/' + images[idx];
    slide.classList.add('fade-in');
    updateActiveThumb();
}

function updateActiveThumb(){
    const buttons = thumbs ? Array.from(thumbs.querySelectorAll('.thumb')) : [];
    buttons.forEach((b, i) => b.classList.toggle('active', i === idx));
}

document.querySelectorAll('.btn-next').forEach(b=>b.addEventListener('click', ()=> show(idx+1)));
document.querySelectorAll('.btn-prev').forEach(b=>b.addEventListener('click', ()=> show(idx-1)));

if(thumbs){
    thumbs.addEventListener('click', e =>{
        const t = e.target.closest('.thumb');
        if(!t) return;
        show(Number(t.dataset.index));
    });
}

// modal open/close
function openModal(){ if(overlay) overlay.classList.add('open'); document.body.style.overflow = 'hidden'; }
function closeModal(){ if(overlay) overlay.classList.remove('open'); document.body.style.overflow = ''; }
// Redirect to the main car gallery instead of login
if(closeBtn) closeBtn.addEventListener('click', ()=>{ window.location.href = 'user_page.php'; });

if(overlay) overlay.addEventListener('click', e => { 
    if(e.target === overlay) window.location.href = 'user_page.php'; 
});
document.addEventListener('keydown', e => { if(e.key === 'Escape') closeModal(); if(e.key === 'ArrowRight') show(idx+1); if(e.key === 'ArrowLeft') show(idx-1); });

// Per-user Favorite Toggle via AJAX
function toggleFavorite(event) {
    event.preventDefault();
    
    const favBtn = document.getElementById('favBtn');
    const carId = favBtn.dataset.carId;
    const isFavorited = favBtn.dataset.favorited === 'true';
    
    // Check if user is logged in via AJAX response
    fetch('toggle_favorite.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'car_id=' + carId
    })
    .then(response => response.json())
    .then(data => {
        if (!data.success && data.message === 'Not logged in') {
            // User is not logged in
            if (confirm('You need to log in to add favorites.\n\nRedirect to login page?')) {
                window.location.href = 'index.php';
            }
            return;
        }
        
        if (data.success) {
            // Update button state
            favBtn.textContent = data.button_text;
            favBtn.className = 'btn ' + data.button_class;
            favBtn.dataset.favorited = data.is_favorited ? 'true' : 'false';
            
            // Update favorite count badge
            const favBadge = document.querySelector('span:last-of-type');
            if (favBadge) {
                favBadge.textContent = '❤️ ' + data.favorite_count + ' Favorites';
            }
            
            console.log(data.message);
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while updating your favorite');
    });
}

// init: show modal when opened as standalone page
openModal();
show(0);

// Notification Bell Functionality
const notificationBell = document.getElementById('notificationBell');
const notificationDropdown = document.getElementById('notificationDropdown');

if (notificationBell && notificationDropdown) {
    notificationBell.addEventListener('click', (e) => {
        e.stopPropagation();
        notificationDropdown.classList.toggle('show');
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', (e) => {
        if (!notificationBell.contains(e.target) && !notificationDropdown.contains(e.target)) {
            notificationDropdown.classList.remove('show');
        }
    });
}

function markAsRead(carId, type, element) {
    fetch('', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'mark_read=1&car_id=' + carId + '&type=' + type
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            element.classList.remove('unread');
            // Update badge count
            const badge = document.querySelector('.notification-badge');
            if (badge) {
                let count = parseInt(badge.textContent) - 1;
                if (count > 0) {
                    badge.textContent = count;
                } else {
                    badge.remove();
                }
            }
            // Redirect to car details
            window.location.href = 'car_details.php?id=' + carId;
        }
    });
}

function markAllRead() {
    fetch('', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'mark_all_read=1'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const unreadItems = document.querySelectorAll('.notification-item.unread');
            unreadItems.forEach(item => {
                item.classList.remove('unread');
            });
            const badge = document.querySelector('.notification-badge');
            if (badge) {
                badge.remove();
            }
        }
    });
}