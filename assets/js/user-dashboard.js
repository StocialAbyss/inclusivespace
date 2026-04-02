const bookingTabs = document.querySelectorAll('#bookingTabs [role="tab"]');

class BookingCalendar {
    constructor(containerId, bookingData) {
        this.container = document.getElementById(containerId);
        // Store the dictionary of bookings { "YYYY-MM-DD": [{room, time}] }
        this.bookingData = bookingData || {}; 
        
        this.currentDate = new Date();
        this.currentMonth = this.currentDate.getMonth();
        this.currentYear = this.currentDate.getFullYear();
        
        this.monthNames = [
            "January", "February", "March", "April", "May", "June", 
            "July", "August", "September", "October", "November", "December"
        ];
        
        this.init();
    }

    init() {
        if (!this.container) return;
        
        // Create the main wrappers
        this.calendarWrapper = document.createElement('div');
        this.detailsPanel = document.createElement('div');
        this.detailsPanel.className = 'cal-details';
        
        this.container.appendChild(this.calendarWrapper);
        this.container.appendChild(this.detailsPanel);
        
        this.render();
    }

    changeMonth(offset) {
        this.currentMonth += offset;
        if (this.currentMonth < 0) {
            this.currentMonth = 11;
            this.currentYear--;
        } else if (this.currentMonth > 11) {
            this.currentMonth = 0;
            this.currentYear++;
        }
        this.detailsPanel.classList.remove('active'); // Hide details when changing months
        this.render();
    }

    formatDateString(year, month, day) {
        const m = String(month + 1).padStart(2, '0');
        const d = String(day).padStart(2, '0');
        return `${year}-${m}-${d}`;
    }

    showDetails(dateStr, bookings) {
        // Format the date nicely (e.g., "April 15, 2026")
        const dateObj = new Date(dateStr);
        const niceDate = this.monthNames[dateObj.getMonth()] + " " + dateObj.getDate() + ", " + dateObj.getFullYear();
        
        let html = `<h4>Bookings for ${niceDate}</h4>`;
        
        bookings.forEach(b => {
            html += `<p><strong>${b.room_name}</strong> - ${b.time}</p>`;
        });
        
        this.detailsPanel.innerHTML = html;
        this.detailsPanel.classList.add('active');
    }

    render() {
        this.calendarWrapper.innerHTML = ''; // Clear only the calendar part

        // --- 1. Draw Header ---
        const header = document.createElement('div');
        header.className = 'cal-header';
        
        const prevBtn = document.createElement('button');
        prevBtn.className = 'cal-btn';
        prevBtn.innerHTML = '&larr;';
        prevBtn.onclick = () => this.changeMonth(-1);

        const title = document.createElement('h2');
        title.innerText = `${this.monthNames[this.currentMonth]} ${this.currentYear}`;

        const nextBtn = document.createElement('button');
        nextBtn.className = 'cal-btn';
        nextBtn.innerHTML = '&rarr;';
        nextBtn.onclick = () => this.changeMonth(1);

        header.appendChild(prevBtn);
        header.appendChild(title);
        header.appendChild(nextBtn);
        this.calendarWrapper.appendChild(header);

        // --- 2. Draw Grid ---
        const grid = document.createElement('div');
        grid.className = 'cal-grid';

        const days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        days.forEach(day => {
            const el = document.createElement('div');
            el.className = 'cal-day-name';
            el.innerText = day;
            grid.appendChild(el);
        });

        const firstDayOfMonth = new Date(this.currentYear, this.currentMonth, 1).getDay();
        const daysInMonth = new Date(this.currentYear, this.currentMonth + 1, 0).getDate();

        for (let i = 0; i < firstDayOfMonth; i++) {
            const empty = document.createElement('div');
            empty.className = 'cal-day empty';
            grid.appendChild(empty);
        }

        for (let i = 1; i <= daysInMonth; i++) {
            const dayEl = document.createElement('div');
            dayEl.className = 'cal-day';
            dayEl.innerText = i;

            const dateStr = this.formatDateString(this.currentYear, this.currentMonth, i);
            
            // If this date exists in our dictionary, add interactivity!
            if (this.bookingData[dateStr]) {
                const dayBookings = this.bookingData[dateStr];
                
                dayEl.classList.add('has-booking');
                
                // Add hover text for desktop users
                dayEl.title = `${dayBookings.length} booking(s) on this date. Click to view.`;
                
                // Add click event to open the panel
                dayEl.onclick = () => this.showDetails(dateStr, dayBookings);
            }

            grid.appendChild(dayEl);
        }

        this.calendarWrapper.appendChild(grid);
    }
}

// Start the calendar!
document.addEventListener('DOMContentLoaded', () => {
    const bookedData = window.userBookingData || {};
    new BookingCalendar('interactiveCalendar', bookedData);
});

bookingTabs.forEach((button, index) => {
    button.addEventListener("keydown", (event) => {
        if (event.key !== "ArrowRight" && event.key !== "ArrowLeft") {
            return;
        }

        event.preventDefault();
        const direction = event.key === "ArrowRight" ? 1 : -1;
        const nextIndex = (index + direction + bookingTabs.length) % bookingTabs.length;
        const nextButton = bookingTabs[nextIndex];
        if (nextButton) {
            nextButton.focus();
            nextButton.click();
        }
    });
});
