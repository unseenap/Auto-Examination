// Invigilation allocation specific JavaScript
function allocateInvigilators(examId) {
    if (!confirm('Allocate invigilators for this exam?')) {
        return;
    }

    showLoader();

    const url = `../../api/invigilation/allocate.php?exam_id=${examId}`;

    makeRequest(url, 'POST')
        .then(response => {
            hideLoader();
            if (response.success) {
                showAlert(response.message, 'success');
                setTimeout(() => {
                    window.location.href = `view-allocation.php?exam_id=${examId}`;
                }, 1500);
            } else {
                showAlert(response.message, 'error');
            }
        })
        .catch(error => {
            hideLoader();
            showAlert('Failed to allocate invigilators', 'error');
            console.error(error);
        });
}

function printDutyChart(examId) {
    window.open(`print-duty-chart.php?exam_id=${examId}`, '_blank');
}

function requestReplacement(dutyId) {
    const reason = prompt('Please enter reason for replacement:');
    if (!reason) {
        return;
    }

    showLoader();

    const data = {
        duty_id: dutyId,
        reason: reason
    };

    makeRequest('../../api/replacement/request.php', 'POST', data)
        .then(response => {
            hideLoader();
            if (response.success) {
                showAlert('Replacement request submitted successfully', 'success');
                setTimeout(() => {
                    location.reload();
                }, 1500);
            } else {
                showAlert(response.message, 'error');
            }
        })
        .catch(error => {
            hideLoader();
            showAlert('Failed to submit replacement request', 'error');
            console.error(error);
        });
}
