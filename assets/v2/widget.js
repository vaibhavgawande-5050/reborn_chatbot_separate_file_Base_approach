/**
 * Reborn Chatbot Widget - Extended Functionality
 * Version: 2.0.0
 * Additional features and appointment booking
 */

(function () {
    'use strict';

    // Wait for core to be loaded
    if (!window.RebornChatbotCore) {
        console.warn('RebornChatbotCore not found, retrying...');
        setTimeout(() => {
            if (window.RebornChatbotCore) {
                initializeWidgetExtensions();
            }
        }, 1000);
        return;
    }

    initializeWidgetExtensions();

    function initializeWidgetExtensions() {
        console.log('🔧 Loading Reborn Chatbot Widget Extensions');

        // Extend the core with appointment functionality
        const core = window.RebornChatbotCore;

        // Enhanced appointment form submission
        core.submitAppointment = async function () {
            const aptName = document.getElementById('apt-name')?.value.trim();
            const aptMobile = document.getElementById('apt-mobile')?.value.trim();
            const aptEmail = document.getElementById('apt-email')?.value.trim();
            const aptDate = document.getElementById('apt-date')?.value;

            const nameError = document.getElementById('apt-name-error');
            const mobileError = document.getElementById('apt-mobile-error');
            const emailError = document.getElementById('apt-email-error');
            const dateError = document.getElementById('apt-date-error');

            // Clear previous errors
            [nameError, mobileError, emailError, dateError].forEach(error => {
                if (error) {
                    error.classList.remove('show');
                    error.textContent = '';
                }
            });

            // Clear error styling
            ['apt-name', 'apt-mobile', 'apt-email', 'apt-date'].forEach(id => {
                const field = document.getElementById(id);
                if (field) {
                    field.classList.remove('error');
                }
            });

            let isValid = true;

            // Validate name
            if (!aptName || aptName.length < 2) {
                this.showError(nameError, 'Please enter your full name');
                document.getElementById('apt-name')?.classList.add('error');
                isValid = false;
            } else if (!/^[a-zA-Z\s]+$/.test(aptName)) {
                this.showError(nameError, 'Name can only contain letters and spaces');
                document.getElementById('apt-name')?.classList.add('error');
                isValid = false;
            }

            // Validate mobile
            if (!aptMobile) {
                this.showError(mobileError, 'Please enter your mobile number');
                document.getElementById('apt-mobile')?.classList.add('error');
                isValid = false;
            } else {
                const cleanMobile = aptMobile.replace(/[^0-9]/g, '');
                if (cleanMobile.length !== 10) {
                    this.showError(mobileError, 'Please enter exactly 10 digits');
                    document.getElementById('apt-mobile')?.classList.add('error');
                    isValid = false;
                } else if (!/^[6-9]/.test(cleanMobile)) {
                    this.showError(mobileError, 'Mobile number must start with 6, 7, 8, or 9');
                    document.getElementById('apt-mobile')?.classList.add('error');
                    isValid = false;
                }
            }

            // Validate email
            if (!aptEmail) {
                this.showError(emailError, 'Please enter your email address');
                document.getElementById('apt-email')?.classList.add('error');
                isValid = false;
            } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(aptEmail)) {
                this.showError(emailError, 'Please enter a valid email address');
                document.getElementById('apt-email')?.classList.add('error');
                isValid = false;
            }

            // Validate date
            if (!aptDate) {
                this.showError(dateError, 'Please select an appointment date');
                document.getElementById('apt-date')?.classList.add('error');
                isValid = false;
            } else {
                const selectedDate = new Date(aptDate + 'T00:00:00');
                const today = new Date();
                today.setHours(0, 0, 0, 0);

                if (selectedDate.getTime() < today.getTime()) {
                    this.showError(dateError, 'Cannot select past dates. Please choose today or a future date');
                    document.getElementById('apt-date')?.classList.add('error');
                    isValid = false;
                } else {
                    const maxDate = new Date();
                    maxDate.setDate(today.getDate() + 30);
                    maxDate.setHours(23, 59, 59, 999);

                    if (selectedDate.getTime() > maxDate.getTime()) {
                        this.showError(dateError, 'Appointments can only be booked up to 30 days ahead');
                        document.getElementById('apt-date')?.classList.add('error');
                        isValid = false;
                    }

                    const dayOfWeek = selectedDate.getDay();
                    if (dayOfWeek === 0) {
                        this.showError(dateError, 'Sunday appointments are not available. Please select a weekday');
                        document.getElementById('apt-date')?.classList.add('error');
                        isValid = false;
                    }
                }
            }

            if (!isValid) {
                return;
            }

            // Disable form during submission
            const bookBtn = document.getElementById('book-appointment-btn');
            if (bookBtn) {
                bookBtn.disabled = true;
                bookBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Booking...';
            }

            try {
                const response = await fetch('/api/v2/appointment', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        full_name: aptName,
                        mobile: aptMobile,
                        email: aptEmail,
                        appointment_date: aptDate,
                        session_id: this.sessionId,
                        client_id: 'demo'
                    })
                });

                const data = await response.json();

                if (data.success) {
                    this.showAlert('✅ Appointment booked successfully! We will contact you soon.', 'success', 5000);
                    this.hideAppointmentForm();

                    // Add success message to chat
                    this.addMessage(`🎉 Great! Your appointment has been booked for ${aptDate}. We'll contact you at ${aptMobile} to confirm the time. Appointment ID: ${data.appointment_id}`, false);

                    // Clear form
                    ['apt-name', 'apt-mobile', 'apt-email', 'apt-date'].forEach(id => {
                        const field = document.getElementById(id);
                        if (field) field.value = '';
                    });
                } else {
                    if (data.errors && data.errors.length > 0) {
                        this.showAlert('❌ ' + data.errors.join(', '), 'error');
                    } else {
                        this.showAlert('❌ ' + (data.error || 'Failed to book appointment'), 'error');
                    }
                }
            } catch (error) {
                console.error('Appointment booking error:', error);
                this.showAlert('❌ Failed to book appointment. Please try again or call 9970702000.', 'error');
            } finally {
                // Re-enable form
                if (bookBtn) {
                    bookBtn.disabled = false;
                    bookBtn.innerHTML = '<i class="fas fa-calendar-check"></i> Book Appointment';
                }
            }
        };

        // Hide appointment form
        core.hideAppointmentForm = function () {
            const appointmentForm = document.getElementById('appointment-form');
            if (appointmentForm) {
                appointmentForm.classList.remove('show');
                appointmentForm.style.display = 'none';
            }
        };

        // Enhanced mobile input formatting
        setupMobileInputFormatting();

        // Setup appointment form validation
        setupAppointmentFormValidation();

        // Setup date input constraints
        setupDateInputConstraints();

        console.log('✅ Reborn Chatbot Widget Extensions loaded');
    }

    function setupMobileInputFormatting() {
        // Format mobile input for appointment form
        const aptMobileInput = document.getElementById('apt-mobile');
        if (aptMobileInput) {
            aptMobileInput.addEventListener('input', function () {
                let value = this.value.replace(/[^0-9]/g, '');
                if (value.length > 10) value = value.substring(0, 10);

                // Format as XXXXX XXXXX
                if (value.length > 5) {
                    value = value.substring(0, 5) + ' ' + value.substring(5);
                }

                this.value = value;
            });
        }
    }

    function setupAppointmentFormValidation() {
        const aptNameInput = document.getElementById('apt-name');
        const aptMobileInput = document.getElementById('apt-mobile');
        const aptEmailInput = document.getElementById('apt-email');
        const aptDateInput = document.getElementById('apt-date');

        // Real-time name validation
        if (aptNameInput) {
            aptNameInput.addEventListener('input', function () {
                const name = this.value.trim();
                const errorElement = document.getElementById('apt-name-error');

                this.classList.remove('error', 'valid');

                if (name.length === 0) {
                    hideError(errorElement);
                    return;
                }

                if (name.length < 2) {
                    showError(errorElement, 'Name must be at least 2 characters');
                    this.classList.add('error');
                } else if (!/^[a-zA-Z\s]+$/.test(name)) {
                    showError(errorElement, 'Only letters and spaces allowed');
                    this.classList.add('error');
                } else {
                    hideError(errorElement);
                    this.classList.add('valid');
                }
            });
        }

        // Real-time mobile validation
        if (aptMobileInput) {
            aptMobileInput.addEventListener('input', function () {
                const mobile = this.value.trim();
                const errorElement = document.getElementById('apt-mobile-error');

                this.classList.remove('error', 'valid');

                if (mobile.length === 0) {
                    hideError(errorElement);
                    return;
                }

                const cleanMobile = mobile.replace(/[^0-9]/g, '');

                if (cleanMobile.length < 10) {
                    showError(errorElement, `Enter ${10 - cleanMobile.length} more digits`);
                    this.classList.add('error');
                } else if (!/^[6-9]/.test(cleanMobile)) {
                    showError(errorElement, 'Must start with 6, 7, 8, or 9');
                    this.classList.add('error');
                } else {
                    hideError(errorElement);
                    this.classList.add('valid');
                }
            });
        }

        // Real-time email validation
        if (aptEmailInput) {
            aptEmailInput.addEventListener('input', function () {
                const email = this.value.trim();
                const errorElement = document.getElementById('apt-email-error');

                this.classList.remove('error', 'valid');

                if (email.length === 0) {
                    hideError(errorElement);
                    return;
                }

                if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                    showError(errorElement, 'Please enter a valid email address');
                    this.classList.add('error');
                } else {
                    hideError(errorElement);
                    this.classList.add('valid');
                }
            });
        }

        // Real-time date validation
        if (aptDateInput) {
            aptDateInput.addEventListener('change', function () {
                const selectedDate = this.value;
                const errorElement = document.getElementById('apt-date-error');

                this.classList.remove('error', 'valid');

                if (!selectedDate) {
                    hideError(errorElement);
                    return;
                }

                const date = new Date(selectedDate + 'T00:00:00');
                const today = new Date();
                today.setHours(0, 0, 0, 0);

                if (date.getTime() < today.getTime()) {
                    showError(errorElement, 'Cannot select past dates');
                    this.classList.add('error');
                } else {
                    const maxDate = new Date();
                    maxDate.setDate(today.getDate() + 30);

                    if (date.getTime() > maxDate.getTime()) {
                        showError(errorElement, 'Maximum 30 days ahead');
                        this.classList.add('error');
                    } else {
                        const dayOfWeek = date.getDay();
                        if (dayOfWeek === 0) {
                            showError(errorElement, 'Sunday appointments not available');
                            this.classList.add('error');
                        } else {
                            hideError(errorElement);
                            this.classList.add('valid');
                        }
                    }
                }
            });
        }
    }

    function setupDateInputConstraints() {
        const aptDateInput = document.getElementById('apt-date');
        if (aptDateInput) {
            const today = new Date();
            const maxDate = new Date();
            maxDate.setDate(today.getDate() + 30);

            aptDateInput.min = today.toISOString().split('T')[0];
            aptDateInput.max = maxDate.toISOString().split('T')[0];
        }
    }

    function showError(errorElement, message) {
        if (errorElement) {
            errorElement.textContent = message;
            errorElement.classList.add('show');
        }
    }

    function hideError(errorElement) {
        if (errorElement) {
            errorElement.classList.remove('show');
        }
    }

})();