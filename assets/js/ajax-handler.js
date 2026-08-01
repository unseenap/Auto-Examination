// AJAX request handler
function makeRequest(url, method = 'GET', data = null) {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open(method, url, true);

        xhr.onload = function () {
            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    const response = JSON.parse(xhr.responseText);
                    resolve(response);
                } catch (e) {
                    resolve(xhr.responseText);
                }
            } else {
                reject({
                    status: xhr.status,
                    statusText: xhr.statusText
                });
            }
        };

        xhr.onerror = function () {
            reject({
                status: xhr.status,
                statusText: xhr.statusText
            });
        };

        if (method === 'POST' && data) {
            if (data instanceof FormData) {
                xhr.send(data);
            } else {
                xhr.setRequestHeader('Content-Type', 'application/json');
                xhr.send(JSON.stringify(data));
            }
        } else {
            xhr.send();
        }
    });
}

function submitFormAjax(formId, url, callback) {
    const form = document.getElementById(formId);
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        if (!validateForm(formId)) {
            return;
        }

        const formData = new FormData(form);
        showLoader();

        makeRequest(url, 'POST', formData)
            .then(response => {
                hideLoader();
                if (callback) {
                    callback(response);
                }
            })
            .catch(error => {
                hideLoader();
                showAlert('An error occurred. Please try again.', 'error');
                console.error(error);
            });
    });
}

function deleteRecord(url, confirmMessage, successCallback) {
    if (!confirm(confirmMessage)) {
        return;
    }

    showLoader();

    makeRequest(url, 'POST')
        .then(response => {
            hideLoader();
            if (response.success) {
                showAlert(response.message || 'Deleted successfully', 'success');
                if (successCallback) {
                    successCallback();
                }
            } else {
                showAlert(response.message || 'Failed to delete', 'error');
            }
        })
        .catch(error => {
            hideLoader();
            showAlert('An error occurred. Please try again.', 'error');
            console.error(error);
        });
}
