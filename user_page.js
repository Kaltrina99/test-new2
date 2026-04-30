// Toggle filter panel with state saved
const toggleBtn = document.getElementById('toggleFilterBtn');
const filterPanel = document.getElementById('filterPanel');
const hasActiveFilters = document.body.dataset.hasActiveFilters === 'true';

function savePanelState(isOpen) {
    const url = new URL(window.location.href);
    if (isOpen) {
        url.searchParams.set('filter_panel_open', '1');
    } else {
        url.searchParams.delete('filter_panel_open');
    }
    window.history.replaceState({}, '', url);
}

function updateToggleButtonText() {
    const isOpen = filterPanel.classList.contains('show');
    if (isOpen) {
        if (hasActiveFilters) {
            toggleBtn.innerHTML = '<span>⚙️</span> Filters <span class="active-filter-badge">Active</span>';
        } else {
            toggleBtn.innerHTML = '<span>⚙️</span> Filters';
        }
    } else {
        if (hasActiveFilters) {
            toggleBtn.innerHTML = '<span>⚙️</span> Filters <span class="active-filter-badge">Active</span>';
        } else {
            toggleBtn.innerHTML = '<span>⚙️</span> Filters';
        }
    }
}

toggleBtn.addEventListener('click', (e) => {
    e.preventDefault();
    filterPanel.classList.toggle('show');
    toggleBtn.classList.toggle('active');
    const isOpen = filterPanel.classList.contains('show');
    savePanelState(isOpen);
    updateToggleButtonText();
});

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

// Clear search button
const searchInput = document.getElementById('searchInput');
const clearBtn = document.getElementById('clearSearchBtn');

clearBtn.addEventListener('click', () => {
    searchInput.value = '';
    searchInput.dispatchEvent(new Event('input'));
    document.getElementById('mainFilterForm').submit();
});
searchInput.addEventListener('input', () => {
    clearBtn.style.opacity = searchInput.value ? '1' : '0';
    clearBtn.style.visibility = searchInput.value ? 'visible' : 'hidden';
});
clearBtn.style.opacity = searchInput.value ? '1' : '0';
clearBtn.style.visibility = searchInput.value ? 'visible' : 'hidden';

// Reset all
document.getElementById('clear-filters').addEventListener('click', () => {
    window.location.href = 'index.php?filter=all';
});

function setStatusFilter(status) {
    const urlParams = new URLSearchParams(window.location.search);
    let newUrl = 'user_page.php?filter=' + status;
    const searchVal = urlParams.get('search');
    const minP = urlParams.get('min_price');
    const maxP = urlParams.get('max_price');
    const favF = urlParams.get('filter_favorite');
    const sort = urlParams.get('sort_by');
    const panelOpen = urlParams.get('filter_panel_open');
    if (searchVal) newUrl += '&search=' + encodeURIComponent(searchVal);
    if (minP) newUrl += '&min_price=' + minP;
    if (maxP) newUrl += '&max_price=' + maxP;
    if (favF && favF !== 'all') newUrl += '&filter_favorite=' + favF;
    if (sort && sort !== 'newest') newUrl += '&sort_by=' + sort;
    if (panelOpen === '1') newUrl += '&filter_panel_open=1';
    window.location.href = newUrl;
}

function closeNotification() {
    const notif = document.getElementById('discountNotification');
    if (notif) {
        notif.style.display = 'none';
        document.cookie = "discount_notif_closed=1; max-age=86400; path=/";
    }
}

// auto-submit when select changes
document.querySelectorAll('select[form="mainFilterForm"]').forEach(select => {
    select.addEventListener('change', function() {
        const form = document.getElementById('mainFilterForm');
        const panelOpen = filterPanel.classList.contains('show');
        if (panelOpen) {
            let input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'filter_panel_open';
            input.value = '1';
            form.appendChild(input);
        }
        form.submit();
    });
});

const mainForm = document.getElementById('mainFilterForm');
mainForm.addEventListener('submit', function() {
    const panelOpen = filterPanel.classList.contains('show');
    if (panelOpen) {
        let input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'filter_panel_open';
        input.value = '1';
        this.appendChild(input);
    }
});

// Initial update for toggle button text
updateToggleButtonText();

// ── Compare Feature ─────────────────────────────────────────────
const compareBar     = document.getElementById('compareBar');
const comparePills   = document.getElementById('comparePills');
const btnOpenCompare = document.getElementById('btnOpenCompare');
const MAX_COMPARE    = 3;

let compareList = []; // [{id, name, card}]

function toggleCompare(checkbox) {
    const card = checkbox.closest('.card');
    const id   = card.dataset.id;
    const name = card.dataset.name;

    if (checkbox.checked) {
        if (compareList.length >= MAX_COMPARE) {
            checkbox.checked = false;
            return;
        }
        compareList.push({ id, name, card });
    } else {
        compareList = compareList.filter(c => c.id !== id);
    }
    renderCompareBar();
}

function renderCompareBar() {
    comparePills.innerHTML = '';
    compareList.forEach(item => {
        const pill = document.createElement('div');
        pill.className = 'compare-pill';
        pill.innerHTML = `${item.name} <span class="compare-pill-remove" onclick="removeFromCompare('${item.id}')">✕</span>`;
        comparePills.appendChild(pill);
    });

    const hasMin = compareList.length >= 2;
    compareBar.classList.toggle('visible', compareList.length > 0);
    btnOpenCompare.disabled = !hasMin;
}

function removeFromCompare(id) {
    const item = compareList.find(c => c.id === id);
    if (item) {
        const cb = item.card.querySelector('.compare-checkbox');
        if (cb) cb.checked = false;
    }
    compareList = compareList.filter(c => c.id !== id);
    renderCompareBar();
}

function clearCompare() {
    compareList.forEach(item => {
        const cb = item.card.querySelector('.compare-checkbox');
        if (cb) cb.checked = false;
    });
    compareList = [];
    renderCompareBar();
}

function openCompareModal() {
    if (compareList.length < 2) return;

    const rows = [
        { label: 'Photo',         key: 'img',          isImg: true  },
        { label: 'Year',          key: 'year'                        },
        { label: 'Fuel',          key: 'fuel'                        },
        { label: 'Transmission',  key: 'transmission'                },
        { label: 'Mileage',       key: 'mileage'                     },
        { label: 'Color',         key: 'color'                       },
        { label: 'Price',         key: 'price'                       },
        { label: 'Views',         key: 'views'                       },
        { label: 'Saved',         key: 'fav'                         },
    ];

    const cars = compareList.map(c => c.card.dataset);

    let html = '<table class="compare-table"><thead><tr><th>Spec</th>';
    cars.forEach(c => { html += `<th>${c.name}</th>`; });
    html += '</tr></thead><tbody>';

    rows.forEach(row => {
        html += `<tr${row.isImg ? ' class="compare-img-row"' : ''}><td>${row.label}</td>`;
        cars.forEach(c => {
            const val = c[row.key] || '—';
            if (row.isImg) {
                html += `<td><img src="${val}" alt="car"></td>`;
            } else if (row.key === 'price') {
                html += `<td><strong>€${val}</strong></td>`;
            } else {
                html += `<td>${val || '—'}</td>`;
            }
        });
        html += '</tr>';
    });

    html += '</tbody></table>';

    document.getElementById('compareModalBody').innerHTML = html;
    document.getElementById('compareModalOverlay').classList.add('active');
}

function closeCompareModal() {
    document.getElementById('compareModalOverlay').classList.remove('active');
}

// Close compare modal on overlay click
document.getElementById('compareModalOverlay').addEventListener('click', function(e) {
    if (e.target === this) closeCompareModal();
});
