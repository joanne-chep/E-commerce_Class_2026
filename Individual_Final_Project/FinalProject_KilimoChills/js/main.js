/*
 * AI Contribution: 10%
 * Independent Contribution: 90%
 *
 * AI-assisted sections:
 * Phone menu implementation
 * Independently developed:
 * package compare bar and numbers that count up
 * Market list that only shows markets in the chosen city
 * Password checklist and quick form hints 
 *Compare bar, number count up, city to market filter
 */

// Mobile menu and the package compare bar
document.addEventListener("DOMContentLoaded", function () {
    // Mobile navigation
    var toggle = document.querySelector(".nav-toggle");
    var nav = document.querySelector(".main-nav");
    if (toggle && nav) {
        toggle.addEventListener("click", function () {
            nav.classList.toggle("open");
            toggle.setAttribute("aria-expanded", nav.classList.contains("open") ? "true" : "false");
        });
    }

    // Tick 2 or 3 packages, then Compare
    var boxes = document.querySelectorAll(".compare-box");
    var bar = document.getElementById("compare-bar");
    if (!boxes.length || !bar) {
        return;
    }
    var countEl = document.getElementById("compare-count");
    var link = document.getElementById("compare-link");

    function refresh() {
        var ids = [];
        boxes.forEach(function (box) {
            if (box.checked) { ids.push(box.value); }
        });
        // Allow at most 3 at a time
        boxes.forEach(function (box) {
            box.disabled = !box.checked && ids.length >= 3;
        });
        countEl.textContent = ids.length;
        link.href = link.dataset.base + "?ids=" + ids.join(",");
        link.classList.toggle("disabled", ids.length < 2);
        bar.classList.toggle("show", ids.length > 0);
        link.setAttribute("aria-disabled", ids.length < 2 ? "true" : "false");
    }

    link.addEventListener("click", function (event) {
        if (link.getAttribute("aria-disabled") === "true") {
            event.preventDefault();
            alert("Select at least two packages to compare.");
        }
    });

    boxes.forEach(function (box) { box.addEventListener("change", refresh); });
    refresh();
});

// Impact counter: numbers count up when they scroll into view
document.addEventListener("DOMContentLoaded", function () {
    var counters = document.querySelectorAll("[data-count]");
    if (!counters.length) { return; }

    function animate(el) {
        var target = parseInt(el.getAttribute("data-count"), 10) || 0;
        var start = null;
        var duration = 1400;
        function step(ts) {
            if (!start) { start = ts; }
            var progress = Math.min((ts - start) / duration, 1);
            var eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = Math.round(target * eased).toLocaleString();
            if (progress < 1) { requestAnimationFrame(step); }
        }
        requestAnimationFrame(step);
    }

    if (!("IntersectionObserver" in window)) { return; }
    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                animate(entry.target);
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.4 });
    counters.forEach(function (el) { observer.observe(el); });
});

// The market list only shows markets in the chosen city
document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll("select[data-market-filter]").forEach(function (citySelect) {
        var marketSelect = document.getElementById(citySelect.getAttribute("data-market-filter"));
        if (!marketSelect) { return; }
        var options = Array.prototype.slice.call(marketSelect.querySelectorAll("option[data-city]"));

        function filter() {
            var city = citySelect.value;
            options.forEach(function (opt) {
                var show = city !== "" && opt.getAttribute("data-city") === city;
                opt.hidden = !show;
                opt.disabled = !show;
                if (!show && opt.selected) { marketSelect.value = ""; }
            });
            marketSelect.disabled = city === "";
        }
        citySelect.addEventListener("change", filter);
        filter();
    });
});
