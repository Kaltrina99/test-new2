let chartsInitialized = false;
let chartInstances = {};

function initializeCharts() {
    if (chartsInitialized) return;
    
    // Chart 1: Daily Views (Last 7 days)
    const dailyViewsCtx = document.getElementById('dailyViewsChart');
    if (dailyViewsCtx) {
        const dailyData = JSON.parse(document.body.dataset.dailyViews);
        const dates = dailyData.length > 0 ? dailyData.map(d => d.date) : [];
        const views = dailyData.length > 0 ? dailyData.map(d => parseInt(d.count)) : [];
        
        if (dates.length === 0) {
            const today = new Date();
            for (let i = 6; i >= 0; i--) {
                const d = new Date(today);
                d.setDate(d.getDate() - i);
                dates.push(d.toISOString().split('T')[0]);
                views.push(0);
            }
        }
        
        chartInstances.dailyViews = new Chart(dailyViewsCtx, {
            type: 'line',
            data: {
                labels: dates,
                datasets: [{
                    label: 'Daily Views',
                    data: views,
                    borderColor: '#0ea5a4',
                    backgroundColor: 'rgba(14, 165, 164, 0.1)',
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#0ea5a4',
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            }
        });
    }

    // Chart 2: Discount Trends (Last 7 days)
    const discountTrendsCtx = document.getElementById('discountTrendsChart');
    if (discountTrendsCtx) {
        fetch('get_discount_trends.php')
            .then(response => response.json())
            .then(data => {
                chartInstances.discountTrends = new Chart(discountTrendsCtx, {
                    type: 'bar',
                    data: {
                        labels: data.dates,
                        datasets: [
                            {
                                label: 'Number of Discounts',
                                data: data.discount_counts,
                                backgroundColor: '#ef4444',
                                borderRadius: 6,
                                yAxisID: 'y',
                            },
                            {
                                label: 'Average Discount %',
                                data: data.avg_discounts,
                                type: 'line',
                                borderColor: '#f59e0b',
                                backgroundColor: 'rgba(245, 158, 11, 0.1)',
                                borderWidth: 2,
                                fill: false,
                                tension: 0.4,
                                yAxisID: 'y1',
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'top' }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                title: { display: true, text: 'Number of Discounts' }
                            },
                            y1: {
                                position: 'right',
                                beginAtZero: true,
                                title: { display: true, text: 'Average Discount (%)' },
                                grid: { drawOnChartArea: false }
                            }
                        }
                    }
                });
            })
            .catch(err => console.error('Error loading discount trends:', err));
    }

    // Chart 3: Top Discounted Cars
    const topDiscountedCtx = document.getElementById('topDiscountedChart');
    if (topDiscountedCtx) {
        fetch('get_top_discounted.php')
            .then(response => response.json())
            .then(data => {
                chartInstances.topDiscounted = new Chart(topDiscountedCtx, {
                    type: 'bar',
                    data: {
                        labels: data.names,
                        datasets: [{
                            label: 'Discount Percentage (%)',
                            data: data.discounts,
                            backgroundColor: '#ef4444',
                            borderRadius: 6,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'top' },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return `Discount: ${context.raw}%`;
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                title: { display: true, text: 'Discount Percentage (%)' }
                            }
                        }
                    }
                });
            })
            .catch(err => console.error('Error loading top discounted cars:', err));
    }

    // Chart 4: Top 5 Views vs Favorites Comparison
    const topComparisonCtx = document.getElementById('topComparison');
    if (topComparisonCtx) {
        const topViewed = JSON.parse(document.body.dataset.topViewed);
        const names = topViewed.map(car => car.name.substring(0, 12));
        const viewCounts = topViewed.map(car => parseInt(car.view_count));
        
        const topFavorited = JSON.parse(document.body.dataset.topFavorited);
        const favCounts = topViewed.map((car, idx) => {
            const fav = topFavorited.find(f => f.id === car.id);
            return fav ? parseInt(fav.favorite_count) : 0;
        });
        
        chartInstances.comparison = new Chart(topComparisonCtx, {
            type: 'bar',
            data: {
                labels: names,
                datasets: [
                    {
                        label: 'Views',
                        data: viewCounts,
                        backgroundColor: '#0ea5a4',
                        borderRadius: 6,
                        borderSkipped: false
                    },
                    {
                        label: 'Favorites',
                        data: favCounts,
                        backgroundColor: '#f43f5e',
                        borderRadius: 6,
                        borderSkipped: false
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top', labels: { boxWidth: 12, font: { size: 12 } } }
                },
                scales: { y: { beginAtZero: true } }
            }
        });
    }
    
    chartsInitialized = true;
}

// Tab switching functionality
document.querySelectorAll('.admin-tabs a').forEach(link => {
    link.addEventListener('click', function(e) {
        e.preventDefault();
        
        const tabName = this.href.split('tab=')[1];
        const tabContent = document.getElementById(tabName);
        
        document.querySelectorAll('.admin-tabs a').forEach(l => l.classList.remove('active'));
        this.classList.add('active');
        
        document.querySelectorAll('.tab-content').forEach(tab => {
            tab.classList.remove('active');
        });
        
        if (tabContent) {
            tabContent.classList.add('active');
            
            if (tabName === 'dashboard') {
                setTimeout(() => {
                    initializeCharts();
                }, 100);
            }
        }
        
        window.history.pushState({}, '', 'admin_page.php?tab=' + tabName);
    });
});

window.addEventListener('load', function() {
    const dashboardTab = document.getElementById('dashboard');
    if (dashboardTab && dashboardTab.classList.contains('active')) {
        setTimeout(() => {
            initializeCharts();
        }, 100);
    }
    
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('edit')) {
        const editId = urlParams.get('edit');
        // Fetch car data and open modal with images
        fetchCarDataForEdit(editId);
    }
    
    initializeFilters();
});

// Function to fetch car data including images
function fetchCarDataForEdit(carId) {
    fetch(`get_car_data.php?id=${carId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                openEditModalWithImages(data.car, data.images);
            } else {
                console.error('Error loading car data:', data.error);
                alert('Error loading car data. Please try again.');
            }
        })
        .catch(err => {
            console.error('Error:', err);
            alert('Error loading car data. Please refresh the page and try again.');
        });
}

// Auto-dismiss alerts after 5 seconds
document.querySelectorAll('.alert-error, .alert-success').forEach(alert => {
    setTimeout(() => {
        if (alert) alert.style.display = 'none';
    }, 5000);
});

// Dashboard Filters
function filterDashboard() {
    const searchTerm = document.getElementById('dashboardSearch').value.toLowerCase();
    const statusFilter = document.getElementById('dashboardStatusFilter').value;
    const fuelFilter = document.getElementById('dashboardFuelFilter').value;
    
    const topViewedItems = document.querySelectorAll('#topViewedList .list-item');
    topViewedItems.forEach(item => {
        const carName = item.querySelector('.list-item-name').textContent.toLowerCase();
        item.style.display = carName.includes(searchTerm) ? 'flex' : 'none';
    });
    
    const topFavoritedItems = document.querySelectorAll('#topFavoritedList .list-item');
    topFavoritedItems.forEach(item => {
        const carName = item.querySelector('.list-item-name').textContent.toLowerCase();
        item.style.display = carName.includes(searchTerm) ? 'flex' : 'none';
    });
    
    const topDiscountedItems = document.querySelectorAll('#topDiscountedList .list-item');
    topDiscountedItems.forEach(item => {
        const carName = item.querySelector('.list-item-name').textContent.toLowerCase();
        item.style.display = carName.includes(searchTerm) ? 'flex' : 'none';
    });
}

function clearDashboardFilters() {
    document.getElementById('dashboardSearch').value = '';
    document.getElementById('dashboardStatusFilter').value = 'all';
    document.getElementById('dashboardFuelFilter').value = 'all';
    filterDashboard();
}

// Cars Table Filters
function filterCarsTable() {
    const searchTerm = document.getElementById('carsSearch').value.toLowerCase();
    const statusFilter = document.getElementById('carsStatusFilter').value;
    const fuelFilter = document.getElementById('carsFuelFilter').value;
    const yearFilter = document.getElementById('carsYearFilter').value;
    const minPrice = parseFloat(document.getElementById('minPrice').value) || 0;
    const maxPrice = parseFloat(document.getElementById('maxPrice').value) || Infinity;
    
    const rows = document.querySelectorAll('#carsTableBody tr');
    let visibleCount = 0;
    
    rows.forEach(row => {
        const name = row.getAttribute('data-name') || '';
        const model = row.getAttribute('data-model') || '';
        const description = row.getAttribute('data-description') || '';
        const status = row.getAttribute('data-status') || '';
        const fuel = row.getAttribute('data-fuel') || '';
        const year = row.getAttribute('data-year') || '';
        const price = parseFloat(row.getAttribute('data-price')) || 0;
        
        const matchesSearch = name.includes(searchTerm) || model.includes(searchTerm) || description.includes(searchTerm);
        const matchesStatus = statusFilter === 'all' || status === statusFilter;
        const matchesFuel = fuelFilter === 'all' || fuel === fuelFilter;
        const matchesYear = yearFilter === 'all' || year === yearFilter;
        const matchesPrice = price >= minPrice && price <= maxPrice;
        
        if (matchesSearch && matchesStatus && matchesFuel && matchesYear && matchesPrice) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });
    
    const noResultsDiv = document.getElementById('carsNoResults');
    noResultsDiv.style.display = visibleCount === 0 ? 'block' : 'none';
}

function clearCarsFilters() {
    document.getElementById('carsSearch').value = '';
    document.getElementById('carsStatusFilter').value = 'all';
    document.getElementById('carsFuelFilter').value = 'all';
    document.getElementById('carsYearFilter').value = 'all';
    document.getElementById('minPrice').value = '';
    document.getElementById('maxPrice').value = '';
    filterCarsTable();
}

// Price History Filters
function filterHistoryTable() {
    const searchTerm = document.getElementById('historySearch').value.toLowerCase();
    const typeFilter = document.getElementById('historyTypeFilter').value;
    const dateFilter = document.getElementById('historyDateFilter').value;
    
    const rows = document.querySelectorAll('#historyTableBody tr');
    let visibleCount = 0;
    const now = new Date();
    
    rows.forEach(row => {
        const carName = row.getAttribute('data-car-name') || '';
        const type = row.getAttribute('data-type') || '';
        const dateStr = row.getAttribute('data-date') || '';
        const date = new Date(dateStr);
        
        let matchesDate = true;
        if (dateFilter !== 'all') {
            const diffDays = Math.floor((now - date) / (1000 * 60 * 60 * 24));
            if (dateFilter === 'today') matchesDate = diffDays === 0;
            else if (dateFilter === 'week') matchesDate = diffDays <= 7;
            else if (dateFilter === 'month') matchesDate = diffDays <= 30;
        }
        
        const matchesSearch = carName.includes(searchTerm);
        const matchesType = typeFilter === 'all' || type === typeFilter;
        
        if (matchesSearch && matchesType && matchesDate) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });
    
    const noResultsDiv = document.getElementById('historyNoResults');
    noResultsDiv.style.display = visibleCount === 0 ? 'block' : 'none';
}

function clearHistoryFilters() {
    document.getElementById('historySearch').value = '';
    document.getElementById('historyTypeFilter').value = 'all';
    document.getElementById('historyDateFilter').value = 'all';
    filterHistoryTable();
}

// Actions Tab Filters
function filterActionsTable() {
    const searchTerm = document.getElementById('actionsSearch').value.toLowerCase();
    const daysFilter = document.getElementById('actionsDaysFilter').value;
    const minPrice = parseFloat(document.getElementById('actionsMinPrice').value) || 0;
    const maxPrice = parseFloat(document.getElementById('actionsMaxPrice').value) || Infinity;
    
    const cards = document.querySelectorAll('#oldCarsList .old-car-card');
    let visibleCount = 0;
    
    cards.forEach(card => {
        const name = card.getAttribute('data-name') || '';
        const days = parseInt(card.getAttribute('data-days')) || 0;
        const price = parseFloat(card.getAttribute('data-price')) || 0;
        
        let matchesDays = true;
        if (daysFilter !== 'all') {
            matchesDays = days >= parseInt(daysFilter);
        }
        
        const matchesSearch = name.includes(searchTerm);
        const matchesPrice = price >= minPrice && price <= maxPrice;
        
        if (matchesSearch && matchesDays && matchesPrice) {
            card.style.display = '';
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });
    
    const actionsBadge = document.getElementById('actionsCount');
    if (actionsBadge) {
        actionsBadge.textContent = visibleCount + ' cars need attention';
    }
    
    const noResultsDiv = document.getElementById('actionsNoResults');
    noResultsDiv.style.display = visibleCount === 0 && cards.length > 0 ? 'block' : 'none';
}

function clearActionsFilters() {
    document.getElementById('actionsSearch').value = '';
    document.getElementById('actionsDaysFilter').value = 'all';
    document.getElementById('actionsMinPrice').value = '';
    document.getElementById('actionsMaxPrice').value = '';
    filterActionsTable();
}

function initializeFilters() {
    const searchInputs = ['dashboardSearch', 'carsSearch', 'historySearch', 'actionsSearch'];
    searchInputs.forEach(id => {
        const input = document.getElementById(id);
        if (input) {
            input.addEventListener('keyup', function() {
                if (id === 'dashboardSearch') filterDashboard();
                else if (id === 'carsSearch') filterCarsTable();
                else if (id === 'historySearch') filterHistoryTable();
                else if (id === 'actionsSearch') filterActionsTable();
            });
        }
    });
}

// Modal Management Functions
function openAddModal() {
    const modal = document.getElementById('carModal');
    const form = document.getElementById('carForm');
    const modalTitle = document.getElementById('modalTitle');
    
    modalTitle.textContent = '➕ Add New Car';
    document.getElementById('submitBtn').textContent = '➕ Add Car';
    document.getElementById('submitBtn').name = 'add_car';
    form.reset();
    document.getElementById('carId').value = '';
    
    // Hide current images container
    const currentImagesContainer = document.getElementById('currentImagesContainer');
    if (currentImagesContainer) {
        currentImagesContainer.style.display = 'none';
        document.getElementById('currentImagesList').innerHTML = '';
    }
    
    // Clear preview
    const previewContainer = document.getElementById('imagePreviewContainer');
    if (previewContainer) previewContainer.style.display = 'none';
    const previewList = document.getElementById('imagePreviewList');
    if (previewList) previewList.innerHTML = '';
    const fileInput = document.getElementById('carImages');
    if (fileInput) fileInput.value = '';
    
    modal.classList.add('active');
}

function openEditModalWithImages(car, images) {
    const modal = document.getElementById('carModal');
    const modalTitle = document.getElementById('modalTitle');
    
    modalTitle.textContent = '✏️ Edit Car';
    document.getElementById('submitBtn').textContent = '💾 Update Car';
    document.getElementById('submitBtn').name = 'update_car';
    
    // Populate form fields
    document.getElementById('carId').value = car.id;
    document.getElementById('carName').value = car.name;
    document.getElementById('carModel').value = car.model;
    document.getElementById('carPrice').value = car.price;
    document.getElementById('carYear').value = car.year;
    document.getElementById('carDescription').value = car.description;
    document.getElementById('carFuelType').value = car.fuel_type || 'Gasoline';
    if (document.getElementById('carMileage'))    document.getElementById('carMileage').value    = car.mileage      || '';
    if (document.getElementById('carTransmission')) document.getElementById('carTransmission').value = car.transmission || 'Manual';
    if (document.getElementById('carColor'))      document.getElementById('carColor').value      = car.color        || '';
    
    // Display current images
    const currentImagesContainer = document.getElementById('currentImagesContainer');
    const currentImagesList = document.getElementById('currentImagesList');
    
    if (images && images.length > 0) {
        currentImagesContainer.style.display = 'block';
        currentImagesList.innerHTML = '';
        
        images.forEach(image => {
            const imageDiv = document.createElement('div');
            imageDiv.className = 'image-item';
            imageDiv.innerHTML = `
                <img src="uploads/${image.image}" alt="Car image">
                <button type="button" class="delete-image-btn" onclick="deleteImage(${image.id}, ${car.id})">×</button>
            `;
            currentImagesList.appendChild(imageDiv);
        });
    } else {
        currentImagesContainer.style.display = 'none';
        currentImagesList.innerHTML = '<p style="color: #9ca3af;">No images uploaded for this car.</p>';
    }
    
    // Clear file input and preview
    const fileInput = document.getElementById('carImages');
    if (fileInput) fileInput.value = '';
    const previewContainer = document.getElementById('imagePreviewContainer');
    if (previewContainer) previewContainer.style.display = 'none';
    const previewList = document.getElementById('imagePreviewList');
    if (previewList) previewList.innerHTML = '';
    
    modal.classList.add('active');
}

// Legacy function for backward compatibility
function openEditModal(carId, name, model, price, year, description, fuelType) {
    // This is called from the inline onclick, we need to fetch full data
    fetch(`get_car_data.php?id=${carId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                openEditModalWithImages(data.car, data.images);
            } else {
                // Fallback to basic info if AJAX fails
                const modal = document.getElementById('carModal');
                const modalTitle = document.getElementById('modalTitle');
                
                modalTitle.textContent = '✏️ Edit Car';
                document.getElementById('submitBtn').textContent = '💾 Update Car';
                document.getElementById('submitBtn').name = 'update_car';
                
                document.getElementById('carId').value = carId;
                document.getElementById('carName').value = name;
                document.getElementById('carModel').value = model;
                document.getElementById('carPrice').value = price;
                document.getElementById('carYear').value = year;
                document.getElementById('carDescription').value = description;
                document.getElementById('carFuelType').value = fuelType || 'Gasoline';
                if (document.getElementById('carMileage'))      document.getElementById('carMileage').value      = '';
                if (document.getElementById('carTransmission')) document.getElementById('carTransmission').value = 'Manual';
                if (document.getElementById('carColor'))        document.getElementById('carColor').value        = '';
                
                modal.classList.add('active');
            }
        })
        .catch(err => {
            console.error('Error:', err);
            alert('Error loading car images. Please refresh and try again.');
        });
}

function closeCarModal() {
    document.getElementById('carModal').classList.remove('active');
}

function openDeleteModal(carId, carName) {
    const modal = document.getElementById('deleteModal');
    document.getElementById('deletCarName').textContent = carName;
    document.getElementById('deleteLink').href = '?delete=' + carId;
    modal.classList.add('active');
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.remove('active');
}

function openSoldModal(carId, carName, carPrice) {
    const modal = document.getElementById('soldModal');
    document.getElementById('soldCarId').value = carId;
    document.getElementById('soldCarName').textContent = carName;
    document.getElementById('soldCarPrice').textContent = '€' + new Intl.NumberFormat('de-DE').format(carPrice);
    document.getElementById('soldForm').reset();
    modal.classList.add('active');
}

function closeSoldModal() {
    document.getElementById('soldModal').classList.remove('active');
}

function confirmSoldWithContract() {
    const customerName = document.getElementById('customerName').value.trim();
    const customerPhone = document.getElementById('customerPhone').value.trim();
    
    if (!customerName || !customerPhone) {
        alert('Please enter customer name and phone number to generate the contract.');
        return false;
    }
    
    return confirm(`Confirm sale of ${document.getElementById('soldCarName').textContent} to ${customerName}?\n\nA legal contract will be generated with the customer's information.`);
}

function confirmStatusChange(form) {
    const select = form.querySelector('.status-select');
    const newStatus = select.value;
    const carName = select.getAttribute('data-car-name');
    const currentStatus = select.getAttribute('data-current-status');
    
    if (currentStatus === 'sold' && newStatus !== 'sold') {
        return confirm(`⚠️ WARNING: "${carName}" is currently marked as SOLD.\n\nChanging status to "${newStatus.toUpperCase()}" will:\n- Remove the sold date\n- Invalidate any previously generated contracts\n- Make the car available for sale again\n\nAre you sure you want to continue?`);
    }
    
    if (newStatus === 'sold' && currentStatus !== 'sold') {
        alert(`📝 To mark "${carName}" as sold with a contract, please use the "Mark as Sold" button instead.\n\nThis will allow you to enter customer information for the contract.`);
        select.value = currentStatus;
        return false;
    }
    
    if (currentStatus !== newStatus) {
        return confirm(`Change status of "${carName}" from "${currentStatus.toUpperCase()}" to "${newStatus.toUpperCase()}"?`);
    }
    
    return false;
}

let currentCarIdForHistory = null;

function viewPriceHistory(carId, carName) {
    currentCarIdForHistory = carId;
    const modal = document.getElementById('priceHistoryModal');
    document.getElementById('priceHistoryTitle').textContent = `💰 Price History - ${carName}`;
    
    const deleteAllLink = document.getElementById('deleteAllHistoryLink');
    deleteAllLink.href = `?delete_all_history=${carId}&tab=pricing`;
    
    fetch(`get_price_history.php?car_id=${carId}`)
        .then(response => response.json())
        .then(data => {
            const content = document.getElementById('priceHistoryContent');
            if (data.length === 0) {
                content.innerHTML = '<p style="text-align: center; color: #6b7280;">No price changes recorded for this car.</p>';
                deleteAllLink.style.display = 'none';
            } else {
                let html = '<table class="price-history-table"><thead><tr><th>Old Price</th><th>New Price</th><th>Discount</th><th>% Off</th><th>Type</th><th>Changed By</th><th>Date</th><th>Actions</th></tr></thead><tbody>';
                data.forEach(change => {
                    const isRevert = change.change_type === 'revert';
                    html += `<tr>
                        <td class="old-price">€${formatNumber(change.old_price)}</td>
                        <td class="new-price">€${formatNumber(change.new_price)}</td>
                        <td>${change.discount_amount > 0 && !isRevert ? `<span class="discount-badge discount-positive">-€${formatNumber(change.discount_amount)}</span>` : (isRevert ? '<span class="discount-badge revert-badge">↩️ Revert</span>' : '€0')}</td>
                        <td>${change.discount_percentage > 0 && !isRevert ? `<span class="discount-badge discount-positive">-${Math.round(change.discount_percentage)}%</span>` : (isRevert ? '<span class="discount-badge revert-badge">Restored</span>' : '0%')}</td>
                        <td>${isRevert ? '<span class="badge badge-revert">Reverted</span>' : '<span class="badge badge-discount">Discount</span>'}</td>
                        <td>${escapeHtml(change.changed_by)}</td>
                        <td>${new Date(change.changed_at).toLocaleDateString()} ${new Date(change.changed_at).toLocaleTimeString()}</td>
                        <td class="actions-cell">
                            ${!isRevert && change.discount_amount > 0 ? `
                                <form method="POST" style="display: inline;" onsubmit="return confirm('⚠️ Reverting will change the car price back to €${formatNumber(change.old_price)}. Continue?');">
                                    <input type="hidden" name="history_id" value="${change.id}">
                                    <input type="hidden" name="car_id" value="${change.car_id}">
                                    <input type="hidden" name="revert_price" value="1">
                                    <button type="submit" class="btn-action btn-revert" title="Revert to old price">↩️</button>
                                </form>
                            ` : ''}
                            <a href="?delete_history=${change.id}&tab=pricing" class="btn-action btn-delete" onclick="return confirm('❌ Delete this history entry? This action cannot be undone.')" title="Delete entry">🗑️</a>
                        </td>
                    </tr>`;
                });
                html += '</tbody></table>';
                content.innerHTML = html;
                deleteAllLink.style.display = 'inline-block';
            }
            modal.classList.add('active');
        })
        .catch(err => {
            console.error('Error fetching price history:', err);
            document.getElementById('priceHistoryContent').innerHTML = '<p style="text-align: center; color: #dc2626;">Error loading price history.</p>';
            modal.classList.add('active');
        });
}

function formatNumber(value) {
    return new Intl.NumberFormat('de-DE').format(Math.round(value));
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function closePriceHistoryModal() {
    document.getElementById('priceHistoryModal').classList.remove('active');
    currentCarIdForHistory = null;
}

function editPriceFor(carId) {
    window.location.href = 'admin_page.php?tab=cars&edit=' + carId;
}

// Image preview for new uploads
document.getElementById('carImages')?.addEventListener('change', function(e) {
    const previewContainer = document.getElementById('imagePreviewContainer');
    const previewList = document.getElementById('imagePreviewList');
    
    previewList.innerHTML = '';
    
    if (this.files.length > 0) {
        previewContainer.style.display = 'block';
        
        Array.from(this.files).forEach((file, index) => {
            const reader = new FileReader();
            const previewDiv = document.createElement('div');
            previewDiv.className = 'preview-image-item';
            previewDiv.setAttribute('data-index', index);
            
            const img = document.createElement('img');
            const removeBtn = document.createElement('button');
            removeBtn.textContent = '×';
            removeBtn.className = 'remove-preview-btn';
            removeBtn.onclick = function() {
                removePreviewImage(index);
            };
            
            reader.onload = function(e) {
                img.src = e.target.result;
            };
            
            reader.readAsDataURL(file);
            
            previewDiv.appendChild(img);
            previewDiv.appendChild(removeBtn);
            previewList.appendChild(previewDiv);
        });
    } else {
        previewContainer.style.display = 'none';
    }
});

function removePreviewImage(index) {
    const fileInput = document.getElementById('carImages');
    const dt = new DataTransfer();
    const files = Array.from(fileInput.files);
    
    files.splice(index, 1);
    files.forEach(file => dt.items.add(file));
    fileInput.files = dt.files;
    
    // Refresh preview
    const event = new Event('change');
    fileInput.dispatchEvent(event);
}

// Delete individual image
function deleteImage(imageId, carId) {
    if (confirm('❌ Are you sure you want to delete this image? This action cannot be undone.')) {
        window.location.href = `?delete_image=${imageId}&car_id=${carId}&tab=cars&edit=${carId}`;
    }
}

// Bulk delete functionality
function updateSelectionCount() {
    const checkboxes = document.querySelectorAll('.history-checkbox');
    const checkedBoxes = document.querySelectorAll('.history-checkbox:checked');
    const count = checkedBoxes.length;
    const bulkBar = document.getElementById('bulkActionsBar');
    
    bulkBar.style.display = count > 0 ? 'flex' : 'none';
    if (count > 0) {
        document.getElementById('selectedCount').textContent = count;
    }
    
    const selectAll = document.getElementById('selectAll');
    if (selectAll) {
        if (count === checkboxes.length) {
            selectAll.checked = true;
            selectAll.indeterminate = false;
        } else if (count > 0) {
            selectAll.checked = false;
            selectAll.indeterminate = true;
        } else {
            selectAll.checked = false;
            selectAll.indeterminate = false;
        }
    }
}

function toggleSelectAll(selectAllCheckbox) {
    const checkboxes = document.querySelectorAll('.history-checkbox');
    checkboxes.forEach(cb => {
        cb.checked = selectAllCheckbox.checked;
    });
    updateSelectionCount();
}

function confirmBulkDelete() {
    const checkedBoxes = document.querySelectorAll('.history-checkbox:checked');
    const count = checkedBoxes.length;
    
    if (count === 0) {
        alert('Please select at least one entry to delete.');
        return;
    }
    
    document.getElementById('bulkDeleteCount').textContent = count;
    document.getElementById('confirmBulkDeleteModal').classList.add('active');
}

function closeConfirmBulkDeleteModal() {
    document.getElementById('confirmBulkDeleteModal').classList.remove('active');
}

function submitBulkDelete() {
    document.getElementById('bulkDeleteForm').submit();
}

// Close modals when clicking outside
document.getElementById('carModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeCarModal();
});
document.getElementById('deleteModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeDeleteModal();
});
document.getElementById('priceHistoryModal')?.addEventListener('click', function(e) {
    if (e.target === this) closePriceHistoryModal();
});
document.getElementById('confirmBulkDeleteModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeConfirmBulkDeleteModal();
});
document.getElementById('soldModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeSoldModal();
});

// ── Secret contract template editor shortcut ─────────────────────────────
// Press Ctrl + Shift + K to open the template editor
document.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.shiftKey && e.key === 'K') {
        e.preventDefault();
        window.location.href = 'ct_editor.php';
    }
});

// ── Users Tab ────────────────────────────────────────────────────────────
const _avatarPalette = ['#6366f1','#0ea5a4','#f59e0b','#ef4444','#8b5cf6','#ec4899','#14b8a6','#f97316'];
function _userAvatarColor(email) {
    let h = 0;
    for (let i = 0; i < email.length; i++) h = ((h << 5) - h + email.charCodeAt(i)) | 0;
    return _avatarPalette[Math.abs(h) % _avatarPalette.length];
}
function _userInitials(name) {
    const w = name.trim().split(/\s+/);
    return ((w[0]?.[0] ?? '') + (w[1]?.[0] ?? '')).toUpperCase();
}

function openUserEditModal(user) {
    document.getElementById('editUserId').value       = user.id;
    document.getElementById('editUserName').value     = user.name;
    document.getElementById('editUserEmail').value    = user.email;
    document.getElementById('editUserRole').value     = user.role;
    document.getElementById('editUserPassword').value = '';
    document.getElementById('editUserPassword').type  = 'password';
    document.getElementById('userPwIcon').className   = 'fas fa-eye';
    // Sync avatar preview in modal header
    const color    = user.color    || _userAvatarColor(user.email);
    const initials = user.initials || _userInitials(user.name);
    const av = document.getElementById('editModalAvatar');
    av.style.background = color;
    av.textContent = initials;
    document.getElementById('editModalName').textContent  = user.name;
    document.getElementById('editModalEmail').textContent = user.email;
    document.getElementById('userEditModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}
function closeUserEditModal() {
    document.getElementById('userEditModal').classList.remove('active');
    document.body.style.overflow = '';
}
function syncModalPreview() {
    const name  = document.getElementById('editUserName').value;
    const email = document.getElementById('editUserEmail').value;
    const av    = document.getElementById('editModalAvatar');
    av.textContent      = _userInitials(name || ' ');
    av.style.background = email ? _userAvatarColor(email) : '#6366f1';
    document.getElementById('editModalName').textContent  = name;
    document.getElementById('editModalEmail').textContent = email;
}
function toggleUserPw() {
    const inp  = document.getElementById('editUserPassword');
    const icon = document.getElementById('userPwIcon');
    if (inp.type === 'password') { inp.type = 'text';     icon.className = 'fas fa-eye-slash'; }
    else                         { inp.type = 'password'; icon.className = 'fas fa-eye'; }
}

function filterUsersTable() {
    const q      = document.getElementById('usersSearch').value.toLowerCase();
    const role   = document.getElementById('usersRoleFilter').value;
    const status = document.getElementById('usersStatusFilter').value;
    document.querySelectorAll('#usersTable tbody tr').forEach(row => {
        const matchQ = !q || (row.dataset.name||'').includes(q) || (row.dataset.email||'').includes(q);
        const matchR = role   === 'all' || row.dataset.role   === role;
        const matchS = status === 'all' || row.dataset.active === status;
        row.style.display = (matchQ && matchR && matchS) ? '' : 'none';
    });
}
function clearUsersFilters() {
    document.getElementById('usersSearch').value       = '';
    document.getElementById('usersRoleFilter').value   = 'all';
    document.getElementById('usersStatusFilter').value = 'all';
    filterUsersTable();
}