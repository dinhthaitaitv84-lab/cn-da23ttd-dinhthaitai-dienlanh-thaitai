document.addEventListener('DOMContentLoaded', function () {
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!reduceMotion && 'IntersectionObserver' in window) {
        var motionTargets = document.querySelectorAll([
            '.home-hero',
            '.home-statistics > *',
            '.home-section .section-heading',
            '.home-category-card',
            '.home-consult-card',
            '.home-service-card',
            '.process-step',
            '.home-commitment-card',
            '.home-review-card',
            '.home-cta',
            '.service-page > .section-heading',
            '.service-page > .service-toolbar',
            '.service-category-heading',
            '.service-card',
            '.service-cta',
            '.container > .page-heading',
            '.container > .card',
            '.admin-main > .page-heading',
            '.admin-main > .admin-heading',
            '.admin-main .dashboard-grid > .dashboard-card',
            '.admin-main .table-card',
            '.admin-main .filter-card',
            '.admin-main .report-chart-card',
            '.admin-main > .card',
            '.admin-main > section'
        ].join(','));
        var revealIndexes = new Map();
        var revealObserver = new IntersectionObserver(function (entries, observer) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0, rootMargin: '0px 0px -4% 0px' });

        motionTargets.forEach(function (element) {
            var parent = element.parentElement;
            var index = revealIndexes.get(parent) || 0;
            revealIndexes.set(parent, index + 1);
            element.style.setProperty('--motion-delay', Math.min(index, 4) * 75 + 'ms');
            element.classList.add('motion-reveal');
            revealObserver.observe(element);
        });
    }

    document.querySelectorAll('[data-home-faq] [data-home-faq-toggle]').forEach(function (button) {
        var panel = document.getElementById(button.getAttribute('aria-controls'));
        if (!panel) {
            return;
        }

        button.addEventListener('click', function () {
            var shouldOpen = button.getAttribute('aria-expanded') !== 'true';
            button.setAttribute('aria-expanded', String(shouldOpen));
            button.closest('.home-faq-item').classList.toggle('is-open', shouldOpen);

            if (reduceMotion) {
                panel.hidden = !shouldOpen;
                panel.style.maxHeight = '';
                return;
            }

            if (shouldOpen) {
                panel.hidden = false;
                panel.style.maxHeight = '0px';
                window.requestAnimationFrame(function () {
                    if (button.getAttribute('aria-expanded') === 'true') {
                        panel.style.maxHeight = panel.scrollHeight + 'px';
                    }
                });
            } else {
                panel.style.maxHeight = panel.scrollHeight + 'px';
                void panel.offsetHeight;
                window.requestAnimationFrame(function () {
                    if (button.getAttribute('aria-expanded') === 'false') {
                        panel.style.maxHeight = '0px';
                    }
                });
            }
        });

        panel.addEventListener('transitionend', function (event) {
            if (event.target !== panel || event.propertyName !== 'max-height') {
                return;
            }
            if (button.getAttribute('aria-expanded') === 'true') {
                panel.style.maxHeight = 'none';
            } else {
                panel.hidden = true;
                panel.style.maxHeight = '';
            }
        });
    });

    var requestAddress = document.querySelector('#request-form #address');
    if (requestAddress) {
        var areaKeywords = requestAddress.dataset.serviceAreaKeywords.split('|');
        requestAddress.addEventListener('blur', function () {
            var address = requestAddress.value.trim().toLocaleLowerCase();
            var normalizedAddress = address.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
            var isInServiceArea = areaKeywords.some(function (keyword) {
                var lowerKeyword = keyword.toLocaleLowerCase();
                var normalizedKeyword = lowerKeyword.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
                return address.indexOf(lowerKeyword) !== -1 || normalizedAddress.indexOf(normalizedKeyword) !== -1;
            });
            if (address !== '' && !isInServiceArea) {
                window.alert('Địa chỉ nằm ngoài khu vực phục vụ. Hiện chỉ nhận yêu cầu tại ' + requestAddress.dataset.serviceAreaText + '.');
            }
        });
    }

    document.querySelectorAll('[data-history-back]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (window.history.length > 1) {
                window.history.back();
                return;
            }
            window.location.assign(button.dataset.fallback);
        });
    });

    var assignTechnicianSelect = document.querySelector('#requestAssign select[name="technician_id"]');
    if (assignTechnicianSelect) {
        document.querySelectorAll('[data-select-technician]').forEach(function (button) {
            button.addEventListener('click', function () {
                assignTechnicianSelect.value = button.dataset.selectTechnician;
                assignTechnicianSelect.dispatchEvent(new Event('change', { bubbles: true }));
                assignTechnicianSelect.focus();
            });
        });
    }

    var accountToggle = document.querySelector('.admin-user-trigger');
    var accountDropdown = document.querySelector('.admin-user-dropdown');
    if (accountToggle && accountDropdown) {
        var closeAccountMenu = function () {
            accountDropdown.hidden = true;
            accountToggle.setAttribute('aria-expanded', 'false');
        };
        accountToggle.addEventListener('click', function () {
            var isOpen = accountToggle.getAttribute('aria-expanded') === 'true';
            accountDropdown.hidden = isOpen;
            accountToggle.setAttribute('aria-expanded', String(!isOpen));
        });
        document.addEventListener('click', function (event) {
            if (!event.target.closest('.admin-user-menu')) {
                closeAccountMenu();
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeAccountMenu();
            }
        });
    }

    var adminMenuToggle = document.querySelector('.admin-menu-toggle');
    var adminSidebar = document.querySelector('.admin-sidebar');
    var adminOverlay = document.querySelector('.admin-sidebar-overlay');
    if (adminMenuToggle && adminSidebar && adminOverlay) {
        var closeAdminMenu = function () {
            adminSidebar.classList.remove('is-open');
            adminOverlay.classList.remove('is-visible');
            adminMenuToggle.setAttribute('aria-expanded', 'false');
            adminMenuToggle.setAttribute('aria-label', 'Menu');
            adminMenuToggle.textContent = 'Menu';
            document.body.classList.remove('admin-menu-open');
        };
        var openAdminMenu = function () {
            adminSidebar.classList.add('is-open');
            adminOverlay.classList.add('is-visible');
            adminMenuToggle.setAttribute('aria-expanded', 'true');
            adminMenuToggle.setAttribute('aria-label', 'Đóng');
            adminMenuToggle.textContent = 'Đóng';
            document.body.classList.add('admin-menu-open');
        };

        adminMenuToggle.addEventListener('click', function () {
            if (adminSidebar.classList.contains('is-open')) {
                closeAdminMenu();
            } else {
                openAdminMenu();
            }
        });
        adminOverlay.addEventListener('click', closeAdminMenu);
        adminSidebar.addEventListener('click', function (event) {
            if (event.target.closest('a')) {
                closeAdminMenu();
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeAdminMenu();
            }
        });
        window.addEventListener('resize', function () {
            if (window.innerWidth > 991) {
                closeAdminMenu();
            }
        });

        var currentPath = window.location.pathname.replace(/\/+$/, '');
        var sidebarLinks = Array.prototype.slice.call(adminSidebar.querySelectorAll('.admin-nav-link'));
        var matchingLink = null;
        sidebarLinks.forEach(function (link) {
            var linkPath = new URL(link.href, window.location.origin).pathname.replace(/\/+$/, '');
            if (currentPath === linkPath || currentPath.indexOf(linkPath + '/') === 0) {
                if (!matchingLink || linkPath.length > matchingLink.dataset.pathLength) {
                    matchingLink = link;
                    matchingLink.dataset.pathLength = String(linkPath.length);
                }
            }
        });
        if (!matchingLink) {
            var routeFallbacks = [
                ['/technicianWork/detail', '/technicianWork/jobs'],
                ['/technician/create', '/technician/index'],
                ['/technician/edit', '/technician/index'],
                ['/customer/detail', '/customer/index'],
                ['/customer/edit', '/customer/index'],
                ['/part/create', '/part/index'],
                ['/part/edit', '/part/index'],
                ['/admin/categoryCreate', '/admin/categories'],
                ['/admin/serviceCreate', '/admin/services'],
                ['/admin/serviceEdit', '/admin/services']
            ];
            routeFallbacks.some(function (route) {
                if (currentPath.indexOf(route[0]) === -1) {
                    return false;
                }
                matchingLink = sidebarLinks.find(function (link) {
                    return new URL(link.href, window.location.origin).pathname.replace(/\/+$/, '').endsWith(route[1]);
                }) || null;
                return matchingLink !== null;
            });
        }
        if (matchingLink) {
            matchingLink.classList.add('is-active');
            matchingLink.setAttribute('aria-current', 'page');
        }
    }

    var technicianStatusPanel = document.querySelector('[data-technician-status-panel]');
    if (technicianStatusPanel) {
        var technicianStatusForm = technicianStatusPanel.querySelector('.technician-status-form');
        var technicianStatusName = technicianStatusPanel.querySelector('[data-technician-status-name]');
        var closeTechnicianStatus = technicianStatusPanel.querySelector('[data-close-technician-status]');
        var activeTechnicianStatusButton = null;

        var hideTechnicianStatus = function () {
            technicianStatusPanel.hidden = true;
            if (activeTechnicianStatusButton) {
                activeTechnicianStatusButton.setAttribute('aria-expanded', 'false');
                activeTechnicianStatusButton = null;
            }
        };

        document.querySelectorAll('[data-technician-status-trigger]').forEach(function (button) {
            button.addEventListener('click', function () {
                if (activeTechnicianStatusButton) {
                    activeTechnicianStatusButton.setAttribute('aria-expanded', 'false');
                }
                if (activeTechnicianStatusButton === button && !technicianStatusPanel.hidden) {
                    hideTechnicianStatus();
                    return;
                }

                activeTechnicianStatusButton = button;
                activeTechnicianStatusButton.setAttribute('aria-expanded', 'true');
                technicianStatusName.textContent = button.dataset.technicianName;
                technicianStatusForm.action = technicianStatusForm.dataset.actionPrefix + encodeURIComponent(button.dataset.technicianId);
                technicianStatusForm.querySelectorAll('input[name="status"]').forEach(function (input) {
                    input.checked = input.value === button.dataset.currentStatus;
                });
                technicianStatusPanel.hidden = false;
                technicianStatusPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            });
        });

        closeTechnicianStatus.addEventListener('click', hideTechnicianStatus);
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !technicianStatusPanel.hidden) {
                hideTechnicianStatus();
            }
        });
    }

    var menuToggle = document.querySelector('.nav-toggle');
    var menu = document.getElementById('primary-navigation');
    var menuOverlay = document.querySelector('[data-nav-overlay]');
    if (menuToggle && menu) {
        var closeMenu = function () {
            menu.classList.remove('is-open');
            menuToggle.setAttribute('aria-expanded', 'false');
            menuToggle.setAttribute('aria-label', 'Mở menu');
            document.body.classList.remove('nav-open');
            if (menuOverlay) {
                menuOverlay.hidden = true;
            }
        };
        menuToggle.addEventListener('click', function () {
            var isOpen = menu.classList.toggle('is-open');
            menuToggle.setAttribute('aria-expanded', String(isOpen));
            menuToggle.setAttribute('aria-label', isOpen ? 'Đóng menu' : 'Mở menu');
            document.body.classList.toggle('nav-open', isOpen);
            if (menuOverlay) {
                menuOverlay.hidden = !isOpen;
            }
        });
        if (menuOverlay) {
            menuOverlay.addEventListener('click', closeMenu);
        }
        menu.addEventListener('click', function (event) {
            if (event.target.closest('a')) {
                closeMenu();
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeMenu();
            }
        });
        window.addEventListener('resize', function () {
            if (window.innerWidth >= 1024) {
                closeMenu();
            }
        });

        var currentPath = window.location.pathname.replace(/\/+$/, '');
        var matchingLink = null;
        menu.querySelectorAll('a[href]').forEach(function (link) {
            var linkPath = new URL(link.href, window.location.origin).pathname.replace(/\/+$/, '');
            if (currentPath === linkPath || currentPath.indexOf(linkPath + '/') === 0) {
                if (!matchingLink || linkPath.length > matchingLink.dataset.pathLength) {
                    matchingLink = link;
                    matchingLink.dataset.pathLength = String(linkPath.length);
                }
            }
        });
        if (matchingLink) {
            matchingLink.classList.add('is-active');
            matchingLink.setAttribute('aria-current', 'page');
        }
    }

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('.flash').forEach(function (flash) {
        window.setTimeout(function () {
            flash.classList.add('flash-hidden');
        }, 5000);
    });

    var imageDialog = document.querySelector('.image-dialog');
    if (imageDialog) {
        var dialogImage = imageDialog.querySelector('img');
        document.querySelectorAll('.js-image-modal').forEach(function (button) {
            button.addEventListener('click', function () {
                dialogImage.src = button.dataset.image;
                dialogImage.alt = button.querySelector('img').alt;
                imageDialog.showModal();
            });
        });
        imageDialog.addEventListener('close', function () {
            dialogImage.removeAttribute('src');
        });
    }

    document.querySelectorAll('form[data-schedule-form]').forEach(function (form) {
        var startInput = form.querySelector('[name="start_time"]');
        var endInput = form.querySelector('[name="end_time"]');
        var duration = parseInt(form.dataset.duration, 10);
        if (!startInput || !endInput || !Number.isFinite(duration) || duration < 1) {
            return;
        }

        var updateEndTime = function () {
            if (!startInput.value) {
                endInput.min = '';
                return;
            }
            var start = new Date(startInput.value);
            if (Number.isNaN(start.getTime())) {
                return;
            }
            start.setMinutes(start.getMinutes() + duration);
            var localEnd = new Date(start.getTime() - start.getTimezoneOffset() * 60000);
            endInput.value = localEnd.toISOString().slice(0, 16);
            endInput.min = startInput.value;
            endInput.setCustomValidity('');
        };
        var validateEndTime = function () {
            endInput.setCustomValidity(
                startInput.value && endInput.value <= startInput.value
                    ? 'Thời gian kết thúc phải sau thời gian bắt đầu.'
                    : ''
            );
        };
        startInput.addEventListener('change', updateEndTime);
        endInput.addEventListener('input', validateEndTime);
        form.addEventListener('submit', validateEndTime);
    });

    document.querySelectorAll('.repair-report-form').forEach(function (form) {
        var partsList = form.querySelector('[data-parts-list]');
        var template = form.querySelector('.repair-part-template');
        var laborInput = form.querySelector('[name="labor_cost"]');
        var totalOutput = form.querySelector('[data-quote-total]');
        var emptyPartsMessage = partsList && partsList.querySelector('[data-parts-empty]');
        if (!partsList || !template || !laborInput || !totalOutput) {
            return;
        }

        var updatePartsEmptyState = function () {
            if (emptyPartsMessage) {
                emptyPartsMessage.hidden = partsList.querySelector('.repair-part-row') !== null;
            }
        };

        var updateTotal = function () {
            var total = Number(laborInput.value) || 0;
            partsList.querySelectorAll('.repair-part-row').forEach(function (row) {
                var select = row.querySelector('.repair-part-select');
                var quantity = row.querySelector('.repair-part-qty');
                var option = select.options[select.selectedIndex];
                total += (Number(option && option.dataset.price) || 0) * (Number(quantity.value) || 0);
            });
            totalOutput.textContent = new Intl.NumberFormat('vi-VN').format(total) + '\u00a0₫';
        };

        var addButton = form.querySelector('.js-add-part');
        if (addButton) {
            addButton.addEventListener('click', function () {
                partsList.appendChild(template.content.cloneNode(true));
                updatePartsEmptyState();
                updateTotal();
            });
        }

        partsList.addEventListener('click', function (event) {
            var removeButton = event.target.closest('.js-remove-part');
            if (removeButton) {
                removeButton.closest('.repair-part-row').remove();
                updatePartsEmptyState();
                updateTotal();
            }
        });

        partsList.addEventListener('change', function (event) {
            if (event.target.matches('.repair-part-select')) {
                var row = event.target.closest('.repair-part-row');
                var option = event.target.options[event.target.selectedIndex];
                var quantityInput = row.querySelector('.repair-part-qty');
                if (option.value) {
                    quantityInput.max = option.dataset.stock;
                    if (Number(quantityInput.value) > Number(option.dataset.stock)) {
                        quantityInput.value = option.dataset.stock;
                    }
                } else {
                    quantityInput.removeAttribute('max');
                }
                updateTotal();
            }
        });
        partsList.addEventListener('input', function (event) {
            if (event.target.matches('.repair-part-qty')) {
                updateTotal();
            }
        });
        laborInput.addEventListener('input', updateTotal);
        form.addEventListener('submit', function (event) {
            var quantitiesByPart = {};
            var invalid = false;
            partsList.querySelectorAll('.repair-part-row').forEach(function (row) {
                var select = row.querySelector('.repair-part-select');
                var quantity = row.querySelector('.repair-part-qty');
                var partId = select.value;
                var stock = Number(select.options[select.selectedIndex].dataset.stock);
                if (!partId) {
                    invalid = true;
                    select.setCustomValidity('Vui lòng chọn linh kiện.');
                    select.reportValidity();
                    return;
                }
                select.setCustomValidity('');
                quantitiesByPart[partId] = Math.round(((quantitiesByPart[partId] || 0) + (Number(quantity.value) || 0)) * 100) / 100;
                if (quantitiesByPart[partId] > stock) {
                    invalid = true;
                    quantity.setCustomValidity('Tổng số lượng linh kiện vượt quá tồn kho.');
                    quantity.reportValidity();
                } else {
                    quantity.setCustomValidity('');
                }
            });
            if (invalid) {
                event.preventDefault();
            }
        });
        updatePartsEmptyState();
        updateTotal();
    });

    document.querySelectorAll('.star-rating').forEach(function (rating) {
        var updateRatingLabel = function () {
            var selected = rating.querySelector('input:checked');
            rating.setAttribute('aria-label', selected ? selected.value + '/5' : 'Đánh giá từ 1 đến 5');
            rating.querySelectorAll('label[data-rating]').forEach(function (label) {
                label.classList.toggle('is-selected', selected && Number(label.dataset.rating) <= Number(selected.value));
            });
            var valueOutput = rating.parentElement.querySelector('[data-rating-value]');
            if (valueOutput) {
                valueOutput.textContent = selected ? selected.value + '/5' : 'Chưa chọn';
            }
        };
        rating.querySelectorAll('input').forEach(function (input) {
            input.addEventListener('change', updateRatingLabel);
        });
        updateRatingLabel();
    });

    var categorySelect = document.getElementById('category_id');
    var serviceSelect = document.getElementById('service_id');
    if (categorySelect && serviceSelect) {
        var selectedService = serviceSelect.dataset.selected || '';
        var filterServices = function () {
            var categoryId = categorySelect.value;
            var selectedStillAvailable = false;
            serviceSelect.disabled = categoryId === '';
            Array.prototype.forEach.call(serviceSelect.options, function (option) {
                if (!option.value) {
                    option.hidden = false;
                    option.disabled = false;
                    return;
                }
                var available = categoryId !== '' && option.dataset.category === categoryId;
                option.hidden = !available;
                option.disabled = !available;
                if (available && option.value === selectedService) {
                    selectedStillAvailable = true;
                }
            });
            if (!selectedStillAvailable && serviceSelect.value !== '') {
                serviceSelect.value = '';
            }
        };
        categorySelect.addEventListener('change', function () {
            selectedService = '';
            filterServices();
        });
        filterServices();
    }

    var deviceSelect = document.getElementById('device_id');
    var newDeviceFields = document.getElementById('new-device-fields');
    if (deviceSelect && newDeviceFields) {
        var updateDeviceFields = function () {
            var useSavedDevice = deviceSelect.value !== '';
            newDeviceFields.hidden = useSavedDevice;
            Array.prototype.forEach.call(newDeviceFields.querySelectorAll('input'), function (input) {
                input.disabled = useSavedDevice;
            });
        };
        deviceSelect.addEventListener('change', updateDeviceFields);
        updateDeviceFields();
    }

    var requestForm = document.getElementById('request-form');
    var preferredTime = document.getElementById('preferred_time');
    if (requestForm && preferredTime) {
        var now = new Date();
        now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
        preferredTime.min = now.toISOString().slice(0, 16);
    }

    var imageInput = document.getElementById('images');
    var imagePreviews = document.getElementById('image-previews');
    if (imageInput && imagePreviews) {
        imageInput.addEventListener('change', function () {
            imagePreviews.textContent = '';
            var files = Array.prototype.slice.call(imageInput.files);
            if (files.length > 5) {
                imageInput.value = '';
                imagePreviews.textContent = 'Chỉ được chọn tối đa 5 ảnh.';
                return;
            }

            var validTypes = ['image/jpeg', 'image/png', 'image/webp'];
            var invalidFile = files.find(function (file) {
                return validTypes.indexOf(file.type) === -1 || file.size > 2 * 1024 * 1024;
            });
            if (invalidFile) {
                imageInput.value = '';
                imagePreviews.textContent = 'Ảnh phải là JPG, PNG hoặc WEBP và tối đa 2MB mỗi ảnh.';
                return;
            }

            files.forEach(function (file) {
                var item = document.createElement('div');
                item.className = 'image-preview';
                var image = document.createElement('img');
                image.alt = file.name;
                image.src = URL.createObjectURL(file);
                var removeButton = document.createElement('button');
                removeButton.type = 'button';
                removeButton.textContent = 'Xóa';
                removeButton.addEventListener('click', function () {
                    var transfer = new DataTransfer();
                    Array.prototype.forEach.call(imageInput.files, function (currentFile, currentIndex) {
                        if (currentFile !== file) {
                            transfer.items.add(currentFile);
                        }
                    });
                    imageInput.files = transfer.files;
                    URL.revokeObjectURL(image.src);
                    item.remove();
                });
                item.appendChild(image);
                item.appendChild(removeButton);
                imagePreviews.appendChild(item);
            });
        });
    }

    var userMenu = document.querySelector('[data-user-menu]');
    var userMenuToggle = document.querySelector('[data-user-menu-toggle]');
    var userMenuDropdown = document.querySelector('[data-user-dropdown]');
    if (userMenu && userMenuToggle && userMenuDropdown) {
        var closeUserMenu = function () {
            userMenuDropdown.hidden = true;
            userMenuToggle.setAttribute('aria-expanded', 'false');
        };
        userMenuToggle.addEventListener('click', function () {
            var isOpen = userMenuToggle.getAttribute('aria-expanded') === 'true';
            userMenuDropdown.hidden = isOpen;
            userMenuToggle.setAttribute('aria-expanded', String(!isOpen));
        });
        document.addEventListener('click', function (event) {
            if (!userMenu.contains(event.target)) {
                closeUserMenu();
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeUserMenu();
            }
        });
    }

    var siteNavbar = document.querySelector('.site-navbar');
    var backToTop = document.querySelector('[data-back-to-top]');
    var updateScrollState = function () {
        var hasScrolled = window.scrollY > 8;
        if (siteNavbar) {
            siteNavbar.classList.toggle('is-scrolled', hasScrolled);
        }
        if (backToTop) {
            backToTop.classList.toggle('is-visible', window.scrollY > 400);
        }
    };
    updateScrollState();
    window.addEventListener('scroll', updateScrollState, { passive: true });

    if (backToTop) {
        backToTop.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
        });
    }

    var revealElements = document.querySelectorAll('.reveal');
    if (!reduceMotion && 'IntersectionObserver' in window && revealElements.length > 0) {
        var revealObserver = new IntersectionObserver(function (entries, observer) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -24px 0px' });
        revealElements.forEach(function (element) {
            revealObserver.observe(element);
        });
        document.documentElement.classList.add('js-ready');
    }

    (function () {
        var carousel = document.querySelector('[data-home-carousel]');
        if (!carousel) {
            return;
        }

        var slides = Array.prototype.slice.call(carousel.querySelectorAll('.home-carousel-slide'));
        var dots = Array.prototype.slice.call(carousel.querySelectorAll('[data-carousel-index]'));
        var motionQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
        var carouselReduceMotion = motionQuery ? motionQuery.matches : false;
        if (slides.length !== 4 || dots.length !== slides.length) {
            return;
        }

        var currentIndex = 0;
        var duration = 6000;
        var remaining = duration;
        var timerId = null;
        var timerDeadline = 0;
        var liveTimerId = null;
        var pointerIsOver = carousel.matches(':hover');
        var touchStart = null;

        slides.forEach(function (slide, index) {
            slide.hidden = false;
            slide.inert = index !== currentIndex;
            slide.setAttribute('aria-hidden', index === currentIndex ? 'false' : 'true');
            slide.classList.toggle('is-active', index === currentIndex);
        });
        carousel.setAttribute('data-carousel-enhanced', 'true');
        carousel.setAttribute('aria-live', 'off');

        var resetProgress = function () {
            dots.forEach(function (dot) {
                dot.classList.remove('is-counting');
            });
            if (!carouselReduceMotion) {
                void dots[currentIndex].offsetWidth;
                dots[currentIndex].classList.add('is-counting');
            }
        };

        var stopTimer = function () {
            if (timerId !== null) {
                window.clearTimeout(timerId);
                timerId = null;
                remaining = Math.max(0, timerDeadline - Date.now());
            }
            carousel.classList.add('is-paused');
        };

        var startTimer = function () {
            if (carouselReduceMotion || document.hidden || pointerIsOver) {
                carousel.classList.add('is-paused');
                return;
            }
            carousel.classList.remove('is-paused');
            if (timerId !== null) {
                return;
            }
            if (remaining <= 0) {
                remaining = duration;
            }
            timerDeadline = Date.now() + remaining;
            timerId = window.setTimeout(function () {
                timerId = null;
                remaining = duration;
                changeSlide(currentIndex + 1, false);
            }, remaining);
        };

        var changeSlide = function (nextIndex, userInitiated) {
            nextIndex = (nextIndex + slides.length) % slides.length;
            if (nextIndex === currentIndex) {
                return;
            }
            if (timerId !== null) {
                window.clearTimeout(timerId);
                timerId = null;
            }

            var previousIndex = currentIndex;
            var previousSlide = slides[previousIndex];
            var nextSlide = slides[nextIndex];
            currentIndex = nextIndex;
            remaining = duration;

            previousSlide.classList.remove('is-active');
            previousSlide.classList.add('is-leaving');
            previousSlide.setAttribute('aria-hidden', 'true');
            previousSlide.inert = true;
            nextSlide.hidden = false;
            nextSlide.inert = false;
            nextSlide.setAttribute('aria-hidden', 'false');
            nextSlide.classList.remove('is-leaving');
            nextSlide.classList.add('is-active');

            dots.forEach(function (dot, index) {
                dot.classList.toggle('is-active', index === currentIndex);
                dot.setAttribute('aria-current', index === currentIndex ? 'true' : 'false');
            });
            resetProgress();

            window.setTimeout(function () {
                if (previousSlide !== slides[currentIndex]) {
                    previousSlide.hidden = true;
                    previousSlide.classList.remove('is-leaving');
                }
            }, carouselReduceMotion ? 0 : 700);

            if (userInitiated) {
                carousel.setAttribute('aria-live', 'polite');
                if (liveTimerId !== null) {
                    window.clearTimeout(liveTimerId);
                }
                liveTimerId = window.setTimeout(function () {
                    carousel.setAttribute('aria-live', 'off');
                    liveTimerId = null;
                }, 1600);
            }
            startTimer();
        };

        carousel.querySelectorAll('[data-carousel-index]').forEach(function (dot) {
            dot.addEventListener('click', function () {
                changeSlide(Number(dot.dataset.carouselIndex), true);
            });
        });
        var previousButton = carousel.querySelector('[data-carousel-prev]');
        var nextButton = carousel.querySelector('[data-carousel-next]');
        if (previousButton) {
            previousButton.addEventListener('click', function () {
                changeSlide(currentIndex - 1, true);
            });
        }
        if (nextButton) {
            nextButton.addEventListener('click', function () {
                changeSlide(currentIndex + 1, true);
            });
        }

        carousel.addEventListener('keydown', function (event) {
            if (event.altKey || event.ctrlKey || event.metaKey) {
                return;
            }
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                changeSlide(currentIndex - 1, true);
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                changeSlide(currentIndex + 1, true);
            }
        });

        carousel.addEventListener('pointerenter', function (event) {
            if (event.pointerType === 'mouse') {
                pointerIsOver = true;
                stopTimer();
            }
        });
        carousel.addEventListener('pointerleave', function (event) {
            if (event.pointerType === 'mouse') {
                pointerIsOver = false;
                startTimer();
            }
        });
        carousel.addEventListener('touchstart', function (event) {
            if (event.touches.length === 1) {
                touchStart = {
                    x: event.touches[0].clientX,
                    y: event.touches[0].clientY
                };
            }
        }, { passive: true });
        carousel.addEventListener('touchend', function (event) {
            if (!touchStart || event.changedTouches.length !== 1) {
                touchStart = null;
                return;
            }
            var deltaX = event.changedTouches[0].clientX - touchStart.x;
            var deltaY = event.changedTouches[0].clientY - touchStart.y;
            if (!carouselReduceMotion && Math.abs(deltaX) > 50 && Math.abs(deltaX) > Math.abs(deltaY)) {
                changeSlide(currentIndex + (deltaX < 0 ? 1 : -1), true);
            }
            touchStart = null;
        }, { passive: true });

        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                stopTimer();
            } else {
                startTimer();
            }
        });
        if (motionQuery) {
            var updateMotionPreference = function (event) {
                carouselReduceMotion = event.matches;
                if (carouselReduceMotion) {
                    stopTimer();
                    dots.forEach(function (dot) {
                        dot.classList.remove('is-counting');
                    });
                } else {
                    remaining = duration;
                    resetProgress();
                    startTimer();
                }
            };
            if (motionQuery.addEventListener) {
                motionQuery.addEventListener('change', updateMotionPreference);
            } else if (motionQuery.addListener) {
                motionQuery.addListener(updateMotionPreference);
            }
        }

        resetProgress();
        startTimer();
    })();

    var countElements = document.querySelectorAll('.home-statistics [data-count]');
    if (!reduceMotion && 'IntersectionObserver' in window && countElements.length > 0) {
        var countFormatter = function (value, decimals) {
            return new Intl.NumberFormat('vi-VN', {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals
            }).format(value);
        };
        var countObserver = new IntersectionObserver(function (entries, observer) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) {
                    return;
                }
                observer.unobserve(entry.target);
                var target = Number(entry.target.dataset.count);
                var decimals = Number(entry.target.dataset.countDecimals || 0);
                var suffix = entry.target.dataset.countSuffix || '';
                var startTime = null;
                var countDuration = 1100;
                var animateCount = function (timestamp) {
                    if (startTime === null) {
                        startTime = timestamp;
                    }
                    var progress = Math.min((timestamp - startTime) / countDuration, 1);
                    var easedProgress = 1 - Math.pow(1 - progress, 3);
                    entry.target.textContent = countFormatter(target * easedProgress, decimals) + suffix;
                    if (progress < 1) {
                        window.requestAnimationFrame(animateCount);
                    } else {
                        entry.target.textContent = countFormatter(target, decimals) + suffix;
                    }
                };
                window.requestAnimationFrame(animateCount);
            });
        }, { threshold: 0.35 });
        countElements.forEach(function (element) {
            countObserver.observe(element);
        });
    }
});
