/**
 * DigiGold Module JavaScript
 * Client-side helpers for DigiGold pages only
 */

(function() {
    'use strict';

    // Calculator: Convert rupees to gold grams
    window.dgGoldCalculator = function(amount, rate) {
        if (!rate || rate <= 0) {
            return { grams: 0, display: '0.0000 g' };
        }
        var grams = amount / rate;
        return {
            grams: grams,
            display: grams.toFixed(4) + ' g'
        };
    };

    // Calculator: Calculate benefit grams
    window.dgBenefitCalculator = function(grams, tierPct) {
        var benefitGrams = grams * tierPct / 100;
        return {
            benefitGrams: benefitGrams,
            totalGrams: grams + benefitGrams
        };
    };

    // Update live preview on amount input
    window.dgUpdateLivePreview = function(amountInputId, rate, tierPct) {
        var amountEl = document.getElementById(amountInputId);
        if (!amountEl) return;

        var amount = parseFloat(amountEl.value) || 0;
        var result = window.dgGoldCalculator(amount, rate);
        var benefit = window.dgBenefitCalculator(result.grams, tierPct);

        // Update preview elements if they exist
        var previewGrams = document.getElementById('dg-preview-grams');
        if (previewGrams) {
            previewGrams.textContent = result.display;
        }

        var previewBenefit = document.getElementById('dg-preview-benefit');
        if (previewBenefit) {
            previewBenefit.textContent = benefit.benefitGrams.toFixed(4) + ' g';
        }

        var previewTotal = document.getElementById('dg-preview-total');
        if (previewTotal) {
            previewTotal.textContent = benefit.totalGrams.toFixed(4) + ' g';
        }
    };

    // Initialize benefit tier bar
    window.dgInitBenefitTierBar = function(dayNumber, noBenefitStart) {
        var tiers = document.querySelectorAll('.dg-benefit-tier-bar .tier');
        if (!tiers.length) return;

        var tierRanges = [75, 150, 225, 300];
        var currentTier = 0;

        if (dayNumber >= noBenefitStart) {
            currentTier = 5; // No benefit
        } else {
            for (var i = 0; i < tierRanges.length; i++) {
                if (dayNumber <= tierRanges[i]) {
                    currentTier = i + 1;
                    break;
                }
            }
            if (currentTier === 0) currentTier = 4;
        }

        tiers.forEach(function(tier, index) {
            if (index + 1 < currentTier) {
                tier.classList.add('inactive');
            } else if (index + 1 === currentTier) {
                tier.classList.remove('inactive');
            }
        });
    };

    // Countdown to maturity
    window.dgCountdown = function(targetDateStr, displayId) {
        var displayEl = document.getElementById(displayId);
        if (!displayEl || !targetDateStr) return;

        var targetDate = new Date(targetDateStr).getTime();

        function update() {
            var now = new Date().getTime();
            var distance = targetDate - now;

            if (distance < 0) {
                displayEl.innerHTML = '<span class="text-success">Matured!</span>';
                return;
            }

            var days = Math.floor(distance / (1000 * 60 * 60 * 24));
            var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            var seconds = Math.floor((distance % (1000 * 60)) / 1000);

            displayEl.innerHTML = '<span>' + days + 'd</span> : <span>' + hours + 'h</span> : <span>' + minutes + 'm</span> : <span>' + seconds + 's</span>';
        }

        update();
        setInterval(update, 1000);
    };

    // Initialize payment history table
    window.dgInitPaymentHistory = function(tableId) {
        var table = document.getElementById(tableId);
        if (!table) return;

        // Simple sort if DataTables not available
        var headers = table.querySelectorAll('th');
        headers.forEach(function(th, index) {
            th.style.cursor = 'pointer';
            th.onclick = function() {
                var rows = Array.from(table.querySelectorAll('tbody tr'));
                var asc = th.classList.contains('asc');
                th.classList.toggle('asc', !asc);
                th.classList.toggle('desc', asc);

                rows.sort(function(a, b) {
                    var aVal = a.cells[index].textContent.trim();
                    var bVal = b.cells[index].textContent.trim();
                    if (!isNaN(aVal) aVal = parseFloat(aVal);
                    if (!isNaN(bVal)) bVal = parseFloat(bVal);
                    if (aVal < bVal) return asc ? 1 : -1;
                    if (aVal > bVal) return asc ? -1 : 1;
                    return 0;
                });

                rows.forEach(function(row) {
                    table.querySelector('tbody').appendChild(row);
                });
            };
        });
    };

    // Validate amount input
    window.dgValidateAmount = function(inputId, min, max, feedbackId) {
        var inputEl = document.getElementById(inputId);
        var feedbackEl = document.getElementById(feedbackId);
        if (!inputEl) return;

        inputEl.addEventListener('input', function() {
            var value = parseFloat(this.value);
            
            if (isNaN(value)) {
                if (feedbackEl) {
                    feedbackEl.textContent = 'Please enter a valid amount';
                    feedbackEl.className = 'text-danger';
                }
                return false;
            }

            if (value < min) {
                if (feedbackEl) {
                    feedbackEl.textContent = 'Minimum amount is Rs. ' + min.toLocaleString();
                    feedbackEl.className = 'text-danger';
                }
                return false;
            }

            if (value > max) {
                if (feedbackEl) {
                    feedbackEl.textContent = 'Maximum amount is Rs. ' + max.toLocaleString();
                    feedbackEl.className = 'text-danger';
                }
                return false;
            }

            if (feedbackEl) {
                feedbackEl.textContent = '';
                feedbackEl.className = 'text-success';
            }
            return true;
        });
    };

    // KYC file upload validation
    window.dgKycUploadValidation = function(fileInputId, feedbackId) {
        var fileInput = document.getElementById(fileInputId);
        var feedbackEl = document.getElementById(feedbackId);
        if (!fileInput) return;

        var allowedTypes = ['image/jpeg', 'image/png', 'application/pdf'];
        var maxSize = 2 * 1024 * 1024; // 2MB

        fileInput.addEventListener('change', function() {
            var file = this.files[0];
            if (!file) return;

            // Check type
            if (allowedTypes.indexOf(file.type) === -1) {
                if (feedbackEl) {
                    feedbackEl.textContent = 'Invalid file type. Allowed: JPG, PNG, PDF';
                    feedbackEl.className = 'text-danger';
                }
                this.value = '';
                return false;
            }

            // Check size
            if (file.size > maxSize) {
                if (feedbackEl) {
                    feedbackEl.textContent = 'File too large. Maximum 2MB';
                    feedbackEl.className = 'text-danger';
                }
                this.value = '';
                return false;
            }

            if (feedbackEl) {
                feedbackEl.textContent = 'File selected: ' + file.name;
                feedbackEl.className = 'text-success';
            }
            return true;
        });
    };

    // Drag and drop handlers for KYC zone
    window.dgInitKycDragDrop = function(zoneId, fileInputId) {
        var zone = document.getElementById(zoneId);
        var fileInput = document.getElementById(fileInputId);
        if (!zone || !fileInput) return;

        zone.addEventListener('dragover', function(e) {
            e.preventDefault();
            zone.classList.add('dragover');
        });

        zone.addEventListener('dragleave', function() {
            zone.classList.remove('dragover');
        });

        zone.addEventListener('drop', function(e) {
            e.preventDefault();
            zone.classList.remove('dragover');
            if (e.dataTransfer.files.length) {
                fileInput.files = e.dataTransfer.files;
                fileInput.dispatchEvent(new Event('change'));
            }
        });

        zone.addEventListener('click', function() {
            fileInput.click();
        });
    };

    // Initialize day progress bar
    window.dgInitDayProgress = function(dayNumber, totalDays, progressId) {
        var progressEl = document.getElementById(progressId);
        if (!progressEl) return;

        var percentage = (dayNumber / totalDays) * 100;
        progressEl.style.width = percentage + '%';
        progressEl.setAttribute('aria-valuenow', dayNumber);
    };

    // Format currency for display
    window.dgFormatCurrency = function(amount) {
        return 'Rs. ' + parseFloat(amount).toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    };

})();