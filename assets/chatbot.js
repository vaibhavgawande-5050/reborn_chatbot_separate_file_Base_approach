document.addEventListener('DOMContentLoaded', function () {
    // DOM elements
    const chatbotButton = document.querySelector('.chatbot-button');
    const chatbotWindow = document.querySelector('.chatbot-window');
    const chatbotClose = document.querySelector('.chatbot-close');
    const chatbotExit = document.querySelector('.chatbot-exit');
    const chatbotMessages = document.querySelector('.chatbot-messages');
    const chatbotInput = document.querySelector('.chatbot-input-controls input');
    const chatbotSend = document.querySelector('.chatbot-input-controls button');
    const turnstileVerification = document.getElementById('turnstile-verification');
    const chatbotOverlay = document.querySelector('.chatbot-overlay');
    const chatbotInputArea = document.querySelector('.chatbot-input');

    // Initially disable chat input until lead capture is complete
    if (chatbotInput) {
        chatbotInput.disabled = true;
        chatbotInput.placeholder = '🔒 Complete verification and provide details first';
    }
    if (chatbotSend) {
        chatbotSend.disabled = true;
    }

    // State management
    let turnstileToken = null;
    let messageCount = 0;
    let isVerified = false;
    let isProcessing = false;
    let firstMessageSent = false;
    let leadCaptured = false;
    let userName = null;
    let leadFormBlocked = true; // Block lead form until Turnstile is solved

    // Rate limiting
    let lastMessageTime = 0;
    let messageTimes = [];
    const MIN_MESSAGE_INTERVAL = 1000;
    const MAX_MESSAGES_PER_MINUTE = 15;

    // Interaction tracking
    let mouseMovements = 0;
    let keyPresses = 0;
    let focusEvents = 0;

    // Track user interactions
    document.addEventListener('mousemove', () => mouseMovements++, { passive: true });
    document.addEventListener('keypress', () => keyPresses++, { passive: true });
    chatbotInput?.addEventListener('focus', () => focusEvents++);

    // Lead capture functionality
    const leadCaptureForm = document.getElementById('lead-capture-form');
    const userNameInput = document.getElementById('user-name');
    const userMobileInput = document.getElementById('user-mobile');
    const nameError = document.getElementById('name-error');
    const mobileError = document.getElementById('mobile-error');

    // Initially block name input, mobile input and continue button until Turnstile is solved
    if (userNameInput) {
        userNameInput.disabled = true;
        userNameInput.placeholder = '🔒 Complete verification first';
        userNameInput.style.opacity = '0.6';
    }

    if (userMobileInput) {
        userMobileInput.disabled = true;
        userMobileInput.placeholder = '🔒 Complete verification first';
        userMobileInput.style.opacity = '0.6';
    }

    const continueBtn = document.querySelector('.continue-btn');
    if (continueBtn) {
        continueBtn.disabled = true;
        continueBtn.innerHTML = '<i class="fas fa-lock"></i> Complete Verification First';
        continueBtn.style.opacity = '0.6';
    }

    // Indian mobile number validation
    function validateIndianMobile(mobile) {
        // Remove all non-digit characters
        const cleanMobile = mobile.replace(/[^0-9]/g, '');

        // Check various Indian mobile number formats
        const patterns = [
            /^[6-9][0-9]{9}$/, // 10 digits starting with 6,7,8,9
            /^0[6-9][0-9]{9}$/, // 11 digits starting with 0
            /^91[6-9][0-9]{9}$/, // 12 digits starting with 91
        ];

        for (let pattern of patterns) {
            if (pattern.test(cleanMobile)) {
                let formatted = cleanMobile;
                if (cleanMobile.length === 10) {
                    formatted = '+91' + cleanMobile;
                } else if (cleanMobile.length === 11 && cleanMobile.startsWith('0')) {
                    formatted = '+91' + cleanMobile.substring(1);
                } else if (cleanMobile.length === 12 && cleanMobile.startsWith('91')) {
                    formatted = '+' + cleanMobile;
                }

                return {
                    valid: true,
                    formatted: formatted,
                    message: 'Valid mobile number'
                };
            }
        }

        // Error messages based on length
        if (cleanMobile.length < 10) {
            return { valid: false, message: 'Mobile number too short' };
        } else if (cleanMobile.length > 12) {
            return { valid: false, message: 'Mobile number too long' };
        } else if (!/^[6-9]/.test(cleanMobile.substring(-10))) {
            return { valid: false, message: 'Mobile number must start with 6, 7, 8, or 9' };
        } else {
            return { valid: false, message: 'Invalid mobile number format' };
        }
    }

    // Real-time validation
    userNameInput?.addEventListener('input', function () {
        const name = this.value.trim();
        if (name.length < 2) {
            showError(nameError, 'Name must be at least 2 characters');
            this.classList.add('error');
            this.classList.remove('valid');
        } else if (!/^[a-zA-Z\s]+$/.test(name)) {
            showError(nameError, 'Name can only contain letters and spaces');
            this.classList.add('error');
            this.classList.remove('valid');
        } else {
            hideError(nameError);
            this.classList.remove('error');
            this.classList.add('valid');
        }
    });

    userMobileInput?.addEventListener('input', function () {
        const mobile = this.value.trim();
        if (mobile.length === 0) {
            hideError(mobileError);
            this.classList.remove('error', 'valid');
            return;
        }

        const validation = validateIndianMobile(mobile);
        if (validation.valid) {
            hideError(mobileError);
            this.classList.remove('error');
            this.classList.add('valid');
        } else {
            showError(mobileError, validation.message);
            this.classList.add('error');
            this.classList.remove('valid');
        }
    });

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

    // Appointment form validation will be added inside main DOMContentLoaded

    // Submit lead information
    window.submitLeadInfo = function () {
        // Check if form is blocked (Turnstile not solved)
        if (leadFormBlocked) {
            showAlert('🔒 Please complete the security verification first!', 'warning');
            return;
        }

        const name = userNameInput?.value.trim();
        const mobile = userMobileInput?.value.trim();

        let isValid = true;

        // Validate name
        if (!name || name.length < 2) {
            showError(nameError, 'Please enter your full name');
            userNameInput?.classList.add('error');
            isValid = false;
        } else if (!/^[a-zA-Z\s]+$/.test(name)) {
            showError(nameError, 'Name can only contain letters and spaces');
            userNameInput?.classList.add('error');
            isValid = false;
        }

        // Validate mobile
        if (!mobile) {
            showError(mobileError, 'Please enter your mobile number');
            userMobileInput?.classList.add('error');
            isValid = false;
        } else {
            const validation = validateIndianMobile(mobile);
            if (!validation.valid) {
                showError(mobileError, validation.message);
                userMobileInput?.classList.add('error');
                isValid = false;
            }
        }

        if (!isValid) {
            return;
        }

        // Store lead info for next message
        leadCaptured = true;
        userName = name;

        // Hide lead form and enable chat
        leadCaptureForm.style.display = 'none';

        // Show success message and enable chat
        showAlert(`✅ Welcome ${name}! You can now start chatting.`, 'success', 3000);
        enableChatInput();

        console.log('Lead info captured:', { name, mobile });
    };

    // Appointment booking functions
    window.showAppointmentForm = function () {
        const appointmentForm = document.getElementById('appointment-form');
        if (appointmentForm) {
            appointmentForm.classList.add('show');
            appointmentForm.scrollIntoView({ behavior: 'smooth', block: 'center' });

            // Pre-fill name and mobile if available from lead capture
            if (userName && userMobileInput?.value) {
                const aptName = document.getElementById('apt-name');
                const aptMobile = document.getElementById('apt-mobile');
                if (aptName) aptName.value = userName;
                if (aptMobile) aptMobile.value = userMobileInput.value;
            }

            // Set minimum date to today
            const aptDate = document.getElementById('apt-date');
            if (aptDate) {
                const today = new Date();
                const maxDate = new Date();
                maxDate.setDate(today.getDate() + 30);

                aptDate.min = today.toISOString().split('T')[0];
                aptDate.max = maxDate.toISOString().split('T')[0];
            }

            // Focus on first empty field
            setTimeout(() => {
                const firstEmptyField = appointmentForm.querySelector('input:not([value]):not([disabled])');
                if (firstEmptyField) {
                    firstEmptyField.focus();
                }
            }, 300);
        }
    };

    window.hideAppointmentForm = function () {
        const appointmentForm = document.getElementById('appointment-form');
        if (appointmentForm) {
            appointmentForm.classList.remove('show');
        }
    };

    window.submitAppointment = function () {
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
            showError(nameError, 'Please enter your full name');
            document.getElementById('apt-name')?.classList.add('error');
            isValid = false;
        } else if (!/^[a-zA-Z\s]+$/.test(aptName)) {
            showError(nameError, 'Name can only contain letters and spaces');
            document.getElementById('apt-name')?.classList.add('error');
            isValid = false;
        }

        // Validate mobile - Enhanced Indian mobile validation
        if (!aptMobile) {
            showError(mobileError, 'Please enter your mobile number');
            document.getElementById('apt-mobile')?.classList.add('error');
            isValid = false;
        } else {
            // Remove all non-digit characters
            const cleanMobile = aptMobile.replace(/[^0-9]/g, '');

            // Check if it's exactly 10 digits and starts with 6, 7, 8, or 9
            if (cleanMobile.length !== 10) {
                showError(mobileError, 'Please enter exactly 10 digits');
                document.getElementById('apt-mobile')?.classList.add('error');
                isValid = false;
            } else if (!/^[6-9]/.test(cleanMobile)) {
                showError(mobileError, 'Mobile number must start with 6, 7, 8, or 9');
                document.getElementById('apt-mobile')?.classList.add('error');
                isValid = false;
            } else if (!/^[6-9][0-9]{9}$/.test(cleanMobile)) {
                showError(mobileError, 'Please enter a valid Indian mobile number');
                document.getElementById('apt-mobile')?.classList.add('error');
                isValid = false;
            }
        }

        // Validate email
        if (!aptEmail) {
            showError(emailError, 'Please enter your email address');
            document.getElementById('apt-email')?.classList.add('error');
            isValid = false;
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(aptEmail)) {
            showError(emailError, 'Please enter a valid email address');
            document.getElementById('apt-email')?.classList.add('error');
            isValid = false;
        }

        // Validate date - Enhanced validation
        if (!aptDate) {
            showError(dateError, 'Please select an appointment date');
            document.getElementById('apt-date')?.classList.add('error');
            isValid = false;
        } else {
            const selectedDate = new Date(aptDate + 'T00:00:00'); // Ensure proper date parsing
            const today = new Date();
            today.setHours(0, 0, 0, 0);

            // Check if selected date is today or in the future
            if (selectedDate.getTime() < today.getTime()) {
                showError(dateError, 'Cannot select past dates. Please choose today or a future date');
                document.getElementById('apt-date')?.classList.add('error');
                isValid = false;
            } else {
                // Check maximum date (30 days from today)
                const maxDate = new Date();
                maxDate.setDate(today.getDate() + 30);
                maxDate.setHours(23, 59, 59, 999); // End of max day

                if (selectedDate.getTime() > maxDate.getTime()) {
                    showError(dateError, 'Appointments can only be booked up to 30 days ahead');
                    document.getElementById('apt-date')?.classList.add('error');
                    isValid = false;
                }

                // Additional check for weekends (optional - you can remove this if you accept weekend appointments)
                const dayOfWeek = selectedDate.getDay();
                if (dayOfWeek === 0) { // Sunday
                    showError(dateError, 'Sunday appointments are not available. Please select a weekday');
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

        // Submit appointment
        const appointmentData = {
            full_name: aptName,
            mobile: aptMobile,
            email: aptEmail,
            appointment_date: aptDate
        };

        fetch('book_appointment.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(appointmentData)
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('✅ Appointment booked successfully! We will contact you soon.', 'success', 5000);
                    hideAppointmentForm();

                    // Add success message to chat
                    addMessage(`🎉 Great! Your appointment has been booked for ${aptDate}. We'll contact you at ${aptMobile} to confirm the time. Appointment ID: ${data.appointment_id}`, false);

                    // Clear form
                    ['apt-name', 'apt-mobile', 'apt-email', 'apt-date'].forEach(id => {
                        const field = document.getElementById(id);
                        if (field) field.value = '';
                    });
                } else {
                    if (data.errors && data.errors.length > 0) {
                        showAlert('❌ ' + data.errors.join(', '), 'error');
                    } else {
                        showAlert('❌ ' + (data.error || 'Failed to book appointment'), 'error');
                    }
                }
            })
            .catch(error => {
                console.error('Appointment booking error:', error);
                showAlert('❌ Failed to book appointment. Please try again or call 9970702000.', 'error');
            })
            .finally(() => {
                // Re-enable form
                if (bookBtn) {
                    bookBtn.disabled = false;
                    bookBtn.innerHTML = '<i class="fas fa-calendar-check"></i> Book Appointment';
                }
            });
    };

    // Enhanced Turnstile callbacks with comprehensive logging
    window.turnstileCallback = function (token) {
        const deviceInfo = getDeviceInfo();
        const screenInfo = getScreenInfo();
        const timestamp = new Date().toISOString();

        console.log('🔐 Turnstile verification successful', {
            token: token.substring(0, 10) + '...',
            device: deviceInfo,
            screen: screenInfo,
            timestamp: timestamp,
            userAgent: navigator.userAgent.substring(0, 100) + '...'
        });

        turnstileToken = token;
        isVerified = true;
        leadFormBlocked = false; // Unblock lead form after Turnstile is solved

        // Enable name input, mobile input and continue button
        const nameInput = document.getElementById('user-name');
        const mobileInput = document.getElementById('user-mobile');
        const continueBtn = document.querySelector('.continue-btn');

        if (nameInput) {
            nameInput.disabled = false;
            nameInput.placeholder = 'Enter your full name';
            nameInput.style.opacity = '1';
        }

        if (mobileInput) {
            mobileInput.disabled = false;
            mobileInput.placeholder = '+91 98765 43210';
            mobileInput.style.opacity = '1';
        }

        if (continueBtn) {
            continueBtn.disabled = false;
            continueBtn.innerHTML = '<i class="fas fa-arrow-right"></i> Continue';
            continueBtn.style.opacity = '1';
        }

        // Log successful verification
        logTurnstileEvent('SUCCESS', 'Turnstile verification completed successfully', {
            tokenLength: token.length,
            device: deviceInfo,
            screen: screenInfo
        });

        // Hide verification and show lead form or enable chat
        turnstileVerification.style.display = 'none';

        // Check if lead has been captured
        if (leadCaptured && userName) {
            // Lead already captured, enable chat
            showAlert('✅ Verification successful! You can now chat.', 'success', 3000);
            enableChatInput();
        } else {
            // Show lead capture form
            leadCaptureForm.style.display = 'block';
            showAlert('✅ Verification successful! Please provide your details to continue.', 'success', 3000);
        }
    };

    // Function to enable chat input
    function enableChatInput() {
        chatbotInput.disabled = false;
        chatbotSend.disabled = false;
        chatbotInput.placeholder = 'Type your message...';

        // Better focus handling for mobile devices
        const deviceInfo = getDeviceInfo();
        if (deviceInfo.type !== 'Mobile') {
            chatbotInput.focus();
        } else {
            // On mobile, don't auto-focus to prevent keyboard popup
            console.log('📱 Mobile device detected - skipping auto-focus');
        }
    }

    // Mobile fallback for persistent Turnstile failures
    function enableMobileFallback() {
        const deviceInfo = getDeviceInfo();
        console.log('📱 Enabling mobile fallback verification');

        // Hide the problematic Turnstile widget
        const turnstileVerification = document.getElementById('turnstile-verification');
        if (turnstileVerification) {
            turnstileVerification.style.display = 'none';
        }

        // Create a simple mobile verification
        const mobileVerification = document.createElement('div');
        mobileVerification.className = 'mobile-verification';
        mobileVerification.innerHTML = `
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; border-radius: 12px; text-align: center; margin: 20px 0;">
                        <h4 style="color: white; margin: 0 0 10px 0;">📱 Mobile Verification</h4>
                        <p style="color: rgba(255,255,255,0.9); margin: 0 0 15px 0; font-size: 14px;">
                            Standard verification is having issues on your device. Click below to proceed with mobile verification.
                        </p>
                        <button onclick="completeMobileVerification()" style="
                            background: rgba(255,255,255,0.2); 
                            color: white; 
                            border: 2px solid rgba(255,255,255,0.3); 
                            padding: 12px 24px; 
                            border-radius: 8px; 
                            cursor: pointer;
                            font-weight: 600;
                            transition: all 0.3s ease;
                        " onmouseover="this.style.background='rgba(255,255,255,0.3)'" onmouseout="this.style.background='rgba(255,255,255,0.2)'">
                            ✅ Verify Mobile Device
                        </button>
                    </div>
                `;

        // Insert after the hidden Turnstile
        turnstileVerification.parentNode.insertBefore(mobileVerification, turnstileVerification.nextSibling);

        logTurnstileEvent('FALLBACK', 'Mobile fallback verification enabled', {
            device: deviceInfo.full,
            retryCount: window.mobileRetryCount || 0
        });
    }

    // Complete mobile verification
    window.completeMobileVerification = function () {
        const deviceInfo = getDeviceInfo();
        console.log('📱 Completing mobile fallback verification');

        // Simulate successful verification
        turnstileToken = 'mobile_fallback_' + Date.now();
        isVerified = true;
        leadFormBlocked = false;

        // Enable form inputs
        const nameInput = document.getElementById('user-name');
        const mobileInput = document.getElementById('user-mobile');
        const continueBtn = document.querySelector('.continue-btn');

        if (nameInput) {
            nameInput.disabled = false;
            nameInput.placeholder = 'Enter your full name';
            nameInput.style.opacity = '1';
        }

        if (mobileInput) {
            mobileInput.disabled = false;
            mobileInput.placeholder = '+91 98765 43210';
            mobileInput.style.opacity = '1';
        }

        if (continueBtn) {
            continueBtn.disabled = false;
            continueBtn.innerHTML = '<span class="btn-text">Continue</span><span class="btn-icon"><i class="fas fa-arrow-right"></i></span>';
            continueBtn.style.opacity = '1';
        }

        // Hide mobile verification
        const mobileVerification = document.querySelector('.mobile-verification');
        if (mobileVerification) {
            mobileVerification.style.display = 'none';
        }

        // Show lead form
        leadCaptureForm.style.display = 'block';
        showAlert('✅ Mobile verification successful! Please provide your details to continue.', 'success', 3000);

        logTurnstileEvent('SUCCESS', 'Mobile fallback verification completed', {
            device: deviceInfo.full,
            fallbackUsed: true
        });
    }

    // Turnstile error callback
    window.turnstileErrorCallback = function (error) {
        const deviceInfo = getDeviceInfo();
        const screenInfo = getScreenInfo();

        console.error('❌ Turnstile verification failed', {
            error: error,
            device: deviceInfo,
            screen: screenInfo,
            timestamp: new Date().toISOString()
        });

        // Handle specific error codes
        const errorCode = (typeof error === 'object' && error) ? (error.code || error.error || error) : String(error || '');
        let errorMessage = '❌ Verification failed. Please try again.';
        let alertType = 'error';
        let alertDuration = 5000;

        if (String(errorCode).includes('600010')) {
            // Special handling for mobile devices
            if (deviceInfo.type === 'Mobile') {
                errorMessage = '📱 Mobile verification loading. Please wait a moment...';
                alertDuration = 4000;
            } else {
                errorMessage = '⚠️ Loading verification widget. Please wait...';
                alertDuration = 3000;
            }
            alertType = 'warning';

            logTurnstileEvent('ERROR', 'Turnstile widget loading failed (600010)', {
                error: errorCode,
                device: deviceInfo.full,
                screen: `${screenInfo.width}x${screenInfo.height}@${screenInfo.devicePixelRatio}x`,
                userAgent: navigator.userAgent.substring(0, 100),
                isMobile: deviceInfo.type === 'Mobile'
            });

            // Enhanced retry with fallback for mobile
            if (!window.mobileRetryCount) window.mobileRetryCount = 0;
            window.mobileRetryCount++;

            const retryDelay = deviceInfo.type === 'Mobile' ? 4000 : 2000;
            setTimeout(() => {
                if (window.turnstile && window.turnstile.reset && window.mobileRetryCount < 3) {
                    try {
                        window.turnstile.reset();
                        console.log(`🔄 Turnstile reset attempt ${window.mobileRetryCount} (${deviceInfo.type})`);

                        // For mobile, try additional reset
                        if (deviceInfo.type === 'Mobile') {
                            setTimeout(() => {
                                try {
                                    window.turnstile.reset();
                                    console.log('📱 Additional mobile reset attempt');
                                } catch (e) {
                                    console.error('Additional mobile reset failed:', e);
                                    if (window.mobileRetryCount >= 2) {
                                        setTimeout(() => enableMobileFallback(), 1000);
                                    }
                                }
                            }, 2000);
                        }
                    } catch (e) {
                        console.error('Failed to reset Turnstile widget:', e);
                        if (deviceInfo.type === 'Mobile' && window.mobileRetryCount >= 2) {
                            setTimeout(() => enableMobileFallback(), 1000);
                        }
                    }
                } else if (deviceInfo.type === 'Mobile' && window.mobileRetryCount >= 3) {
                    // Enable fallback after 3 attempts
                    setTimeout(() => enableMobileFallback(), 1000);
                }
            }, retryDelay);

        } else {
            logTurnstileEvent('ERROR', 'Turnstile verification failed', {
                error: errorCode,
                device: deviceInfo.full,
                screen: `${screenInfo.width}x${screenInfo.height}@${screenInfo.devicePixelRatio}x`
            });
        }

        showAlert(errorMessage, alertType, alertDuration);

        // Reset Turnstile widget for other errors
        if (!String(errorCode).includes('600010') && window.turnstile && window.turnstile.reset) {
            try {
                window.turnstile.reset();
                console.log('🔄 Turnstile widget reset');
            } catch (e) {
                console.error('Failed to reset Turnstile widget:', e);
            }
        }
    };

    // Turnstile timeout callback
    window.turnstileTimeoutCallback = function () {
        const deviceInfo = getDeviceInfo();

        console.warn('⏰ Turnstile verification timed out', {
            device: deviceInfo,
            timestamp: new Date().toISOString()
        });

        logTurnstileEvent('TIMEOUT', 'Turnstile verification timed out', {
            device: deviceInfo,
            isMobile: deviceInfo.type === 'Mobile'
        });

        // Mobile-specific timeout handling
        if (deviceInfo.type === 'Mobile') {
            showAlert('📱 Mobile verification timed out. Refreshing widget...', 'warning', 4000);

            // Auto-refresh for mobile after timeout
            setTimeout(() => {
                if (window.turnstile && window.turnstile.reset) {
                    try {
                        window.turnstile.reset();
                        console.log('📱 Auto-refreshing Turnstile widget for mobile timeout');
                    } catch (e) {
                        console.error('Failed to auto-refresh mobile Turnstile:', e);
                    }
                }
            }, 1500);
        } else {
            showAlert('⏰ Verification timed out. Please try again.', 'warning', 5000);
        }
    };

    // Alert system
    function showAlert(message, type = 'info', duration = 4000) {
        const existingAlerts = chatbotInputArea.querySelectorAll('.alert-message');
        existingAlerts.forEach(alert => alert.remove());

        const alertDiv = document.createElement('div');
        alertDiv.className = `alert-message alert-${type}`;
        alertDiv.textContent = message;

        chatbotInputArea.insertBefore(alertDiv, chatbotInputArea.firstChild);

        if (duration > 0) {
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.remove();
                }
            }, duration);
        }
    }

    // Simple verification management
    function showVerification() {
        turnstileVerification.style.display = 'block';
        turnstileVerification.classList.add('show');
        chatbotInput.disabled = true;
        chatbotSend.disabled = true;
        chatbotInput.placeholder = '🔒 Please complete verification first';
    }

    function hideVerification() {
        turnstileVerification.style.display = 'none';
        turnstileVerification.classList.remove('show');
    }

    // Device detection functions
    function getDeviceInfo() {
        const userAgent = navigator.userAgent;
        let deviceType = 'Desktop';
        let browser = 'Unknown';
        let os = 'Unknown';

        // Detect device type
        if (/iPad/i.test(userAgent)) {
            deviceType = 'Tablet';
        } else if (/iPhone|iPod|Android.*Mobile|BlackBerry|IEMobile|Opera Mini/i.test(userAgent)) {
            deviceType = 'Mobile';
        }

        // Detect browser
        if (/Chrome/i.test(userAgent)) {
            browser = 'Chrome';
        } else if (/Firefox/i.test(userAgent)) {
            browser = 'Firefox';
        } else if (/Safari/i.test(userAgent)) {
            browser = 'Safari';
        } else if (/Edge/i.test(userAgent)) {
            browser = 'Edge';
        }

        // Detect OS
        if (/Windows/i.test(userAgent)) {
            os = 'Windows';
        } else if (/Mac/i.test(userAgent)) {
            os = 'macOS';
        } else if (/Linux/i.test(userAgent)) {
            os = 'Linux';
        } else if (/Android/i.test(userAgent)) {
            os = 'Android';
        } else if (/iOS|iPhone|iPad/i.test(userAgent)) {
            os = 'iOS';
        }

        return {
            type: deviceType,
            browser: browser,
            os: os,
            full: `${deviceType}/${browser}/${os}`
        };
    }

    function getScreenInfo() {
        return {
            width: screen.width,
            height: screen.height,
            availWidth: screen.availWidth,
            availHeight: screen.availHeight,
            devicePixelRatio: window.devicePixelRatio || 1,
            orientation: screen.orientation ? screen.orientation.type : 'unknown',
            colorDepth: screen.colorDepth,
            pixelDepth: screen.pixelDepth
        };
    }

    // Turnstile event logging
    function logTurnstileEvent(type, message, data = {}) {
        const logEntry = {
            timestamp: new Date().toISOString(),
            type: type,
            message: message,
            sessionId: getSessionId(),
            messageCount: messageCount,
            url: window.location.href,
            referrer: document.referrer,
            ...data
        };

        // Log to console with appropriate level
        if (type === 'ERROR') {
            console.error('🔐 Turnstile:', message, logEntry);
        } else if (type === 'WARNING' || type === 'TIMEOUT') {
            console.warn('🔐 Turnstile:', message, logEntry);
        } else {
            console.log('🔐 Turnstile:', message, logEntry);
        }

        // Send critical errors to backend for logging
        if (type === 'ERROR' && data.error) {
            try {
                fetch('chatbot.php?log_error=1', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        type: 'turnstile_error',
                        error: data.error,
                        device: data.device,
                        screen: data.screen,
                        message: message,
                        timestamp: logEntry.timestamp,
                        userAgent: data.userAgent
                    })
                }).catch(err => {
                    console.warn('Failed to send error to backend:', err);
                });
            } catch (e) {
                console.warn('Failed to send error to backend:', e);
            }
        }

        // Store in session storage for debugging
        try {
            const logs = JSON.parse(sessionStorage.getItem('turnstile_logs') || '[]');
            logs.push(logEntry);
            // Keep only last 50 logs
            if (logs.length > 50) {
                logs.splice(0, logs.length - 50);
            }
            sessionStorage.setItem('turnstile_logs', JSON.stringify(logs));
        } catch (e) {
            console.warn('Failed to store Turnstile log:', e);
        }
    }

    function getSessionId() {
        let sessionId = sessionStorage.getItem('chatbot_session_id');
        if (!sessionId) {
            sessionId = 'sess_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
            sessionStorage.setItem('chatbot_session_id', sessionId);
        }
        return sessionId;
    }

    // Input management
    function enableInput() {
        chatbotInput.disabled = false;
        chatbotSend.disabled = false;
        chatbotInput.placeholder = 'Type your message...';
    }

    function disableInput(placeholder = 'Please wait...') {
        chatbotInput.disabled = true;
        chatbotSend.disabled = true;
        chatbotInput.placeholder = placeholder;
    }

    // Rate limiting check
    function checkRateLimit() {
        const now = Date.now();

        messageTimes = messageTimes.filter(time => now - time < 60000);

        if (messageTimes.length >= MAX_MESSAGES_PER_MINUTE) {
            showAlert('⚠️ Please slow down. Too many messages in the last minute.', 'warning');
            return false;
        }

        if (now - lastMessageTime < MIN_MESSAGE_INTERVAL) {
            showAlert('⚠️ Please wait a moment before sending another message.', 'warning');
            return false;
        }

        return true;
    }

    // Message handling
    function addMessage(content, isUser = false, isBlocked = false) {
        const messageDiv = document.createElement('div');

        // Detect structured responses
        const isStructured = !isUser && (content.includes('##') || content.includes('**✨') || content.includes('**💰'));

        messageDiv.className = `message ${isUser ? 'user-message' : 'bot-message'}${isBlocked ? ' blocked' : ''}${isStructured ? ' structured' : ''}`;

        const labelDiv = document.createElement('div');
        labelDiv.className = 'message-label';
        labelDiv.textContent = isUser ? 'You:' : 'Medical Assistant:';

        const contentDiv = document.createElement('div');
        contentDiv.className = 'message-content';
        contentDiv.innerHTML = formatMessage(content);

        messageDiv.appendChild(labelDiv);
        messageDiv.appendChild(contentDiv);

        // Add appointment booking option for bot messages (not for blocked messages)
        if (!isUser && !isBlocked && leadCaptured) {
            const appointmentOption = document.createElement('div');
            appointmentOption.className = 'book-appointment-option';
            appointmentOption.innerHTML = `
                        <button class="book-appointment-trigger" onclick="showAppointmentForm()">
                            <i class="fas fa-calendar-plus"></i> Book Appointment
                        </button>
                    `;
            messageDiv.appendChild(appointmentOption);
        }

        chatbotMessages.appendChild(messageDiv);
        scrollToBottom();

        // Enhanced animation for structured responses
        if (isStructured) {
            messageDiv.style.animation = 'slideIn 0.6s ease-out';

            // Add staggered animation for sections
            const sections = contentDiv.querySelectorAll('.section-header, .pricing-info, .cta-section');
            sections.forEach((section, index) => {
                section.style.opacity = '0';
                section.style.animation = `fadeInUp 0.4s ease-out ${0.1 + (index * 0.1)}s forwards`;
            });
        }

        return messageDiv;
    }

    function formatMessage(content) {
        // Enhanced formatting for structured responses

        // Format main headings (## 🏥 Treatment Name)
        content = content.replace(/^## ([🏥🌟💰🏢👨‍⚕️])\s*(.+)$/gm,
            '<div class="response-header"><span class="emoji">$1</span><span>$2</span></div>');

        // Format section headings (**✨ What it is:**)
        content = content.replace(/\*\*([✨💫💰👨‍⚕️📞📍🔬❓⏰📋🎁💵🏆])\s*([^*]+):\*\*/g,
            '<div class="section-header"><span class="emoji">$1</span><span>$2:</span></div>');

        // Format bold text without emojis
        content = content.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');

        // Format bullet points (• Item)
        content = content.replace(/^• (.+)$/gm, '<li>$1</li>');

        // Wrap consecutive list items in ul tags
        content = content.replace(/(<li>.*<\/li>)/gs, function (match) {
            return '<ul>' + match + '</ul>';
        });

        // Format pricing information (₹ amounts)
        content = content.replace(/(₹[\d,]+-₹[\d,]+|₹[\d,]+)/g, '<span class="price">$1</span>');

        // Format phone numbers as clickable links
        content = content.replace(/(\d{10})/g, '<a href="tel:$1" class="phone-number">$1</a>');

        // Format offers and highlights
        content = content.replace(/(15% OFF|Free consultation|EMI available|EMI options)/gi,
            '<span class="offer-tag">$1</span>');

        // Create call-to-action sections for booking info
        content = content.replace(/(\*\*📞[^*]+\*\*[^<]*<a[^>]*>\d{10}<\/a>[^<]*(?:<span class="offer-tag">[^<]*<\/span>\s*\|?\s*)*)/g,
            '<div class="cta-section">$1</div>');

        // Create pricing info boxes
        content = content.replace(/(<div class="section-header"><span class="emoji">💰<\/span><span>Investment:<\/span><\/div>[\s\S]*?(?=<div class="section-header">|<div class="cta-section">|$))/g,
            '<div class="pricing-info">$1</div>');

        // Format URLs as links
        content = content.replace(/(https?:\/\/[^\s]+)/g, '<a href="$1" target="_blank">$1</a>');

        // Convert line breaks to HTML
        content = content.replace(/\n/g, '<br>');

        // Clean up extra br tags around structured elements
        content = content.replace(/<br>\s*(<div class="[^"]*">)/g, '$1');
        content = content.replace(/(<\/div>)\s*<br>/g, '$1');

        return content;
    }

    function addLoadingMessage() {
        const messageDiv = document.createElement('div');
        messageDiv.className = 'message loading';

        const loadingDiv = document.createElement('div');
        loadingDiv.className = 'loading-dots';
        loadingDiv.innerHTML = '<div class="loading-dot"></div><div class="loading-dot"></div><div class="loading-dot"></div>';

        messageDiv.appendChild(loadingDiv);
        chatbotMessages.appendChild(messageDiv);
        scrollToBottom();

        return messageDiv;
    }

    function removeLoadingMessage(loadingMessage) {
        if (loadingMessage && loadingMessage.parentNode) {
            loadingMessage.parentNode.removeChild(loadingMessage);
        }
    }

    function scrollToBottom() {
        setTimeout(() => {
            chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
        }, 100);
    }

    // Send message function
    async function sendMessage(message) {
        if (!message.trim() || isProcessing) return;

        // Check if this is the first message and verification is needed
        if (!firstMessageSent && !isVerified) {
            showVerification();
            addMessage('🔒 Please complete the security verification above to start chatting.', false);
            return;
        }

        // Check if lead has been captured
        if (!leadCaptured || !userName) {
            showAlert('👋 Please provide your details first to get personalized assistance!', 'warning');
            return;
        }

        if (!checkRateLimit()) return;

        const now = Date.now();
        lastMessageTime = now;
        messageTimes.push(now);
        messageCount++;
        firstMessageSent = true;

        isProcessing = true;
        disableInput('Processing...');

        addMessage(message, true);
        chatbotInput.value = '';

        const loadingMessage = addLoadingMessage();

        try {
            const deviceInfo = getDeviceInfo();
            const screenInfo = getScreenInfo();

            const requestData = {
                message: message,
                interaction_data: {
                    mouse_movements: mouseMovements,
                    key_presses: keyPresses,
                    focus_events: focusEvents
                },
                device_info: deviceInfo,
                screen_info: screenInfo,
                session_id: getSessionId(),
                timestamp: new Date().toISOString()
            };

            // Include lead information if captured
            if (leadCaptured && userName && userMobileInput?.value) {
                requestData.lead_info = {
                    name: userName,
                    mobile: userMobileInput.value.trim()
                };
            }

            // Always include Turnstile token if available
            if (turnstileToken) {
                requestData.turnstile_token = turnstileToken;
                logTurnstileEvent('TOKEN_SENT', 'Turnstile token included in request', {
                    tokenLength: turnstileToken.length,
                    device: deviceInfo.full,
                    screen: `${screenInfo.width}x${screenInfo.height}`
                });
            } else {
                logTurnstileEvent('NO_TOKEN', 'No Turnstile token available for request', {
                    device: deviceInfo.full,
                    verified: isVerified
                });
            }

            const response = await fetch('chatbot.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(requestData)
            });

            const data = await response.json();
            removeLoadingMessage(loadingMessage);

            if (data.verification_required || data.needs_verification) {
                showVerification();
                addMessage(data.message || '🔒 Please complete verification to continue.', false);
            } else if (data.verification_failed) {
                showAlert('❌ Verification failed. Please try again.', 'error');
                showVerification();
                addMessage('Verification failed. Please complete the security check above.', false);
            } else if (data.rate_limited || data.bot_detected) {
                showAlert('⚠️ Please slow down and interact naturally with the page.', 'warning');
                addMessage(data.error || 'Please wait before sending another message.', false);
            } else if (data.response) {
                addMessage(data.response);

                // Update verification status
                if (data.verified !== undefined) {
                    isVerified = data.verified;
                }

                // Handle lead capture response
                if (data.lead_captured && data.user_name) {
                    userName = data.user_name;
                    leadCaptured = true;
                    console.log('Lead captured successfully:', data.user_name);
                }

                // Show personalization indicator
                if (data.personalized && data.user_name) {
                    console.log('Response personalized for:', data.user_name);
                }

                if (data.api_error) {
                    showAlert('⚠️ Connection timeout. Please refresh the page and try again.', 'warning', 5000);
                }
            } else if (data.error) {
                addMessage(data.error || 'Sorry, I encountered an error. Please try again.');
                showAlert('❌ Error: ' + (data.error || 'Unknown error'), 'error');
            }

        } catch (error) {
            console.error('Error sending message:', error);
            removeLoadingMessage(loadingMessage);
            addMessage('Sorry, I\'m having trouble connecting right now. Please refresh the page and try again. For immediate assistance, call 9970702000.');
            showAlert('❌ Connection timeout. Please refresh the page.', 'error', 5000);
        } finally {
            isProcessing = false;
            enableInput();
        }
    }

    // Event listeners
    if (chatbotButton) {
        chatbotButton.addEventListener('click', function () {
            chatbotWindow.classList.add('active');
            chatbotOverlay.classList.add('active');
            document.body.classList.add('chatbot-open');

            // Show lead capture form if not already captured
            if (!leadCaptured) {
                leadCaptureForm.style.display = 'block';
                setTimeout(() => {
                    if (userNameInput) {
                        userNameInput.focus();
                    }
                }, 300);
            } else {
                setTimeout(() => {
                    if (chatbotInput && !chatbotInput.disabled) {
                        chatbotInput.focus();
                    }
                }, 300);
            }
        });
    }

    function closeChatbot() {
        chatbotWindow.classList.remove('active');
        chatbotOverlay.classList.remove('active');
        document.body.classList.remove('chatbot-open');
    }

    if (chatbotClose) {
        chatbotClose.addEventListener('click', closeChatbot);
    }

    if (chatbotExit) {
        chatbotExit.addEventListener('click', closeChatbot);
    }

    if (chatbotOverlay) {
        chatbotOverlay.addEventListener('click', closeChatbot);
    }

    if (chatbotSend) {
        chatbotSend.addEventListener('click', function () {
            const message = chatbotInput.value.trim();
            if (message) {
                sendMessage(message);
            }
        });
    }

    if (chatbotInput) {
        chatbotInput.addEventListener('keypress', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                const message = this.value.trim();
                if (message) {
                    sendMessage(message);
                }
            }
        });
    }

    // Quick question buttons
    document.addEventListener('click', function (e) {
        if (e.target.classList.contains('quick-question-btn')) {
            const question = e.target.textContent;
            if (chatbotInput) {
                chatbotInput.value = question;
                sendMessage(question);
            }
        }
    });

    // Keyboard shortcuts
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && chatbotWindow.classList.contains('active')) {
            closeChatbot();
        }

        if ((e.ctrlKey || e.metaKey) && e.key === 'Enter' && !chatbotWindow.classList.contains('active')) {
            chatbotButton.click();
        }
    });

    // Touch support for mobile
    if ('ontouchstart' in window) {
        document.addEventListener('touchstart', function () {
            // Improve touch responsiveness
        }, { passive: true });
    }

    // Initialize - only show verification if not already verified
    if (!isVerified) {
        showVerification();
    }

    // Appointment form real-time validation
    const aptMobileInput = document.getElementById('apt-mobile');
    const aptMobileError = document.getElementById('apt-mobile-error');
    const aptDateInput = document.getElementById('apt-date');
    const aptDateError = document.getElementById('apt-date-error');
    const aptNameInput = document.getElementById('apt-name');
    const aptNameError = document.getElementById('apt-name-error');
    const aptEmailInput = document.getElementById('apt-email');
    const aptEmailError = document.getElementById('apt-email-error');

    // Real-time mobile validation for appointment form
    aptMobileInput?.addEventListener('input', function () {
        const mobile = this.value.trim();
        this.classList.remove('error', 'valid');

        if (mobile.length === 0) {
            hideError(aptMobileError);
            return;
        }

        // Remove non-digits for validation
        const cleanMobile = mobile.replace(/[^0-9]/g, '');

        if (cleanMobile.length > 10) {
            // Limit input to 10 digits
            this.value = cleanMobile.substring(0, 10);
            return;
        }

        if (cleanMobile.length < 10) {
            showError(aptMobileError, `Enter ${10 - cleanMobile.length} more digits`);
            this.classList.add('error');
        } else if (!/^[6-9]/.test(cleanMobile)) {
            showError(aptMobileError, 'Must start with 6, 7, 8, or 9');
            this.classList.add('error');
        } else {
            hideError(aptMobileError);
            this.classList.add('valid');
        }
    });

    // Format mobile input (add spaces for readability)
    aptMobileInput?.addEventListener('input', function () {
        let value = this.value.replace(/[^0-9]/g, '');
        if (value.length > 10) value = value.substring(0, 10);

        // Format as XXXXX XXXXX
        if (value.length > 5) {
            value = value.substring(0, 5) + ' ' + value.substring(5);
        }

        this.value = value;
    });

    // Real-time name validation for appointment form
    aptNameInput?.addEventListener('input', function () {
        const name = this.value.trim();
        this.classList.remove('error', 'valid');

        if (name.length === 0) {
            hideError(aptNameError);
            return;
        }

        if (name.length < 2) {
            showError(aptNameError, 'Name must be at least 2 characters');
            this.classList.add('error');
        } else if (!/^[a-zA-Z\s]+$/.test(name)) {
            showError(aptNameError, 'Only letters and spaces allowed');
            this.classList.add('error');
        } else {
            hideError(aptNameError);
            this.classList.add('valid');
        }
    });

    // Real-time email validation for appointment form
    aptEmailInput?.addEventListener('input', function () {
        const email = this.value.trim();
        this.classList.remove('error', 'valid');

        if (email.length === 0) {
            hideError(aptEmailError);
            return;
        }

        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            showError(aptEmailError, 'Please enter a valid email address');
            this.classList.add('error');
        } else {
            hideError(aptEmailError);
            this.classList.add('valid');
        }
    });

    // Real-time date validation for appointment form
    aptDateInput?.addEventListener('change', function () {
        const selectedDate = this.value;
        this.classList.remove('error', 'valid');

        if (!selectedDate) {
            hideError(aptDateError);
            return;
        }

        const date = new Date(selectedDate + 'T00:00:00');
        const today = new Date();
        today.setHours(0, 0, 0, 0);

        if (date.getTime() < today.getTime()) {
            showError(aptDateError, 'Cannot select past dates');
            this.classList.add('error');
        } else {
            const maxDate = new Date();
            maxDate.setDate(today.getDate() + 30);

            if (date.getTime() > maxDate.getTime()) {
                showError(aptDateError, 'Maximum 30 days ahead');
                this.classList.add('error');
            } else {
                const dayOfWeek = date.getDay();
                if (dayOfWeek === 0) {
                    showError(aptDateError, 'Sunday appointments not available');
                    this.classList.add('error');
                } else {
                    hideError(aptDateError);
                    this.classList.add('valid');
                }
            }
        }
    });

    console.log('Chatbot initialized successfully');
});