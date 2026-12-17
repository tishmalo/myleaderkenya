// Source Blade: resources/views/landing.blade.php

// The hero fills the screen below the menu; tell the CSS how tall the menu is.
(function () {
    function setHeroOffset() {
        var hero = document.querySelector('.hero');
        if (!hero) return;
        var top = Math.max(0, Math.round(hero.getBoundingClientRect().top + window.scrollY));
        document.documentElement.style.setProperty('--hero-offset', top + 'px');
    }
    setHeroOffset();
    document.addEventListener('DOMContentLoaded', setHeroOffset);
    window.addEventListener('load', setHeroOffset);
    window.addEventListener('resize', setHeroOffset);
})();
function readLandingJson(value, fallback) {
    if (!value) return fallback;

    try {
        return JSON.parse(value);
    } catch (error) {
        return fallback;
    }
};

function readLandingPageConfig() {
    var el = document.getElementById('landing-page-config');

    if (!el) {
        return { countyLabels: [], countyData: [], genderData: [0, 0, 0], authErrorTab: '' };
    }

    return {
        countyLabels: readLandingJson(el.dataset.countyLabels, []),
        countyData: readLandingJson(el.dataset.countyData, []),
        genderData: readLandingJson(el.dataset.genderData, [0, 0, 0]),
        authErrorTab: el.dataset.authErrorTab || ''
    };
};

window.LandingPageConfig = readLandingPageConfig();
/* -- MODAL -- */
window.openModal = function openModal(tab) {
    document.getElementById('authModal').classList.add('open');
    document.body.style.overflow = 'hidden';
    if (tab) switchTab(tab);
};
window.closeModal = function closeModal() {
    document.getElementById('authModal').classList.remove('open');
    document.body.style.overflow = '';
};
window.handleBackdropClick = function handleBackdropClick(e) {
    if (e.target === document.getElementById('authModal')) closeModal();
};
window.switchTab = function switchTab(tab) {
    document.querySelectorAll('.auth-tab').forEach(function(t){ t.classList.remove('active'); });
    document.querySelectorAll('.auth-form-panel').forEach(function(p){ p.classList.remove('active'); });

    var tabButton = document.getElementById('tab-' + tab);
    var panel = document.getElementById('panel-' + tab);
    if (tabButton) tabButton.classList.add('active');
    if (panel) panel.classList.add('active');
};
document.addEventListener('keydown', function(e){ if (e.key === 'Escape') closeModal(); });
document.addEventListener('DOMContentLoaded', function(){
    var authTab = new URLSearchParams(window.location.search).get('auth');
    if (authTab === 'login' || authTab === 'register') openModal(authTab);
});

document.addEventListener('DOMContentLoaded', function(){
    if (window.LandingPageConfig && window.LandingPageConfig.authErrorTab) {
        openModal(window.LandingPageConfig.authErrorTab);
    }
});

/* -- PASSWORD UTILITIES -- */
window.togglePwd = function togglePwd(id, btn) {
    var input = document.getElementById(id);
    var icon  = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
};
window.modalPwdStrength = function modalPwdStrength(val) {
    var fill  = document.getElementById('modal-pwd-fill');
    var label = document.getElementById('modal-pwd-label');
    if (!val) { fill.style.width='0%'; label.textContent=''; return; }
    var score = 0;
    if (val.length >= 8)           score++;
    if (val.length >= 12)          score++;
    if (/[A-Z]/.test(val))         score++;
    if (/[0-9]/.test(val))         score++;
    if (/[^A-Za-z0-9]/.test(val))  score++;
    var levels = [
        { pct:'20%', color:'#BB0000', text:'Very weak'   },
        { pct:'40%', color:'#e05a00', text:'Weak'        },
        { pct:'60%', color:'#d4a017', text:'Fair'        },
        { pct:'80%', color:'#00A86B', text:'Strong'      },
        { pct:'100%',color:'#00cc88', text:'Very strong' },
    ];
    var lvl = levels[Math.min(score, 4)];
    fill.style.width      = lvl.pct;
    fill.style.background = lvl.color;
    label.textContent     = lvl.text;
    label.style.color     = lvl.color;
};

/* Aspirant image carousel */
(function(){
    var carousel = document.querySelector('[data-aspirant-carousel]');
    if (!carousel) return;

    var endpoint = carousel.dataset.endpoint;
    var allAspirantsUrl = carousel.dataset.allAspirantsUrl || '/aspirants';
    var empty = carousel.querySelector('[data-aspirant-empty]');
    var slides = [];
    var pending = [];
    var current = 0;
    var nextPageUrl = endpoint;
    var isLoading = false;
    var timer = null;

    function createCard(aspirant) {
        var card = document.createElement('a');
        card.href = aspirant.url;
        card.className = 'aspirant-card';

        var image = document.createElement('img');
        image.src = aspirant.image_url;
        image.alt = aspirant.name;
        image.loading = 'lazy';
        image.decoding = 'async';

        var body = document.createElement('div');
        body.className = 'aspirant-card-body';

        var name = document.createElement('div');
        name.className = 'aspirant-name';
        name.textContent = aspirant.name;

        var position = document.createElement('div');
        position.className = 'aspirant-position';
        position.textContent = [aspirant.position || 'Aspirant', aspirant.area].filter(Boolean).join(', ');

        body.appendChild(name);
        body.appendChild(position);

        if (aspirant.party) {
            var party = document.createElement('div');
            party.className = 'aspirant-party';
            party.textContent = aspirant.party;
            body.appendChild(party);
        }
        card.appendChild(image);
        card.appendChild(body);

        return card;
    }

    function createAllAspirantsLink() {
        var link = document.createElement('a');
        link.href = allAspirantsUrl;
        link.className = 'aspirant-view-all';
        link.innerHTML = 'View All Aspirants <i class="fas fa-arrow-right"></i>';
        return link;
    }

    function appendSlide(items) {
        var slide = document.createElement('div');
        slide.className = 'aspirant-slide' + (slides.length === 0 ? ' active' : '');
        slide.dataset.aspirantSlide = '';

        var grid = document.createElement('div');
        grid.className = 'aspirant-slide-grid';
        items.forEach(function (aspirant) {
            grid.appendChild(createCard(aspirant));
        });

        slide.appendChild(grid);
        slide.appendChild(createAllAspirantsLink());
        carousel.appendChild(slide);
        slides.push(slide);
    }

    function appendAspirants(items) {
        if (!items.length && slides.length === 0 && empty) {
            empty.querySelector('.banner-tagline').textContent = 'Your Kadi = Your Power';
            return;
        }

        if (empty) empty.remove();
        pending = pending.concat(items);

        while (pending.length >= 2) {
            appendSlide(pending.splice(0, 2));
        }

        if (!nextPageUrl && pending.length > 0) {
            appendSlide(pending.splice(0, 2));
        }

        startTimer();
    }

    function loadNextPage() {
        if (!nextPageUrl || isLoading) return;

        isLoading = true;
        fetch(nextPageUrl, { headers: { 'Accept': 'application/json' } })
            .then(function (response) { return response.json(); })
            .then(function (data) {
                nextPageUrl = data.next_page_url;
                appendAspirants(data.data || []);
            })
            .catch(function () {
                if (empty) empty.querySelector('.banner-tagline').textContent = 'Featured aspirants unavailable';
            })
            .finally(function () {
                isLoading = false;
            });
    }

    function showSlide(index) {
        if (slides.length <= 1) return;

        slides[current].classList.remove('active');
        current = (index + slides.length) % slides.length;
        slides[current].classList.add('active');

        if (nextPageUrl && current >= slides.length - 3) {
            loadNextPage();
        }
    }

    function startTimer() {
        if (timer || slides.length <= 1) return;

        timer = setInterval(function(){
            showSlide(current + 1);
        }, 10000);
    }

    function startWhenReady() {
        loadNextPage();
    }

    if ('IntersectionObserver' in window) {
        var aspirantObserver = new IntersectionObserver(function(entries, observer) {
            entries.forEach(function(entry) {
                if (!entry.isIntersecting) return;
                observer.disconnect();
                startWhenReady();
            });
        }, { rootMargin: '500px 0px' });
        aspirantObserver.observe(carousel);
    } else if ('requestIdleCallback' in window) {
        requestIdleCallback(startWhenReady, { timeout: 2500 });
    } else {
        window.setTimeout(startWhenReady, 1400);
    }
})();
/* -- HERO SLIDER -- */
(function(){
    var slides = document.querySelectorAll('.hero-slide');
    var dotsEl = document.getElementById('slider-dots');
    var cur = 0, total = slides.length, timer = null;
    if (!total) return;
    for (var i = 0; i < total; i++) {
        var d = document.createElement('button');
        d.className   = 'slider-dot' + (i === 0 ? ' active' : '');
        d.setAttribute('aria-label', 'Slide ' + (i+1));
        d.dataset.index = i;
        d.addEventListener('click', function(){ goTo(parseInt(this.dataset.index)); resetTimer(); });
        dotsEl.appendChild(d);
    }
    function loadSlideBg(slide) {
        if (!slide || !slide.dataset.bg) return;
        slide.style.backgroundImage = "url('" + slide.dataset.bg + "')";
        delete slide.dataset.bg;
    }

    function hydrateDeferredSlides() {
        slides.forEach(loadSlideBg);
    }

    function goTo(idx) {
        loadSlideBg(slides[(idx + total) % total]);
        slides[cur].classList.remove('active');
        dotsEl.querySelectorAll('.slider-dot')[cur].classList.remove('active');
        cur = (idx + total) % total;
        slides[cur].classList.add('active');
        dotsEl.querySelectorAll('.slider-dot')[cur].classList.add('active');
    }
    function resetTimer(){ clearInterval(timer); timer = setInterval(function(){ goTo(cur+1); }, 5000); }
    loadSlideBg(slides[0]);
    if ('requestIdleCallback' in window) requestIdleCallback(hydrateDeferredSlides, { timeout: 2200 });
    else window.setTimeout(hydrateDeferredSlides, 1200);
    resetTimer();
    var hero = document.querySelector('.hero');
    if (hero) {
        hero.addEventListener('mouseenter', function(){ clearInterval(timer); });
        hero.addEventListener('mouseleave', resetTimer);
    }
})();

/* CHARTS */
(function(){
    var chartScriptPromise = null;
    var chartsStarted = false;

    function loadChartScript() {
        if (window.Chart) return Promise.resolve();
        if (chartScriptPromise) return chartScriptPromise;

        chartScriptPromise = new Promise(function(resolve, reject) {
            var script = document.createElement('script');
            script.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js';
            script.async = true;
            script.onload = resolve;
            script.onerror = reject;
            document.head.appendChild(script);
        });

        return chartScriptPromise;
    }

    function chartTheme() {
        return window.mlkChartTheme ? window.mlkChartTheme() : { text: 'rgba(245,245,240,0.55)', grid: 'rgba(255,255,255,0.04)', axis: 'rgba(255,255,255,0.06)', muted: 'rgba(245,245,240,0.15)', surface: '#161616' };
    }

    // Recolour axis text, grid lines and the legend when the theme changes.
    function restyleCharts(countyChart, genderChart) {
        var t = chartTheme();
        if (countyChart) {
            ['x', 'y'].forEach(function (axis) {
                var scale = countyChart.options.scales[axis];
                scale.ticks.color = t.text;
                scale.border.color = t.axis;
                if (axis === 'y') scale.grid.color = t.grid;
            });
            countyChart.update('none');
        }
        if (genderChart) {
            genderChart.data.datasets[0].backgroundColor[2] = t.muted;
            genderChart.data.datasets[0].borderColor = t.surface;
            genderChart.options.plugins.legend.labels.color = t.text;
            genderChart.update('none');
        }
    }

    function initCharts() {
        if (chartsStarted) return;
        var countyCanvas = document.getElementById('countyChart');
        var genderCanvas = document.getElementById('genderChart');
        if (!countyCanvas || !genderCanvas) return;

        chartsStarted = true;
        loadChartScript().then(function(){
            var countyChart = new Chart(countyCanvas, {
                type: 'bar',
                data: {
                    labels: window.LandingPageConfig.countyLabels || [],
                    datasets: [{
                        label: 'Confirmed Voters',
                        data:  window.LandingPageConfig.countyData || [],
                        backgroundColor: function(ctx) {
                            var chart = ctx.chart, c = chart.ctx, ca = chart.chartArea;
                            if (!ca) return '#006600';
                            var g = c.createLinearGradient(0, ca.top, 0, ca.bottom);
                            g.addColorStop(0, '#BB0000'); g.addColorStop(1, '#006600');
                            return g;
                        },
                        borderRadius: 6, borderSkipped: false,
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, grid: { color: chartTheme().grid }, ticks: { color: chartTheme().text, font: { size:12, family:'Barlow' } }, border: { color: chartTheme().axis } },
                        x: { grid: { display: false },            ticks: { color: chartTheme().text, font: { size:11, family:'Barlow' } }, border: { color: chartTheme().axis } }
                    }
                }
            });

            var genderChart = new Chart(genderCanvas, {
                type: 'doughnut',
                data: {
                    labels: ['Male','Female','Other / Not Specified'],
                    datasets: [{ data: window.LandingPageConfig.genderData || [0,0,0], backgroundColor: ['#BB0000','#00A86B',chartTheme().muted], borderWidth: 3, borderColor: chartTheme().surface, hoverOffset: 8 }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false, cutout: '68%',
                    plugins: { legend: { position: 'bottom', labels: { color: chartTheme().text, padding: 24, font: { size:13, family:'Barlow' }, usePointStyle: true, pointStyleWidth: 10 } } }
                }
            });

            window.addEventListener('mlk:themechange', function () { restyleCharts(countyChart, genderChart); });
            if (window.__setChartRefs) window.__setChartRefs(countyChart, genderChart);
        }).catch(function(){
            chartsStarted = false;
        });
    }

    function watchCharts() {
        var analytics = document.getElementById('analytics');
        if (!analytics) return;

        if ('IntersectionObserver' in window) {
            var chartObserver = new IntersectionObserver(function(entries, observer) {
                entries.forEach(function(entry) {
                    if (!entry.isIntersecting) return;
                    observer.disconnect();
                    initCharts();
                });
            }, { rootMargin: '400px 0px' });
            chartObserver.observe(analytics);
        } else if ('requestIdleCallback' in window) {
            requestIdleCallback(initCharts, { timeout: 3000 });
        } else {
            window.setTimeout(initCharts, 1800);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', watchCharts, { once: true });
    } else {
        watchCharts();
    }
})();
/* -- LIVE STATS -- */
(function(){
    function animateTo(el, newVal) {
        var start = parseInt(el.dataset.raw || el.textContent.replace(/,/g,'')) || 0;
        var end   = parseInt(newVal) || 0;
        if (start === end) return;
        el.dataset.raw = start;
        var dur = 900, startTs = performance.now();
        function step(now) {
            var p = Math.min((now - startTs) / dur, 1);
            var e = 1 - Math.pow(1 - p, 3);
            el.textContent = Math.round(start + (end - start) * e).toLocaleString();
            if (p < 1) requestAnimationFrame(step);
            else { el.textContent = end.toLocaleString(); el.dataset.raw = end; }
        }
        requestAnimationFrame(step);
    }
    var STAT_MAP = { 'live-confirmed-voters':'confirmedVoters', 'live-total-users':'totalUsers', 'live-total-messages':'totalMessages', 'live-stations':'stationsCount' };
    var ccRef = null, gcRef = null;
    window.__setChartRefs = function(c, g){ ccRef = c; gcRef = g; };

    async function poll() {
        try {
            var res = await fetch('/api/stats/live', { headers: { 'Accept':'application/json', 'X-Requested-With':'XMLHttpRequest' } });
            if (!res.ok) return;
            var data = await res.json();
            for (var id in STAT_MAP) { var el = document.getElementById(id); if (el && data[STAT_MAP[id]] !== undefined) animateTo(el, data[STAT_MAP[id]]); }
            var avgEl = document.getElementById('live-avg-age');
            if (avgEl && data.avgAge != null) avgEl.textContent = data.avgAge;
            if (ccRef && data.countyLabels && data.countyData) { ccRef.data.labels = data.countyLabels; ccRef.data.datasets[0].data = data.countyData; ccRef.update('none'); }
            if (gcRef && data.genderData)  { gcRef.data.datasets[0].data = data.genderData; gcRef.update('none'); }
        } catch(e){}
    }
    setInterval(poll, 10000);
})();
/* Campaign tools carousel */
(function(){
    var carousel = document.querySelector('[data-tools-carousel]');
    if (!carousel) return;

    var previous = document.querySelector('[data-tools-carousel-prev]');
    var next = document.querySelector('[data-tools-carousel-next]');

    function scrollAmount() {
        var card = carousel.querySelector('.landing-tool-card');
        if (!card) return carousel.clientWidth;
        return card.getBoundingClientRect().width + 18;
    }

    if (previous) {
        previous.addEventListener('click', function(){
            carousel.scrollBy({ left: -scrollAmount(), behavior: 'smooth' });
        });
    }

    if (next) {
        next.addEventListener('click', function(){
            carousel.scrollBy({ left: scrollAmount(), behavior: 'smooth' });
        });
    }

    function openFeatureRequestModal(id) {
        var modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('ct-modal-open');
        var focusTarget = modal.querySelector('input, textarea, button');
        if (focusTarget) focusTarget.focus();
    }

    function closeFeatureRequestModal(modal) {
        if (!modal) return;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('ct-modal-open');
    }

    document.querySelectorAll('[data-feature-request-open]').forEach(function(button) {
        button.addEventListener('click', function() {
            openFeatureRequestModal(button.dataset.featureRequestOpen);
        });
    });

    document.querySelectorAll('[data-feature-request-close]').forEach(function(button) {
        button.addEventListener('click', function() {
            closeFeatureRequestModal(button.closest('.ct-request-modal'));
        });
    });

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeFeatureRequestModal(document.querySelector('.ct-request-modal.is-open'));
        }
    });
})();

window.checkModalPasswordMatch = function checkModalPasswordMatch() {
    const password = document.getElementById('modal-reg-pwd');
    const confirmation = document.getElementById('modal-reg-pwd2');
    const status = document.getElementById('modal-pwd-match');
    if (!password || !confirmation || !status) return;
    const matches = !confirmation.value || password.value === confirmation.value;
    confirmation.setCustomValidity(matches ? '' : 'Passwords do not match.');
    status.textContent = !confirmation.value ? '' : (matches ? 'Passwords match.' : 'Passwords do not match.');
    status.style.color = matches ? '#34d399' : '#f87171';
};

document.addEventListener('DOMContentLoaded', function () {
    const email = document.getElementById('modal-reg-email');
    const status = document.getElementById('modal-email-status');
    const password = document.getElementById('modal-reg-pwd');
    if (password) password.addEventListener('input', window.checkModalPasswordMatch);
    if (!email || !status) return;
    let timer;
    email.addEventListener('input', function () {
        clearTimeout(timer);
        email.setCustomValidity('');
        const value = email.value.trim().toLowerCase();
        if (!value || !email.validity.valid) { status.textContent = ''; return; }
        status.textContent = 'Checking email...';
        timer = setTimeout(async function () {
            try {
                const token = email.form.querySelector('input[name="_token"]').value;
                const response = await fetch('/aspirants/email-availability', {method: 'POST', headers: {'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':token}, body: JSON.stringify({email:value})});
                const result = await response.json();
                if (email.value.trim().toLowerCase() !== value) return;
                email.setCustomValidity(result.available ? '' : result.message);
                status.textContent = result.message;
                status.style.color = result.available ? '#34d399' : '#f87171';
            } catch (_) { status.textContent = ''; }
        }, 450);
    });
});

/* Poll share: copy-to-clipboard buttons (homepage + shared poll page) */
document.addEventListener('click', function (event) {
    var btn = event.target.closest('[data-poll-copy-link]');
    if (!btn) return;
    event.preventDefault();

    var url = btn.getAttribute('data-poll-copy-link');
    function done(ok) {
        var original = btn.innerHTML;
        var previousState = btn.dataset.copiedOriginal;
        btn.dataset.copiedOriginal = original;
        btn.innerHTML = ok
            ? '<i class="fas fa-check" aria-hidden="true"></i> Link copied'
            : '<i class="fas fa-check" aria-hidden="true"></i> Copied';
        window.setTimeout(function () {
            if (btn.dataset.copiedOriginal === original) btn.innerHTML = original;
        }, 2200);
    }

    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(function () { done(true); }, function () { window.prompt('Copy this poll link:', url); });
    } else {
        window.prompt('Copy this poll link:', url);
    }
});
