document.addEventListener('DOMContentLoaded', function() {
    const selectedSeats = new Set();
    const bookSeatsBtn = document.getElementById('book-seats-btn');
    const selectedSeatsInput = document.getElementById('selected-seats');

    // Add click event listeners to all available seats
    document.querySelectorAll('.seat-btn:not(.booked)').forEach(seat => {
        seat.addEventListener('click', function() {
            const seatId = this.getAttribute('data-seat-id');
            const seatNumber = this.getAttribute('data-seat-number');
            
            console.log('Clicked seat:', seatNumber);
            
            if (this.classList.contains('selected')) {
                // Deselect the seat
                this.classList.remove('selected');
                selectedSeats.delete(seatId);
                console.log('Deselected seat:', seatNumber);
            } else {
                // Select the seat
                this.classList.add('selected');
                selectedSeats.add(seatId);
                console.log('Selected seat:', seatNumber);
            }

            // Update hidden input and button state
            selectedSeatsInput.value = Array.from(selectedSeats).join(',');
            bookSeatsBtn.disabled = selectedSeats.size === 0;
            
            console.log('Selected seats:', selectedSeatsInput.value);
        });
    });

    // Handle form submission
    const bookingForm = document.getElementById('booking-form');
    if (bookingForm) {
        bookingForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (selectedSeats.size === 0) {
                alert('Please select at least one seat.');
                return;
            }

            console.log('Submitting form with seats:', selectedSeatsInput.value);
            this.submit();
        });
    }
}); 