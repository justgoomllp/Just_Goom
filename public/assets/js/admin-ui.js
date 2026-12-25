(function () {
    var body = document.body;
    if (!body.classList.contains('admin-app')) {
        return;
    }

    var fullscreen = document.getElementById('adminFullscreen');
    if (fullscreen) {
        fullscreen.addEventListener('click', function (event) {
            event.preventDefault();
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen();
            } else if (document.exitFullscreen) {
                document.exitFullscreen();
            }
        });
    }

    var sidebar = document.getElementById('sidebar');
    var menuToggle = document.getElementById('adminMenuToggle');
    var sidebarBackdrop = document.getElementById('adminSidebarBackdrop');

    function isMobileNav() {
        return window.matchMedia('(max-width: 991.98px)').matches;
    }

    function closeMobileSidebar() {
        body.classList.remove('admin-sidebar-open');
        if (sidebar) {
            sidebar.classList.remove('active');
        }
        if (sidebarBackdrop) {
            sidebarBackdrop.hidden = true;
        }
    }

    function openMobileSidebar() {
        body.classList.add('admin-sidebar-open');
        if (sidebar) {
            sidebar.classList.add('active');
        }
        if (sidebarBackdrop) {
            sidebarBackdrop.hidden = false;
        }
    }

    if (menuToggle) {
        menuToggle.addEventListener('click', function (event) {
            event.preventDefault();
            if (isMobileNav()) {
                if (body.classList.contains('admin-sidebar-open')) {
                    closeMobileSidebar();
                } else {
                    openMobileSidebar();
                }
                return;
            }

            closeMobileSidebar();
            body.classList.toggle('sidebar-icon-only');
            document.querySelectorAll('.sidebar-cta').forEach(function (cta) {
                cta.classList.toggle('cta-hide');
            });
        });
    }

    if (sidebarBackdrop) {
        sidebarBackdrop.addEventListener('click', closeMobileSidebar);
    }

    if (sidebar) {
        // Sidebar dropdown groups (e.g. Commission): click the parent to open/close its sub-menu.
        sidebar.querySelectorAll('.admin-nav-dropdown-toggle').forEach(function (toggle) {
            toggle.addEventListener('click', function (event) {
                event.preventDefault();
                var menu = document.querySelector(toggle.getAttribute('href'));
                if (!menu) {
                    return;
                }
                var open = !menu.classList.contains('show');
                sidebar.querySelectorAll('.admin-nav-dropdown-menu.show').forEach(function (other) {
                    if (other !== menu) {
                        other.classList.remove('show');
                        var otherToggle = sidebar.querySelector('.admin-nav-dropdown-toggle[href="#' + other.id + '"]');
                        if (otherToggle) {
                            otherToggle.setAttribute('aria-expanded', 'false');
                            otherToggle.classList.add('collapsed');
                        }
                    }
                });
                menu.classList.toggle('show', open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                toggle.classList.toggle('collapsed', !open);
            });
        });

        sidebar.querySelectorAll('a.nav-link:not(.admin-nav-dropdown-toggle)').forEach(function (link) {
            link.addEventListener('click', function () {
                if (isMobileNav()) {
                    closeMobileSidebar();
                }
            });
        });
    }

    window.addEventListener('resize', function () {
        if (!isMobileNav()) {
            closeMobileSidebar();
        }
    });

    document.addEventListener('change', function (event) {
        var input = event.target;
        if (input.classList.contains('admin-status-toggle-input')) {
            if (input.disabled || !input.form) {
                return;
            }
            if (input.form.closest('table.admin-datatable')) {
                return;
            }
            input.form.submit();
            return;
        }

        if (!input.classList.contains('admin-status-select')) {
            return;
        }
        if (input.disabled || !input.form) {
            return;
        }
        if (input.form.closest('table.admin-datatable')) {
            return;
        }
        if (String(input.value) === String(input.getAttribute('data-current'))) {
            return;
        }

        input.form.submit();
    });

    function syncSidebarActive() {
        var sidebar = document.getElementById('sidebar');
        if (!sidebar) {
            return;
        }

        var path = window.location.pathname.replace(/\/+$/, '') || '/';

        function linkPathOf(link) {
            var href = link.getAttribute('href');
            // "#", "#commissionMenu" etc. are dropdown toggles, never a page.
            if (!href || href.charAt(0) === '#') {
                return null;
            }
            try {
                return new URL(href, window.location.origin).pathname.replace(/\/+$/, '');
            } catch (e) {
                return null;
            }
        }

        function matches(linkPath) {
            return linkPath !== null && linkPath !== '' && (path === linkPath || path.indexOf(linkPath + '/') === 0);
        }

        // Each menu list: only the closest (longest) matching link is active,
        // so /admin/commission/payouts does not also light up /admin/commission.
        sidebar.querySelectorAll('.nav').forEach(function (nav) {
            var items = Array.prototype.filter.call(nav.children, function (item) {
                return item.classList.contains('nav-item')
                    && !item.classList.contains('sidebar-category')
                    && !item.classList.contains('admin-nav-dropdown');
            });
            var best = null;
            var bestLength = -1;

            items.forEach(function (item) {
                var link = item.querySelector('a.nav-link');
                var linkPath = link ? linkPathOf(link) : null;
                if (matches(linkPath) && linkPath.length > bestLength) {
                    best = item;
                    bestLength = linkPath.length;
                }
            });

            items.forEach(function (item) {
                var link = item.querySelector('a.nav-link');
                if (!link) {
                    return;
                }
                var isActive = item === best;
                item.classList.toggle('active', isActive);
                link.classList.toggle('active', isActive);
            });
        });

        // Dropdown groups are active (and open) only when one of their sub-links is.
        sidebar.querySelectorAll('.admin-nav-dropdown').forEach(function (group) {
            var toggle = group.querySelector('.admin-nav-dropdown-toggle');
            var menu = group.querySelector('.admin-nav-dropdown-menu');
            var isActive = !!group.querySelector('.sub-menu .nav-link.active');
            group.classList.toggle('active', isActive);
            if (toggle) {
                toggle.classList.remove('active');
            }
            if (isActive && menu && toggle) {
                menu.classList.add('show');
                toggle.setAttribute('aria-expanded', 'true');
                toggle.classList.remove('collapsed');
            }
        });
    }
    syncSidebarActive();
    window.addEventListener('load', syncSidebarActive);
})();
