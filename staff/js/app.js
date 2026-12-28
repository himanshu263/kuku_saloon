// staff/js/app.js

let timerInterval;

document.addEventListener('DOMContentLoaded', () => {
    // Check saved theme
    if (localStorage.getItem('theme') === 'dark') {
        document.body.classList.add('dark-mode');
    }
    
    // Load initial data
    loadDashboard();
    loadAppointments();
    
    // Auto refresh data every 60 seconds
    setInterval(() => {
        loadDashboard();
        loadAppointments();
    }, 60000);
});

function toggleDarkMode() {
    document.body.classList.toggle('dark-mode');
    if (document.body.classList.contains('dark-mode')) {
        localStorage.setItem('theme', 'dark');
    } else {
        localStorage.setItem('theme', 'light');
    }
}

async function logout() {
    if(!confirm('Are you sure you want to log out?')) return;
    try {
        await fetch('../api/staff/auth.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'logout'})
        });
        window.location.href = 'login.php';
    } catch(e) {
        console.error(e);
    }
}

function switchView(viewId) {
    // Update Nav
    document.querySelectorAll('.nav-item').forEach(el => el.classList.remove('active'));
    document.querySelector(`.nav-item[data-view="${viewId}"]`).classList.add('active');
    
    // Update Header
    document.getElementById('header-title').innerText = viewId === 'dashboard' ? 'Dashboard' : 'Appointments';
    
    // Update Sections
    document.querySelectorAll('.view-section').forEach(el => el.classList.remove('active'));
    document.getElementById(`view-${viewId}`).classList.add('active');
}

async function loadDashboard() {
    try {
        const res = await fetch('../api/staff/dashboard.php');
        const d = await res.json();
        if (d.success) {
            document.getElementById('kpi-total-apt').innerText = d.data.total_appointments;
            document.getElementById('kpi-completed-svc').innerText = d.data.completed_services;
            document.getElementById('kpi-sales').innerText = d.data.today_sales;
            document.getElementById('kpi-monthly-sales').innerText = d.data.monthly_sales;
            document.getElementById('kpi-monthly-commission').innerText = d.data.monthly_commission;
            document.getElementById('kpi-hours').innerText = d.data.working_hours;
        } else if (res.status === 401) {
            window.location.href = 'login.php';
        }
    } catch(e) {
        console.error('Error loading dashboard', e);
    }
}

async function loadAppointments() {
    try {
        const res = await fetch('../api/staff/appointments.php');
        const d = await res.json();
        if (d.success) {
            renderTimeline(d.appointments);
            renderNextAppointment(d.next_appointment);
        }
    } catch(e) {
        console.error('Error loading appointments', e);
    }
}

function renderTimeline(apts) {
    const container = document.getElementById('appointments-timeline');
    if (apts.length === 0) {
        container.innerHTML = `<div style="text-align:center; padding: 30px; color: var(--text-muted);">No appointments scheduled for today.</div>`;
        return;
    }
    
    let html = '';
    apts.forEach(a => {
        // Parse time
        const timeParts = a.START_TIME.split(':');
        const h = parseInt(timeParts[0]);
        const ampm = h >= 12 ? 'PM' : 'AM';
        const h12 = h % 12 || 12;
        
        let statusBadge = '';
        if (a.STATUS === 'ongoing') statusBadge = '<span style="color:var(--warning); font-size:11px; font-weight:600;"><i class="fas fa-play-circle"></i> In Progress</span>';
        if (a.STATUS === 'completed') statusBadge = '<span style="color:var(--success); font-size:11px; font-weight:600;"><i class="fas fa-check-circle"></i> Completed</span>';
        if (a.STATUS === 'cancelled' || a.STATUS === 'no_show') statusBadge = '<span style="color:var(--danger); font-size:11px; font-weight:600;"><i class="fas fa-times-circle"></i> Cancelled</span>';
        
        html += `
        <div class="apt-card">
            <div class="apt-time">
                <div class="t-main">${h12}:${timeParts[1]}</div>
                <div class="t-sub">${ampm}</div>
            </div>
            <div class="apt-details status-${a.STATUS}">
                <div class="c-name">${a.FULL_NAME}</div>
                <div class="s-name">${a.SERVICE_NAME || 'Multiple Services'}</div>
                <div style="margin-top:5px;">${statusBadge}</div>
                ${getActionButton(a)}
            </div>
        </div>
        `;
    });
    
    container.innerHTML = html;
}

function getActionButton(apt) {
    if (['pending', 'confirmed', 'waiting', 'checked_in'].includes(apt.STATUS)) {
        return `<button class="btn-outline mt-4" style="border-color:var(--primary); color:var(--primary);" onclick="updateStatus(${apt.BOOKING_ID}, 'ongoing')">Start Service</button>`;
    }
    if (apt.STATUS === 'ongoing') {
        return `<button class="btn-outline mt-4" style="border-color:var(--success); color:var(--success);" onclick="updateStatus(${apt.BOOKING_ID}, 'completed')">Complete Service</button>`;
    }
    return '';
}

async function updateStatus(id, newStatus) {
    if (!confirm(`Mark this service as ${newStatus}?`)) return;
    try {
        const res = await fetch('../api/staff/appointments.php', {
            method: 'PATCH',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ booking_id: id, status: newStatus })
        });
        const d = await res.json();
        if (d.success) {
            loadDashboard();
            loadAppointments();
        } else {
            alert(d.error || 'Failed to update status');
        }
    } catch(e) {
        alert('Network error');
    }
}

function renderNextAppointment(apt) {
    const container = document.getElementById('next-apt-container');
    if (timerInterval) clearInterval(timerInterval);
    
    if (!apt) {
        container.innerHTML = '';
        return;
    }
    
    const timeParts = apt.START_TIME.split(':');
    const aptDate = new Date();
    aptDate.setHours(timeParts[0], timeParts[1], 0);
    
    container.innerHTML = `
        <div class="next-apt-widget">
            <div class="countdown" id="countdown-timer">Calculating...</div>
            <div style="font-size:12px; opacity:0.8; margin-bottom:2px;">Next Appointment</div>
            <div class="cust-name">${apt.FULL_NAME}</div>
            <div class="svc-name">${apt.SERVICE_NAME || 'Service'}</div>
            <button class="btn-start" onclick="switchView('appointments')">View Schedule</button>
        </div>
    `;
    
    const timerEl = document.getElementById('countdown-timer');
    
    const updateTimer = () => {
        const now = new Date();
        const diff = aptDate - now;
        
        if (diff < 0) {
            timerEl.innerText = 'Overdue / Ready';
            timerEl.style.background = 'rgba(239, 68, 68, 0.8)'; // Red
            clearInterval(timerInterval);
            return;
        }
        
        const m = Math.floor((diff / 1000 / 60) % 60);
        const h = Math.floor((diff / 1000 / 60 / 60));
        
        if (h > 0) {
            timerEl.innerText = `Starts in ${h}h ${m}m`;
        } else {
            timerEl.innerText = `Starts in ${m} minutes`;
        }
    };
    
    updateTimer();
    timerInterval = setInterval(updateTimer, 60000);
}
