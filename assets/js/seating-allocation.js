// Seating allocation specific JavaScript
function generateSeating(examId) {
    if (!confirm('Generate seating allocation for this exam?')) {
        return;
    }

    showLoader();

    const filters = {
        branch: document.getElementById('branch')?.value || '',
        semester: document.getElementById('semester')?.value || '',
        section: document.getElementById('section')?.value || ''
    };

    const url = `../../api/seating/generate.php?exam_id=${examId}`;

    makeRequest(url, 'POST', filters)
        .then(response => {
            hideLoader();
            if (response.success) {
                showAlert(response.message, 'success');
                setTimeout(() => {
                    window.location.href = `view-seating.php?exam_id=${examId}`;
                }, 1500);
            } else {
                showAllocationError(response.message, examId);
            }
        })
        .catch(error => {
            hideLoader();
            showAlert('Failed to generate seating allocation', 'error');
            console.error(error);
        });
}

/**
 * Display an allocation error with contextual recovery options.
 * - Insufficient capacity → "Add more rooms" link + "Regenerate" button
 */
function showAllocationError(message, examId) {
    hideLoader();

    var container = document.getElementById('allocation-result') || document.body;
    var isCapacityError = message && message.indexOf('Insufficient capacity') !== -1;

    var html = '<div class="alert alert-danger">'
        + '<strong>Error:</strong> ' + escapeHtmlStr(message);

    if (isCapacityError) {
        html += '<div style="margin-top:10px; display:flex; gap:10px; flex-wrap:wrap; align-items:center;">'
            + '<a href="../../modules/rooms/add-room.php" class="btn btn-sm btn-primary">'
            + '<i class="fas fa-plus"></i> Add more rooms</a>'
            + '<button type="button" class="btn btn-sm btn-warning" onclick="regenerateAllocation(' + (examId || 0) + ')">'
            + '<i class="fas fa-sync"></i> Regenerate allocation</button>'
            + '</div>';
    }

    html += '</div>';
    container.innerHTML = html;
    container.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

/**
 * Trigger a fresh allocation attempt (clears existing and re-runs).
 */
function regenerateAllocation(examId) {
    if (!examId) return;
    if (!confirm('Regenerate the seating allocation? This will clear any existing allocation.')) return;
    generateSeating(examId);
}

/**
 * Display a move-seat error with a "Swap instead" recovery option.
 * Call this from the move-seat AJAX handler when the response contains "occupied by".
 *
 * @param {string}   message      - Error message from the API
 * @param {number}   allocId1     - Allocation ID of the student being moved
 * @param {number}   allocId2     - Allocation ID of the occupying student (0 if unknown)
 * @param {Function} onSwap       - Callback to invoke when user clicks "Swap instead"
 * @param {Function} showMessage  - Function(success, msg) used to display messages on the page
 */
function showMoveSeatError(message, allocId1, allocId2, onSwap, showMessage) {
    var isOccupiedError = message && message.indexOf('occupied by') !== -1;

    if (isOccupiedError && typeof onSwap === 'function') {
        // Build inline error with "Swap instead" button
        var wrapperId = 'move-error-' + Date.now();
        var html = escapeHtmlStr(message)
            + ' <button type="button" class="btn btn-sm btn-warning" id="' + wrapperId + '">'
            + '<i class="fas fa-exchange-alt"></i> Swap instead</button>';

        if (typeof showMessage === 'function') {
            showMessage(false, html);
        }

        // Attach swap handler after the element is in the DOM
        setTimeout(function () {
            var btn = document.getElementById(wrapperId);
            if (btn) {
                btn.addEventListener('click', function () { onSwap(allocId1, allocId2); });
            }
        }, 50);
    } else {
        if (typeof showMessage === 'function') {
            showMessage(false, message);
        }
    }
}

// ── Loading indicator ─────────────────────────────────────────────────────────

/**
 * Show a full-page loading overlay with an optional message.
 * Uses a dedicated seating-loading element so it doesn't conflict with
 * the generic showLoader() spinner from main.js.
 *
 * @param {string} [message] - Text to display below the spinner
 */
function showLoadingIndicator(message) {
    var existing = document.getElementById('seating-loading-overlay');
    if (existing) {
        // Update message if already visible
        var msgEl = existing.querySelector('.seating-loading-msg');
        if (msgEl) msgEl.textContent = message || '';
        return;
    }

    var overlay = document.createElement('div');
    overlay.id = 'seating-loading-overlay';
    overlay.style.cssText = [
        'position:fixed', 'inset:0', 'z-index:10000',
        'background:rgba(0,0,0,0.45)',
        'display:flex', 'flex-direction:column',
        'align-items:center', 'justify-content:center',
        'gap:12px'
    ].join(';');

    var spinner = document.createElement('div');
    spinner.style.cssText = [
        'width:48px', 'height:48px',
        'border:5px solid rgba(255,255,255,0.3)',
        'border-top-color:#fff',
        'border-radius:50%',
        'animation:seating-spin 0.8s linear infinite'
    ].join(';');

    var msgEl = document.createElement('div');
    msgEl.className = 'seating-loading-msg';
    msgEl.style.cssText = 'color:#fff;font-size:15px;font-weight:500;text-align:center;max-width:260px;';
    msgEl.textContent = message || '';

    // Inject keyframes once
    if (!document.getElementById('seating-spin-style')) {
        var style = document.createElement('style');
        style.id = 'seating-spin-style';
        style.textContent = '@keyframes seating-spin{to{transform:rotate(360deg)}}';
        document.head.appendChild(style);
    }

    overlay.appendChild(spinner);
    overlay.appendChild(msgEl);
    document.body.appendChild(overlay);
}

/**
 * Hide the loading overlay created by showLoadingIndicator().
 */
function hideLoadingIndicator() {
    var overlay = document.getElementById('seating-loading-overlay');
    if (overlay) {
        overlay.parentNode.removeChild(overlay);
    }
}

/**
 * Wrapper around fetch() that shows a loading indicator for the duration
 * of the request and hides it when the response arrives (or on error).
 *
 * @param {string}  url            - Request URL
 * @param {object}  [options]      - fetch() options (method, body, headers, …)
 * @param {string}  [loadingMessage] - Text shown in the loading overlay
 * @returns {Promise<Response>}    - Resolves/rejects exactly like fetch()
 */
function fetchWithLoading(url, options, loadingMessage) {
    showLoadingIndicator(loadingMessage || 'Loading…');
    return fetch(url, options || {})
        .then(function (response) {
            hideLoadingIndicator();
            return response;
        })
        .catch(function (err) {
            hideLoadingIndicator();
            throw err;
        });
}

function printSeatingPlan(examId) {
    window.open(`print-seating.php?exam_id=${examId}`, '_blank');
}

function exportSeatingPlan(examId, format = 'pdf') {
    window.location.href = `../../utils/pdf-generator.php?type=seating&exam_id=${examId}&format=${format}`;
}

/** Minimal HTML escaping used by recovery-option helpers. */
function escapeHtmlStr(str) {
    var div = document.createElement('div');
    div.appendChild(document.createTextNode(String(str)));
    return div.innerHTML;
}
