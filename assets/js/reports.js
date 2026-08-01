// Reports specific JavaScript
function generateReport(reportType, params = {}) {
    showLoader();

    const queryString = new URLSearchParams(params).toString();
    const url = `../../api/reports/${reportType}.php?${queryString}`;

    makeRequest(url, 'GET')
        .then(response => {
            hideLoader();
            if (response.success) {
                displayReportData(response.data, reportType);
            } else {
                showAlert(response.message || 'Failed to generate report', 'error');
            }
        })
        .catch(error => {
            hideLoader();
            showAlert('Failed to generate report', 'error');
            console.error(error);
        });
}

function displayReportData(data, reportType) {
    const container = document.getElementById('report-data');
    if (!container) return;

    // Clear existing data
    container.innerHTML = '';

    // Display based on report type
    switch (reportType) {
        case 'duty-chart':
            displayDutyChart(data, container);
            break;
        case 'faculty-report':
            displayFacultyReport(data, container);
            break;
        case 'attendance-report':
            displayAttendanceReport(data, container);
            break;
        default:
            container.innerHTML = '<p>No data available</p>';
    }
}

function displayDutyChart(data, container) {
    let html = '<table><thead><tr><th>Room No</th><th>Faculty Name</th><th>Department</th><th>Session</th></tr></thead><tbody>';

    data.forEach(row => {
        html += `<tr>
            <td>${row.room_no}</td>
            <td>${row.faculty_name}</td>
            <td>${row.department}</td>
            <td>${row.session}</td>
        </tr>`;
    });

    html += '</tbody></table>';
    container.innerHTML = html;
}

function displayFacultyReport(data, container) {
    let html = '<table><thead><tr><th>Faculty Name</th><th>Department</th><th>Total Duties</th></tr></thead><tbody>';

    data.forEach(row => {
        html += `<tr>
            <td>${row.name}</td>
            <td>${row.department}</td>
            <td>${row.total_duties}</td>
        </tr>`;
    });

    html += '</tbody></table>';
    container.innerHTML = html;
}

function displayAttendanceReport(data, container) {
    let html = '<table><thead><tr><th>Room No</th><th>Total Students</th><th>Present</th><th>Absent</th></tr></thead><tbody>';

    data.forEach(row => {
        html += `<tr>
            <td>${row.room_no}</td>
            <td>${row.total}</td>
            <td>${row.present}</td>
            <td>${row.absent}</td>
        </tr>`;
    });

    html += '</tbody></table>';
    container.innerHTML = html;
}

function exportReport(format = 'pdf') {
    window.print();
}
