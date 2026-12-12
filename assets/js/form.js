/* ==========================================================================
   Event Registration Form — jQuery enhancements
   ========================================================================== */

$(function () {
    "use strict";

    // CFG from config.js (injected by PHP) — fall back to empty object
    window.CFG = window.CFG || {};

    // --- State ---
    let selectedEvents = {};        // { eventId: true }
    let totalFee = 0;              // running total in ₹

    // --- Render Event Cards ---
    function renderEventCards() {
        const cardsContainer = $('#eventCards');
        if (!cardsContainer.length) return;

        // Only rebuild from JS when we have event data; otherwise keep the
        // server-rendered cards intact (they already came from the DB).
        if (!CFG.events || !CFG.events.length) return;

        cardsContainer.empty();

        CFG.events.forEach(event => {
            const isSelected = selectedEvents[event.id] ? 'selected' : '';
            const card = $(`
                <div class="event-card ${isSelected}" data-event-id="${event.id}"
                     onclick="event.stopPropagation(); selectEvent(${event.id})">
                    <h3>${event.name}</h3>
                    <p>${event.description}</p>
                    <p><strong>Date:</strong> ${event.date}</p>
                    <p><strong>Venue:</strong> ${event.venue}</p>
                    <p class="fee">Fee: ${CFG.app.feeCalculation.currency} ${event.fee.toFixed(2)}</p>
                </div>
            `);
            cardsContainer.append(card);
        });

        updateLiveTotal();
    }

    // --- Select / Deselect Event ---
    window.selectEvent = function (eventId) {
        // Toggle selection
        if (selectedEvents[eventId]) {
            delete selectedEvents[eventId];
        } else {
            // Enforce max events
            if (Object.keys(selectedEvents).length >= CFG.app.MAX_EVENTS) {
                alert('You can select a maximum of ' + CFG.app.MAX_EVENTS + ' events.');
                return;
            }
            selectedEvents[eventId] = true;
        }

        // Re-render to update visual state
        renderEventCards();

        // Enable submit button only if at least one event selected
        enableSubmitButton();
    };

    // --- Update Live Total ---
    function updateLiveTotal() {
        totalFee = 0;
        CFG.events.forEach(event => {
            if (selectedEvents[event.id]) {
                totalFee += Number(event.fee) || 0;
            }
        });

        $('#totalFee').text(totalFee.toFixed(2));
    }

    // --- Enable/Disable Submit Button ---
    function enableSubmitButton() {
        const $btn = $('#submitBtn');
        const hasSelection = Object.keys(selectedEvents).length > 0;
        const hasAllFields = validateFormFields();

        $btn.prop('disabled', !hasSelection || !hasAllFields);
    }

    // --- Form Validation (client-side, mirrors server-side) ---
    function validateFormFields() {
        let valid = true;

        // Full name
        const name = $('#full_name').val().trim();
        const namePattern = /^[A-Za-z\s'\-.]{2,100}$/;
        if (!namePattern.test(name)) {
            valid = false;
            showError('full_name', 'Please enter a valid full name (letters and spaces, minimum 2 characters)');
        } else {
            hideError('full_name');
        }

        // Email
        const email = $('#email').val().trim();
        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailPattern.test(email)) {
            valid = false;
            showError('email', 'Please enter a valid email address');
        } else {
            hideError('email');
        }

        // Mobile number
        const mobile = $('#mobile_number').val().trim();
        const mobilePattern = /^[6-9]\d{9}$/;
        if (!mobilePattern.test(mobile)) {
            valid = false;
            showError('mobile_number', 'Please enter a valid 10-digit Indian mobile number starting with 6-9');
        } else {
            hideError('mobile_number');
        }

        // PIN code
        const pincode = $('#pincode').val().trim();
        const pincodePattern = /^\d{6}$/;
        if (!pincodePattern.test(pincode)) {
            valid = false;
            showError('pincode', 'Please enter a valid 6-digit PIN code');
        } else {
            hideError('pincode');
        }

        // City
        const city = $('#city').val().trim();
        if (!city) {
            valid = false;
            showError('city', 'Please enter your city');
        } else {
            hideError('city');
        }

        // State
        const state = $('#state').val().trim();
        if (!state) {
            valid = false;
            showError('state', 'Please enter your state');
        } else {
            hideError('state');
        }

        // Terms
        const terms = $('#terms').prop('checked');
        if (!terms) {
            valid = false;
            showError('terms', 'Please agree to the terms and conditions');
        } else {
            hideError('terms');
        }

        // At least one event
        const hasEventSelection = Object.keys(selectedEvents).length > 0;
        if (!hasEventSelection) {
            valid = false;
            // Show temporary message
            $('#eventCards').after('<p class="form-error" id="erEvents">Please select at least one event</p>');
        } else {
            $('#erEvents').remove();
        }

        return valid;
    }

    // --- Show/Hide Error Helpers ---
    function showError(field, message) {
        const $input = $(`#${field}`);
        let $error = $(`#er${field}`);

        if (!$error.length) {
            $error = $(`<span class="form-error" id="er${field}">${message}</span>`);
            $input.after($error);
        } else {
            $error.text(message);
        }

        $input.addClass('error-input');
    }

    function hideError(field) {
        const $error = $(`#er${field}`);
        if ($error.length) {
            $error.remove();
        }
        $(`#${field}`).removeClass('error-input');
    }

    // --- Initialise ---
    renderEventCards();

    // --- Form Submission Handling ---
    $('#registrationForm').on('submit', function (e) {
        // Client-side validation before submit
        const isValid = validateFormFields();

        if (!isValid) {
            e.preventDefault();
            return;
        }

        // Show busy state
        $('#submitBtn').prop('disabled', true).text('📤 Submitting...');

        // Gather form data
        const formData = {
            csrf_token: $('#csrfToken').val(),
            full_name: $.trim($('#full_name').val()),
            date_of_birth: $.trim($('#date_of_birth').val()),
            gender: $.trim($('#gender').val()),
            college_organisation: $.trim($('#college_organisation').val()),
            email: $.trim($('#email').val()),
            mobile_number: $.trim($('#mobile_number').val()),
            address: $.trim($('#address').val()),
            city: $.trim($('#city').val()),
            state: $.trim($('#state').val()),
            pincode: $.trim($('#pincode').val()),
            selected_events: Object.keys(selectedEvents),
            total_fee: totalFee,
            payment_mode: $.trim($('input[name="payment_mode"]:checked').val())
        };

        // Submit via AJAX
        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: formData,
            dataType: 'json',
            timeout: 30000,
            success: function (response) {
                if (response && response.success) {
                    // Show confirmation link
                    $('#confirmationLink').show();
                    $('#registrationForm').hide();

                    // Update confirmation link URL with registration ID
                    const regId = response.registration_id;
                    $('#confirmationLink a').prop('href', `confirmation.php?reg=${regId}`);

                    // Store registration ID in localStorage for session check
                    localStorage.setItem('just_registered', regId);
                } else {
                    alert('Registration failed: ' + (response.message || 'Unknown error'));
                    $('#submitBtn').prop('disabled', false).text('🚀 Register');
                }
            },
            error: function (xhr, status, error) {
                let msg = 'Server error. Please try again.';
                if (xhr.status === 0) {
                    msg = 'Network error - could not connect to server';
                } else if (xhr.status === 400) {
                    msg = 'Bad request: ' + (xhr.responseJSON?.message || error);
                } else if (xhr.status === 409) {
                    msg = 'Duplicate registration: ' + (xhr.responseJSON?.message || 'Email + event already registered');
                } else if (xhr.status === 500) {
                    msg = 'Database error. Contact administrator.';
                }
                alert(msg);
                $('#submitBtn').prop('disabled', false).text('🚀 Register');
            }
        });

        e.preventDefault();
    });

    // --- Keyboard accessibility ---
    $('input, select, button').on('keydown', function (e) {
        if (e.key === 'Escape') {
            hideError('full_name');
            hideError('email');
            hideError('mobile_number');
            hideError('pincode');
            hideError('city');
            hideError('state');
            hideError('terms');
            $('#erEvents').remove();
        }
    });
});