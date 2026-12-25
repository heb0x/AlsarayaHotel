
async function refreshDashboard() {
    const loadingOverlay = document.getElementById('loadingOverlay');
    loadingOverlay.classList.add('show');
    
    try {
        const response = await fetch('/Hotel_/api/dashboard_stats.php');
        
        if (!response.ok) {
            throw new Error('HTTP error ' + response.status);
        }
        
        const data = await response.json();
        console.log('Data received:', data);
        
        if (data.success) {
            document.getElementById('roomsCount').innerText = data.rooms_count;
            document.getElementById('bookingsCount').innerText = data.bookings_count;
            document.getElementById('approvedCount').innerText = data.approved_count;
            document.getElementById('availableRooms').innerText = data.available_rooms;
            document.getElementById('servicesCount').innerText = data.services_count;
            document.getElementById('offersCount').innerText = data.offers_count;
            updateRecentBookings(data.recent_bookings);
        } else {
            console.error('API error:', data.error);
        }
    } catch (error) {
        console.error('Fetch error:', error);
    } finally {
        setTimeout(() => loadingOverlay.classList.remove('show'), 500);
    }
}

function updateRecentBookings(bookings) {
    const tableBody = document.getElementById('recentBookingsTable');
    if (!bookings || bookings.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="6" style="text-align:center;">لا توجد حجوزات حديثة</td></tr>';
        return;
    }
    
    let html = '';
    bookings.forEach(booking => {
        html += `
            <tr>
                <td>#${booking.id}</td>
                <td>${escapeHtml(booking.username)}</td>
                <td>${escapeHtml(booking.room_name)}</td>
                <td>${booking.check_in}</td>
                <td>$${parseFloat(booking.total_price || 0).toFixed(2)}</td>
                <td class="status-approved"><i class="fa-solid fa-circle-check"></i> مؤكد</td>
            </tr>
        `;
    });
    tableBody.innerHTML = html;
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

let autoRefresh;
function startAutoRefresh() {
    if (autoRefresh) clearInterval(autoRefresh);
    autoRefresh = setInterval(refreshDashboard, 30000);
}

function stopAutoRefresh() {
    if (autoRefresh) {
        clearInterval(autoRefresh);
        autoRefresh = null;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    startAutoRefresh();
});

window.addEventListener('beforeunload', function() {
    stopAutoRefresh();
});
