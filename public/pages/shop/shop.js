import '../../src-utilities/main.js';
import '../../src-utilities/global.js';
import './shop.scss';

(function ($) {
    'use strict';

    let currentSort = new URLSearchParams(window.location.search).get('sort') || 'newest';
    let currentXhr = null;
    let searchTimer = null;

    function getActiveCategorySlug() {
        let slug = ($('.filter-container .filter.active').data('slug') || 'all').toString().toLowerCase().trim();
        return slug || 'all';
    }

    function updateUrlState(category, search, sort, paged) {
        if (window.history && window.history.replaceState) {
            let url = new URL(window.location.href);
            if (category && category !== 'all') url.searchParams.set('category', category);
            else url.searchParams.delete('category');

            if (search) url.searchParams.set('search', search);
            else url.searchParams.delete('search');

            if (sort && sort !== 'newest') url.searchParams.set('sort', sort);
            else url.searchParams.delete('sort');

            if (paged && paged > 1) url.searchParams.set('paged', paged);
            else url.searchParams.delete('paged');

            url.searchParams.delete('s');
            window.history.replaceState({}, '', url.toString());
        }
    }

    function fetchCatalog(page = 1, shouldScroll = false) {
        let category = getActiveCategorySlug();
        let search = ($('#search-products').val() || '').trim();
        let paged = Math.max(1, parseInt(page, 10) || 1);

        updateUrlState(category, search, currentSort, paged);

        if (typeof gbh_ajax_obj === 'undefined' || !gbh_ajax_obj.ajax_url) {
            return;
        }

        if (currentXhr && currentXhr.readyState !== 4) {
            currentXhr.abort();
        }

        $('#product-loader').show();
        $('#gbh-product-grid').css('opacity', '0.5');

        currentXhr = $.ajax({
            url: gbh_ajax_obj.ajax_url,
            type: 'POST',
            data: {
                action: 'gbh_shop_catalog',
                category: category,
                search: search,
                sort: currentSort,
                paged: paged
            },
            success: function (res) {
                if (res && res.success && res.data) {
                    $('#gbh-product-grid').html(res.data.html);
                    $('#gbh-shop-pagination').html(res.data.pagination || '');
                    $('.shop-toolbar .results').text(res.data.results_text || '');

                    if (shouldScroll) {
                        let topOffset = $('.shop-toolbar').offset();
                        if (topOffset) {
                            $('html, body').animate({ scrollTop: Math.max(0, topOffset.top - 90) }, 250);
                        }
                    }
                }
            },
            complete: function () {
                $('#product-loader').hide();
                $('#gbh-product-grid').css('opacity', '1');
            }
        });
    }

    // Category click handler
    $(document).on('click', '.filter-container .filter', function () {
        let $this = $(this);
        let slug = ($this.data('slug') || '').toLowerCase();

        if ($this.hasClass('active') && slug !== 'all') {
            $('.filter-container .filter').removeClass('active');
            $('.filter-container .filter[data-slug="all"]').addClass('active');
        } else {
            $('.filter-container .filter').removeClass('active');
            $this.addClass('active');
        }

        if (window.innerWidth <= 900) {
            $('#mobile-filter-toggle').prop('checked', false);
        }

        fetchCatalog(1, false);
    });

    // Pagination button click
    $(document).on('click', '#gbh-shop-pagination .page-btn', function () {
        let targetPage = $(this).data('page');
        if (targetPage) {
            fetchCatalog(targetPage, true);
        }
    });

    // Reset button inside empty state
    $(document).on('click', '.reset-filter-btn', function (e) {
        e.preventDefault();
        $('.filter-btns .clear').trigger('click');
    });

    // Debounced live search across full catalog
    $('#search-products').on('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () {
            fetchCatalog(1, false);
        }, 320);
    });

    // Clear All
    $('.filter-btns .clear').on('click', function () {
        $('.filter-container .filter').removeClass('active');
        $('.filter-container .filter[data-slug="all"]').addClass('active');
        $('#search-products').val('');
        currentSort = 'newest';
        $('#sort-by').text('Newest First');
        fetchCatalog(1, false);
    });

    // Mobile Show Results button
    $('.filter-btns .results').on('click', function () {
        if (window.innerWidth <= 900) {
            $('#mobile-filter-toggle').prop('checked', false);
        }
        fetchCatalog(1, false);
    });

    // Sorting across full catalog
    $('.sorting p').on('click', function () {
        currentSort = $(this).data('find') || 'newest';
        let label = $(this).data('attr') || 'Newest First';
        $('#sort-by').text(label);
        $('.sorting').hide();
        fetchCatalog(1, false);
    });

    // Toggle sort dropdown
    $('.sort-by-heading').on('click', function (e) {
        e.stopPropagation();
        $('.sorting').toggle();
    });

    $(document).on('click', function () {
        $('.sorting').hide();
    });

    // Sync UI controls when navigating browser history
    window.addEventListener('popstate', function () {
        let urlParams = new URLSearchParams(window.location.search);
        let catParam = (urlParams.get('category') || 'all').toLowerCase().trim();
        let searchParam = urlParams.get('s') || urlParams.get('search') || '';
        let sortParam = urlParams.get('sort') || 'newest';
        let pageParam = parseInt(urlParams.get('paged'), 10) || 1;

        $('#search-products').val(searchParam);
        currentSort = sortParam;

        $('.filter-container .filter').removeClass('active');
        let $target = $('.filter-container .filter[data-slug="' + catParam + '"]');
        if ($target.length) $target.addClass('active');
        else $('.filter-container .filter[data-slug="all"]').addClass('active');

        fetchCatalog(pageParam, false);
    });

})(jQuery);
