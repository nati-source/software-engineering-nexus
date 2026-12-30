/**
 * Se Nexus — Software Engineering Department Hub (Vanilla JS)
 *
 * UI enhancements & staged animation orchestration:
 * 1. Light/Dark theme switcher persisted in localStorage
 * 2. Scroll-triggered staged section/card reveals (IntersectionObserver)
 * 3. Smooth numeric count-up for KPI metric cards
 * 4. Mobile navigation menu toggle & alert dismissal
 * 5. Password visibility toggle on auth forms
 * 6. Registration role -> year_level field toggle & password confirmation check
 * 7. Client-side 5 MB / extension check before material file upload
 * 8. Live client-side search/filter, confirmation prompts & demo fill buttons
 */

document.addEventListener('DOMContentLoaded', function () {
    initThemeToggle();
    initStagedScrollReveals();
    initCountUps();
    initNavToggle();
    initAlertDismiss();
    initPasswordToggles();
    initRegisterForm();
    initProfilePasswordFeedback();
    initUploadValidation();
    initLiveFilters();
    initConfirmPrompts();
    initDemoLoginButtons();
    initSimpleTabs();
});

function initThemeToggle() {
    var root = document.documentElement;
    var btn = document.querySelector('[data-theme-toggle]');
    var saved = null;

    try {
        saved = window.localStorage.getItem('senexus_theme');
    } catch (err) {
        saved = null;
    }

    if (saved === 'dark') {
        root.classList.add('dark');
    }

    if (!btn) {
        return;
    }

    var syncIcon = function () {
        var isDark = root.classList.contains('dark');
        btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
        btn.setAttribute('title', isDark ? 'Switch to light theme' : 'Switch to dark theme');
        var sunIcon = btn.querySelector('[data-icon-sun]');
        var moonIcon = btn.querySelector('[data-icon-moon]');
        if (sunIcon && moonIcon) {
            sunIcon.classList.toggle('is-hidden', !isDark);
            moonIcon.classList.toggle('is-hidden', isDark);
        }
    };

    syncIcon();

    btn.addEventListener('click', function () {
        root.classList.toggle('dark');
        var next = root.classList.contains('dark') ? 'dark' : 'light';
        try {
            window.localStorage.setItem('senexus_theme', next);
        } catch (err) {
            // Ignore storage restrictions
        }
        syncIcon();
    });
}

function initStagedScrollReveals() {
    var nodes = document.querySelectorAll('.scroll-stage');
    if (nodes.length === 0) {
        return;
    }

    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduced || !('IntersectionObserver' in window)) {
        nodes.forEach(function (el) {
            el.classList.add('is-visible');
        });
        return;
    }

    var observer = new IntersectionObserver(
        function (entries, obs) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.remove('is-pending-reveal');
                    entry.target.classList.add('is-visible');
                    obs.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.08, rootMargin: '0px 0px -24px 0px' }
    );

    nodes.forEach(function (el) {
        var rect = el.getBoundingClientRect();
        if (rect.top < window.innerHeight * 0.92) {
            el.classList.add('is-visible');
        } else {
            el.classList.add('is-pending-reveal');
            observer.observe(el);
        }
    });
}

function initCountUps() {
    var counters = document.querySelectorAll('[data-countup]');
    if (counters.length === 0) {
        return;
    }

    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduced) {
        return;
    }

    counters.forEach(function (el, idx) {
        var target = parseInt(el.textContent.trim(), 10);
        if (isNaN(target) || target <= 0) {
            return;
        }
        var duration = 420;
        var delay = idx * 70;
        el.textContent = '0';

        window.setTimeout(function () {
            var start = null;
            var step = function (ts) {
                if (!start) {
                    start = ts;
                }
                var progress = Math.min((ts - start) / duration, 1);
                var eased = 1 - Math.pow(1 - progress, 3);
                el.textContent = String(Math.round(target * eased));
                if (progress < 1) {
                    window.requestAnimationFrame(step);
                } else {
                    el.textContent = String(target);
                }
            };
            window.requestAnimationFrame(step);
        }, delay);
    });
}

function initNavToggle() {
    var toggle = document.querySelector('[data-nav-toggle]');
    var nav = document.getElementById('primary-nav');
    if (!toggle || !nav) {
        return;
    }
    toggle.addEventListener('click', function () {
        var isOpen = nav.classList.toggle('is-open');
        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
}

function initAlertDismiss() {
    document.querySelectorAll('[data-dismiss-alert]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var alertBox = btn.closest('.alert');
            if (alertBox) {
                alertBox.remove();
            }
        });
    });
}

function initPasswordToggles() {
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        var targetId = btn.getAttribute('data-toggle-password');
        var input = document.getElementById(targetId);
        if (!input) {
            return;
        }

        btn.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            var eyeOn = btn.querySelector('[data-eye-show]');
            var eyeOff = btn.querySelector('[data-eye-hide]');
            if (eyeOn && eyeOff) {
                eyeOn.classList.toggle('is-hidden', show);
                eyeOff.classList.toggle('is-hidden', !show);
            }
        });
    });
}


function initRegisterForm() {
    var roleSelect = document.getElementById('reg-role');
    var yearGroup = document.getElementById('year-level-group');
    var yearSelect = document.getElementById('reg-year-level');
    var yearNote = document.getElementById('year-level-note');
    var regForm = document.getElementById('register-form');

    // Existing role and year-level functionality
    if (roleSelect && yearGroup && yearSelect) {
        var syncYearField = function () {
            var role = roleSelect.value;

            if (role === 'teacher') {
                yearGroup.classList.add('is-hidden');
                yearSelect.required = false;
                yearSelect.value = '';
            } else if (role === 'senior_mentor') {
                yearGroup.classList.remove('is-hidden');
                yearSelect.required = false;

                if (yearNote) {
                    yearNote.textContent =
                        'Optional for senior mentors (typically Year 4 or 5).';
                }
            } else {
                yearGroup.classList.remove('is-hidden');
                yearSelect.required = true;

                if (yearNote) {
                    yearNote.textContent =
                        'Required for students (Year 1 to Year 5).';
                }
            }
        };

        roleSelect.addEventListener('change', syncYearField);
        syncYearField();
    }

    // New: password feedback while typing
    var livePass = document.getElementById('reg-password');
    var liveConfirmPass = document.getElementById('reg-password-confirm');
    var liveErrorBox = document.getElementById('reg-client-error');

    var updatePasswordFeedback = function () {
        if (!livePass || !liveConfirmPass || !liveErrorBox) {
            return;
        }

        if (liveConfirmPass.value === '') {
            liveErrorBox.textContent = '';
            liveErrorBox.classList.add('is-hidden');
            return;
        }

        if (livePass.value !== liveConfirmPass.value) {
            liveErrorBox.textContent = 'Passwords do not match.';
            liveErrorBox.classList.remove('is-hidden');
        } else {
            liveErrorBox.textContent = '';
            liveErrorBox.classList.add('is-hidden');
        }
    };

    if (livePass && liveConfirmPass) {
        livePass.addEventListener('input', updatePasswordFeedback);
        liveConfirmPass.addEventListener('input', updatePasswordFeedback);
    }

    // Existing: validate passwords when submitting the form
    if (regForm) {
        regForm.addEventListener('submit', function (event) {
            var pass = document.getElementById('reg-password');
            var confirmPass = document.getElementById('reg-password-confirm');
            var errorBox = document.getElementById('reg-client-error');

            if (errorBox) {
                errorBox.textContent = '';
                errorBox.classList.add('is-hidden');
            }

            if (pass && confirmPass && pass.value !== confirmPass.value) {
                event.preventDefault();

                if (errorBox) {
                    errorBox.textContent =
                        'Passwords do not match. Please re-enter them carefully.';
                    errorBox.classList.remove('is-hidden');
                }

                confirmPass.focus();
            }
        });
    }
}


function initProfilePasswordFeedback() {
    var newPassword = document.getElementById('new-password');
    var confirmPassword = document.getElementById('confirm-password');
    var feedback = document.getElementById('profile-password-feedback');

    if (!newPassword || !confirmPassword || !feedback) {
        return;
    }

    var updateFeedback = function () {
        if (confirmPassword.value === '') {
            feedback.textContent = '';
            feedback.classList.add('is-hidden');
            return;
        }

        if (newPassword.value !== confirmPassword.value) {
            feedback.textContent = 'New passwords do not match.';
            feedback.classList.remove('is-hidden');
        } else {
            feedback.textContent = 'Passwords match.';
            feedback.classList.remove('is-hidden');
        }
    };

    newPassword.addEventListener('input', updateFeedback);
    confirmPassword.addEventListener('input', updateFeedback);
}

function initUploadValidation() {
    var form = document.querySelector('[data-upload-form]');
    if (!form) {
        return;
    }

    var fileInput = form.querySelector('input[type="file"]');
    var errorBox = form.querySelector('[data-upload-error]');
    var fileInfo = form.querySelector('[data-upload-info]');
    var maxBytes = 5 * 1024 * 1024;
    var allowedExts = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt', 'zip', 'png', 'jpg'];

    if (!fileInput) {
        return;
    }

    var showUploadError = function (msg) {
        if (errorBox) {
            errorBox.textContent = msg;
            errorBox.classList.remove('is-hidden');
        }
    };

    var validateSelectedFile = function () {
        if (errorBox) {
            errorBox.textContent = '';
            errorBox.classList.add('is-hidden');
        }
        if (fileInfo) {
            fileInfo.textContent = '';
        }

        if (!fileInput.files || fileInput.files.length === 0) {
            return true;
        }

        var file = fileInput.files[0];
        var parts = file.name.split('.');
        var ext = parts.length > 1 ? parts.pop().toLowerCase() : '';
        var sizeMB = (file.size / (1024 * 1024)).toFixed(2);

        if (fileInfo) {
            fileInfo.textContent = 'Selected: ' + file.name + ' (' + sizeMB + ' MB)';
        }

        if (allowedExts.indexOf(ext) === -1) {
            showUploadError('Unsupported file type (.' + ext + '). Allowed: ' + allowedExts.join(', '));
            return false;
        }

        if (file.size > maxBytes) {
            showUploadError('File is ' + sizeMB + ' MB. Maximum upload size is 5.00 MB.');
            return false;
        }

        if (file.size === 0) {
            showUploadError('Selected file is empty (0 bytes).');
            return false;
        }

        return true;
    };

    fileInput.addEventListener('change', validateSelectedFile);

    form.addEventListener('submit', function (event) {
        if (!fileInput.files || fileInput.files.length === 0) {
            event.preventDefault();
            showUploadError('Please select a file before uploading.');
            return;
        }
        if (!validateSelectedFile()) {
            event.preventDefault();
        }
    });
}

function initLiveFilters() {
    document.querySelectorAll('[data-live-filter]').forEach(function (input) {
        var targetSelector = input.getAttribute('data-live-filter');
        var container = document.querySelector(targetSelector);
        if (!container) {
            return;
        }
        var emptyNotice = document.querySelector(input.getAttribute('data-empty-notice') || '');

        input.addEventListener('input', function () {
            var query = input.value.trim().toLowerCase();
            var items = container.querySelectorAll('[data-filter-item]');
            var visibleCount = 0;

            items.forEach(function (item) {
                var haystack = (item.getAttribute('data-filter-text') || item.textContent || '').toLowerCase();
                var matches = query === '' || haystack.indexOf(query) !== -1;
                item.classList.toggle('is-hidden', !matches);
                if (matches) {
                    visibleCount++;
                }
            });

            if (emptyNotice) {
                emptyNotice.classList.toggle('is-hidden', visibleCount > 0 || items.length === 0);
            }
        });
    });
}

function initConfirmPrompts() {
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        var msg = el.getAttribute('data-confirm') || 'Are you sure?';
        if (el.tagName === 'FORM') {
            el.addEventListener('submit', function (event) {
                if (!window.confirm(msg)) {
                    event.preventDefault();
                }
            });
        } else {
            el.addEventListener('click', function (event) {
                if (!window.confirm(msg)) {
                    event.preventDefault();
                }
            });
        }
    });
}

function initDemoLoginButtons() {
    var idInput = document.getElementById('login_identifier');
    var passInput = document.getElementById('login_password');
    if (!idInput || !passInput) {
        return;
    }

    document.querySelectorAll('[data-demo-email]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            idInput.value = btn.getAttribute('data-demo-email') || '';
            passInput.value = btn.getAttribute('data-demo-pass') || '';
            idInput.focus();
        });
    });
}

function initSimpleTabs() {
    document.querySelectorAll('[data-tab-group]').forEach(function (group) {
        var buttons = group.querySelectorAll('[data-tab-btn]');
        var panels = group.querySelectorAll('[data-tab-panel]');
        if (buttons.length === 0 || panels.length === 0) {
            return;
        }

        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var target = btn.getAttribute('data-tab-btn');
                buttons.forEach(function (b) {
                    b.classList.toggle('active', b === btn);
                });
                panels.forEach(function (panel) {
                    panel.classList.toggle('is-hidden', panel.getAttribute('data-tab-panel') !== target);
                });
            });
        });
    });
}
