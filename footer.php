    <footer class="py-4 bg-dark text-white mt-auto">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-0">&copy; <?php echo date('Y'); ?> MovieBooking. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="#" class="text-white me-3">Privacy Policy</a>
                    <a href="#" class="text-white me-3">Terms of Service</a>
                    <a href="#" class="text-white">Contact Us</a>
                </div>
            </div>
        </div>
    </footer>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const selectedSeats = new Set();
        const bookSeatsBtn = document.getElementById('book-seats-btn');
        const selectedSeatsInput = document.getElementById('selected-seats');
        
        if (bookSeatsBtn && selectedSeatsInput) {
            // Add click event listeners to all available seats
            document.querySelectorAll('.seat-btn:not(.booked):not(.empty)').forEach(seat => {
                seat.addEventListener('click', function() {
                    const seatId = this.getAttribute('data-seat-id');
                    const seatNumber = this.getAttribute('data-seat-number');
                    
                    if (this.classList.contains('selected')) {
                        // Deselect the seat
                        this.classList.remove('selected');
                        selectedSeats.delete(seatId);
                    } else {
                        // Select the seat
                        this.classList.add('selected');
                        selectedSeats.add(seatId);
                    }
                    
                    // Update hidden input and button state
                    selectedSeatsInput.value = Array.from(selectedSeats).join(',');
                    bookSeatsBtn.disabled = selectedSeats.size === 0;
                });
            });
            
            // Handle form submission
            const bookingForm = document.getElementById('booking-form');
            if (bookingForm) {
                bookingForm.addEventListener('submit', function(e) {
                    if (selectedSeats.size === 0) {
                        e.preventDefault();
                        alert('Please select at least one seat.');
                    }
                });
            }
        }
    });
    </script>
</body>
</html> 