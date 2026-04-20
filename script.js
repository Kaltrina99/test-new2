function showForm(id){
    document.querySelectorAll(".form-box").forEach(e=>e.classList.remove("active"));
    document.getElementById(id).classList.add("active");
}

// Filtering & sorting for user_page posts
document.addEventListener('DOMContentLoaded', function(){
    const favSelect = document.getElementById('filter-favorite');
    const sortSelect = document.getElementById('sort-by');
    const clearBtn = document.getElementById('clear-filters');
    const container = document.querySelector('.container-cars');

    if (!container) return;

    function applyFilters(){
        const favVal = favSelect ? favSelect.value : 'all';
        const sortVal = sortSelect ? sortSelect.value : 'newest';

        // collect cards
        const cards = Array.from(container.querySelectorAll('.card'));

        // filter
        let filtered = cards.filter(card => {
            if (favVal === 'fav') return card.getAttribute('data-favorite') === '1';
            return true;
        });

        // sort
        if (sortVal === 'price-asc' || sortVal === 'price-desc'){
            filtered.sort((a,b)=>{
                const pa = parseFloat(a.getAttribute('data-price')||0);
                const pb = parseFloat(b.getAttribute('data-price')||0);
                return sortVal==='price-asc' ? pa-pb : pb-pa;
            });
        } else if (sortVal === 'newest'){
            filtered.sort((a,b)=>{
                return parseInt(b.getAttribute('data-id')||0) - parseInt(a.getAttribute('data-id')||0);
            });
        }

        // re-attach
        container.innerHTML = '';
        filtered.forEach(c=>container.appendChild(c));
    }

    if (favSelect) favSelect.addEventListener('change', applyFilters);
    if (sortSelect) sortSelect.addEventListener('change', applyFilters);
    if (clearBtn) clearBtn.addEventListener('click', function(){
        // reset navbar form fields then submit to reload server-side results cleared
        const form = document.querySelector('.nav-filters');
        if (!form) { applyFilters(); return; }

        const search = form.querySelector('input[name="search"]');
        const min = form.querySelector('input[name="min_price"]');
        const max = form.querySelector('input[name="max_price"]');
        const fav = form.querySelector('select[name="filter_favorite"]');
        const sort = form.querySelector('select[name="sort_by"]');

        if (search) search.value = '';
        if (min) min.value = '';
        if (max) max.value = '';
        if (fav) fav.value = 'all';
        if (sort) sort.value = 'newest';

        // submit form to clear server-side GET filters
        form.submit();
    });
});