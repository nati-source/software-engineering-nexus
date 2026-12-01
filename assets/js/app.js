/**
 * Software Engineering Department Hub - Vanilla JavaScript UI Enhancements
 *
 * Strictly focused on simple UX helpers:
 * 1. Mobile navigation menu toggle & alert dismissal
 * 2. Registration role -> year_level field toggle & password confirmation check
 * 3. Client-side 5 MB / extension check before material file upload
 * 4. Live client-side search/filter for displayed cards and table rows
 * 5. Confirmation prompts on destructive/important actions
 * 6. Demo credential quick-fill buttons on login.php
 */

document.addEventListener('DOMContentLoaded', function () {
    initNavToggle();
    initAlertDismiss();
    initRegisterForm();
    initUploadValidation();
    initLiveFilters();
    initConfirmPrompts();
    initDemoLoginButtons();
    initSimpleTabs();
});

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

function initRegisterForm() {
    var roleSelect = document.getElementById('reg-role');
    var yearGroup = document.getElementById('year-level-group');
    var yearSelect = document.getElementById('reg-year-level');
    var yearNote = document.getElementById('year-level-note');
    var regForm = document.getElementById('register-form');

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
                    yearNote.textContent = 'Optional for senior mentors (typically Year 4 or 5).';
                }
            } else {
                yearGroup.classList.remove('is-hidden');
                yearSelect.required = true;
                if (yearNote) {
                    yearNote.textContent = 'Required for students (Year 1 to Year 5).';
                }
            }
        };
        roleSelect.addEventListener('change', syncYearField);
        syncYearField();
    }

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
                    errorBox.textContent = 'Passwords do not match. Please re-enter them carefully.';
                    errorBox.classList.remove('is-hidden');
                }
                confirmPass.focus();
            }
        });
    }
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

    var showUploadError = function (msg) {
        if (errorBox) {
            errorBox.textContent = msg;
            errorBox.classList.remove('is-hidden');
        }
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
