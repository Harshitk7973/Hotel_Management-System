/**
 * THE GRAND ANTIGRAVITY RESORT - Administrative Controls Script
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // --- Room Modal Controls ---
    const addRoomBtn = document.getElementById('add-room-btn');
    const roomModal = document.getElementById('room-modal');
    const modalCloseBtn = document.getElementById('modal-close-btn');
    const modalCancelBtn = document.getElementById('modal-cancel-btn');
    
    const modalTitle = document.getElementById('modal-title');
    const roomForm = document.getElementById('room-form');
    const roomActionInput = document.getElementById('room-action');
    const roomIdInput = document.getElementById('room-id');
    const roomNumberInput = document.getElementById('room_number');
    const roomTypeInput = document.getElementById('type');
    const roomPriceInput = document.getElementById('price_per_night');
    const roomOccupancyInput = document.getElementById('max_occupancy');
    const roomStatusInput = document.getElementById('status');
    const roomDescriptionInput = document.getElementById('description');
    const roomFloorInput = document.getElementById('floor_number');
    const roomAmenitiesInput = document.getElementById('amenities');
    const roomBranchInput = document.getElementById('branch_id');
    const roomVideoInput = document.getElementById('video_path');
    const roomTourInput = document.getElementById('tour_360_path');

    // Open Modal for Add Room
    if (addRoomBtn && roomModal) {
        addRoomBtn.addEventListener('click', function() {
            // Reset Form for Add
            if (roomForm) roomForm.reset();
            if (modalTitle) modalTitle.innerText = 'Add Luxury Room';
            if (roomActionInput) roomActionInput.value = 'add';
            if (roomIdInput) roomIdInput.value = '';
            if (roomFloorInput) roomFloorInput.value = '1';
            if (roomAmenitiesInput) roomAmenitiesInput.value = '';
            if (roomBranchInput) roomBranchInput.value = '1';
            if (roomVideoInput) roomVideoInput.value = '';
            if (roomTourInput) roomTourInput.value = '';
            
            openModal(roomModal);
        });
    }

    // Edit Room buttons trigger
    const editRoomBtns = document.querySelectorAll('.edit-room-btn');
    editRoomBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const number = this.dataset.number;
            const type = this.dataset.type;
            const price = this.dataset.price;
            const occupancy = this.dataset.occupancy;
            const status = this.dataset.status;
            const description = this.dataset.description;
            const floor = this.dataset.floor;
            const amenities = this.dataset.amenities;
            const branch = this.dataset.branch;
            const video = this.dataset.video;
            const tour = this.dataset.tour;

            // Populate Form
            if (modalTitle) modalTitle.innerText = 'Edit Room Detail';
            if (roomActionInput) roomActionInput.value = 'edit';
            if (roomIdInput) roomIdInput.value = id;
            if (roomNumberInput) roomNumberInput.value = number;
            if (roomTypeInput) roomTypeInput.value = type;
            if (roomPriceInput) roomPriceInput.value = price;
            if (roomOccupancyInput) roomOccupancyInput.value = occupancy;
            if (roomStatusInput) roomStatusInput.value = status;
            if (roomDescriptionInput) roomDescriptionInput.value = description;
            if (roomFloorInput) roomFloorInput.value = floor;
            if (roomAmenitiesInput) roomAmenitiesInput.value = amenities;
            if (roomBranchInput) roomBranchInput.value = branch || '1';
            if (roomVideoInput) roomVideoInput.value = video || '';
            if (roomTourInput) roomTourInput.value = tour || '';

            openModal(roomModal);
        });
    });

    // Close Modal Controls
    if (modalCloseBtn) modalCloseBtn.addEventListener('click', () => closeModal(roomModal));
    if (modalCancelBtn) modalCancelBtn.addEventListener('click', () => closeModal(roomModal));

    // Close modal if user clicks outside the modal content box
    if (roomModal) {
        roomModal.addEventListener('click', function(e) {
            if (e.target === roomModal) {
                closeModal(roomModal);
            }
        });
    }

    function openModal(modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden'; // Lock background scrolling
    }

    function closeModal(modal) {
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = ''; // Release scroll lock
        }
    }

    // Delete Confirmation handler
    const deleteBtns = document.querySelectorAll('.confirm-delete');
    deleteBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            const confirmMsg = this.dataset.message || 'Are you sure you want to delete this record?';
            if (!confirm(confirmMsg)) {
                e.preventDefault();
            }
        });
    });

    // --- Interactive 3D Card Tilt Effect ---
    const tiltCards = document.querySelectorAll('.kpi-card, .admin-panel-card');
    tiltCards.forEach(card => {
        card.addEventListener('mousemove', function(e) {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            
            const centerX = rect.width / 2;
            const centerY = rect.height / 2;
            
            // Limit tilt angle to max 5 degrees for sleek look
            const rotateX = ((centerY - y) / centerY) * 5;
            const rotateY = ((x - centerX) / centerX) * 5;
            
            // Set styles dynamically
            card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) translateY(-8px) scale(1.02)`;
        });
        
        card.addEventListener('mouseleave', function() {
            card.style.transform = '';
        });
    });

});
