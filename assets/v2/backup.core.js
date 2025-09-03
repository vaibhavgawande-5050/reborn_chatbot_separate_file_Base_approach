/**
 * Reborn Chatbot Widget - Core JavaScript
 * Version: 2.0.0
 * Matches backup.index.html functionality exactly
 */

(function () {
    'use strict';

    console.log('🚀 Core.js IIFE started');

    // Prevent multiple initialization
    if (window.RebornChatbotCore) {
        console.warn('RebornChatbotCore already initialized');
        return;
    }

    console.log('🏗️ No existing RebornChatbotCore found, proceeding with initialization');

    class RebornChatbotCore {
        constructor() {
            try {
                console.log('🏗️ Initializing RebornChatbotCore constructor...');

                this.isInitialized = false;
                this.sessionId = null;
                this.turnstileToken = null;
                this.messageCount = 0;
                this.isVerified = false;
                this.isProcessing = false;
                this.firstMessageSent = false;
                this.leadCaptured = false;
                this.userName = null;
                this.leadFormBlocked = true;

                // Rate limiting
                this.lastMessageTime = 0;
                this.messageTimes = [];
                this.MIN_MESSAGE_INTERVAL = 1000;
                this.MAX_MESSAGES_PER_MINUTE = 15;

                // Interaction tracking
                this.mouseMovements = 0;
                this.keyPresses = 0;
                this.focusEvents = 0;

                // DOM elements
                this.elements = {};

                console.log('✅ Constructor properties set, calling init...');
                this.init();
            } catch (error) {
                console.error('❌ Error in constructor:', error);
                throw error;
            }
        }

        init() {
            console.log('🚀 Initializing Reborn Chatbot Core v2.0.0');

            // Wait for DOM and widget elements
            this.waitForElements();
        }

        waitForElements() {
            try {
                // Check if widget button exists (main indicator that templates are loaded)
                const button = document.getElementById('rcb-widget-button');

                if (button) {
                    console.log('✅ Widget elements found, setting up...');
                    this.setupWidget();
                } else {
                    console.log('⏳ Waiting for widget elements...');
                    // Retry every 100ms until elements are found, with timeout
                    if (!this.waitStartTime) {
                        this.waitStartTime = Date.now();
                    }

                    // Timeout after 10 seconds
                    if (Date.now() - this.waitStartTime > 10000) {
                        console.error('❌ Timeout waiting for widget elements');
                        return;
                    }

                    setTimeout(() => this.waitForElements(), 100);
                }
            } catch (error) {
                console.error('❌ Error in waitForElements:', error);
            }
        }

        setupWidget() {
            try {
                console.log('🔧 Setting up widget...');

                // Cache elements and validate
                if (!this.cacheElements()) {
                    console.error('❌ Failed to cache elements, retrying...');
                    setTimeout(() => this.waitForElements(), 500);
                    return;
                }

                console.log('📜 Loading Turnstile script...');
                this.loadTurnstileScript();

                console.log('🎧 Setting up event listeners...');
                this.setupEventListeners();

                console.log('👆 Setting up interaction tracking...');
                this.setupInteractionTracking();

                console.log('🔧 Initializing state...');
                this.initializeState();

                console.log('🔐 Setting up Turnstile callbacks...');
                this.setupTurnstileCallbacks();

                console.log('📊 Initializing Turnstile logging...');
                this.initializeTurnstileLogging();

                console.log('✅ Checking existing verification...');
                this.checkExistingVerification();

                console.log('✅ Reborn Chatbot Core initialized successfully');
                this.isInitialized = true;
            } catch (error) {
                console.error('❌ Error in setupWidget:', error);
                console.error('Stack trace:', error.stack);
            }
        }

        cacheElements() {
            console.log('🔍 Caching DOM elements...');

            this.elements = {
                button: document.getElementById('rcb-widget-button'),
                window: document.getElementById('rcb-widget-window'),
                overlay: document.querySelector('.chatbot-overlay'),
                messages: document.getElementById('rcb-widget-messages'),
                input: document.querySelector('.chatbot-input-controls input'),
                sendBtn: document.querySelector('.chatbot-input-controls button'),
                closeBtn: document.querySelector('.chatbot-close'),
                exitBtn: document.querySelector('.chatbot-exit'),

                // Forms
                turnstileVerification: document.getElementById('turnstile-verification'),
                leadForm: document.getElementById('lead-capture-form'),
                appointmentForm: document.getElementById('appointment-form'),

                // Lead form elements
                userNameInput: document.getElementById('user-name'),
                userMobileInput: document.getElementById('user-mobile'),
                continueBtn: document.getElementById('continue-btn'),
                nameError: document.getElementById('name-error'),
                mobileError: document.getElementById('mobile-error'),

                // Appointment form elements
                aptNameInput: document.getElementById('apt-name'),
                aptMobileInput: document.getElementById('apt-mobile'),
                aptEmailInput: document.getElementById('apt-email'),
                aptDateInput: document.getElementById('apt-date'),
                bookBtn: document.getElementById('book-appointment-btn'),

                // Input area
                inputArea: document.querySelector('.chatbot-input')
            };

            // Validate critical elements
            const criticalElements = ['button', 'window', 'messages'];
            const missingElements = criticalElements.filter(key => !this.elements[key]);

            if (missingElements.length > 0) {
                console.error('❌ Missing critical elements:', missingElements);
                return false;
            }

            console.log('✅ All critical elements found');
            return true;
        }

        setupEventListeners() {
            // Main widget controls
            if (this.elements.button) {
                this.elements.button.addEventListener('click', () => this.openChat());
            }

            if (this.elements.closeBtn) {
                this.elements.closeBtn.addEventListener('click', () => this.closeChat());
            }

            if (this.elements.exitBtn) {
                this.elements.exitBtn.addEventListener('click', () => this.closeChat());
            }

            if (this.elements.overlay) {
                this.elements.overlay.addEventListener('click', () => this.closeChat());
            }

            // Chat input
            if (this.elements.sendBtn) {
                this.elements.sendBtn.addEventListener('click', () => this.handleSendMessage());
            }

            if (this.elements.input) {
                this.elements.input.addEventListener('keypress', (e) => {
                    if (e.key === 'Enter' && !e.shiftKey) {
                        e.preventDefault();
                        this.handleSendMessage();
                    }
                });
            }

            // Lead form validation
            if (this.elements.userNameInput) {
                this.elements.userNameInput.addEventListener('input', () => this.validateName());
            }

            if (this.elements.userMobileInput) {
                this.elements.userMobileInput.addEventListener('input', () => this.validateMobile());
            }

            // Quick question buttons
            document.addEventListener('click', (e) => {
                if (e.target.classList.contains('quick-question-btn')) {
                    const question = e.target.textContent;
                    if (this.elements.input) {
                        this.elements.input.value = question;
                        this.handleSendMessage();
                    }
                }
            });

            // Keyboard shortcuts
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && this.isOpen()) {
                    this.closeChat();
                }
            });

            // Appointment form validation
            this.setupAppointmentValidation();
        }

        setupInteractionTracking() {
            document.addEventListener('mousemove', () => this.mouseMovements++, { passive: true });
            document.addEventListener('keypress', () => this.keyPresses++, { passive: true });

            if (this.elements.input) {
                this.elements.input.addEventListener('focus', () => this.focusEvents++);
            }
        }

        initializeState() {
            this.sessionId = this.generateSessionId();

            // Initially disable chat input
            this.disableChatInput();

            // Block lead form until Turnstile is solved
            this.blockLeadForm();
        }

        generateSessionId() {
            return 'chatbot_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        }

        // Turnstile script loading
        loadTurnstileScript() {
            if (!window.turnstile && !document.querySelector('script[src*="turnstile"]')) {
                const turnstileScript = document.createElement('script');
                turnstileScript.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js';
                turnstileScript.async = true;
                turnstileScript.defer = true;
                document.head.appendChild(turnstileScript);
                console.log('🔐 Turnstile script loaded');
            }
        }

        // Turnstile logging initialization
        initializeTurnstileLogging() {
            // Track Turnstile loading performance
            const startTime = performance.now();

            const checkTurnstileLoaded = () => {
                if (window.turnstile) {
                    const loadTime = performance.now() - startTime;
                    console.log('🔐 Turnstile loaded in', loadTime, 'ms');
                } else if (performance.now() - startTime < 10000) {
                    setTimeout(checkTurnstileLoaded, 100);
                }
            };

            setTimeout(checkTurnstileLoaded, 100);
        }

        // Turnstile callbacks
        setupTurnstileCallbacks() {
            window.turnstileCallback = (token) => {
                console.log('🔐 Turnstile verification successful');
                this.turnstileToken = token;
                this.isVerified = true;
                this.leadFormBlocked = false;

                this.enableLeadForm();
                this.hideVerification();
                this.showLeadForm();
                this.showAlert('✅ Verification successful! Please provide your details to continue.', 'success', 3000);
            };

            window.turnstileErrorCallback = (error) => {
                console.error('❌ Turnstile verification failed', error);
                this.showAlert('❌ Verification failed. Please try again.', 'error', 5000);

                // Reset Turnstile widget
                if (window.turnstile && window.turnstile.reset) {
                    try {
                        window.turnstile.reset();
                    } catch (e) {
                        console.error('Failed to reset Turnstile widget:', e);
                    }
                }
            };

            window.turnstileTimeoutCallback = () => {
                console.warn('⏰ Turnstile verification timed out');
                this.showAlert('⏰ Verification timed out. Please try again.', 'warning', 5000);
            };

            // Lead form submission
            window.submitLeadInfo = () => this.submitLeadInfo();

            // Appointment form submission
            window.submitAppointment = () => this.submitAppointment();
        }

        // UI State Management
        openChat() {
            if (this.elements.window && this.elements.button) {
                this.elements.window.classList.add('active');
                this.elements.button.style.opacity = '0';
                this.elements.button.style.pointerEvents = 'none';

                if (this.elements.overlay) {
                    this.elements.overlay.classList.add('active');
                }

                document.body.classList.add('chatbot-open');

                // Focus management
                if (!this.leadCaptured && this.elements.userNameInput) {
                    setTimeout(() => this.elements.userNameInput.focus(), 300);
                } else if (this.elements.input && !this.elements.input.disabled) {
                    setTimeout(() => this.elements.input.focus(), 300);
                }
            }
        }

        closeChat() {
            if (this.elements.window && this.elements.button) {
                this.elements.window.classList.remove('active');
                this.elements.button.style.opacity = '1';
                this.elements.button.style.pointerEvents = 'auto';

                if (this.elements.overlay) {
                    this.elements.overlay.classList.remove('active');
                }

                document.body.classList.remove('chatbot-open');
            }
        }

        isOpen() {
            return this.elements.window && this.elements.window.classList.contains('active');
        }

        // Verification Management
        checkExistingVerification() {
            // Check if user was previously verified (within 24 hours)
            const verified = localStorage.getItem('turnstile_verified');
            const timestamp = localStorage.getItem('verification_timestamp');
            const token = localStorage.getItem('turnstile_token');

            if (verified === 'true' && timestamp && token) {
                const verificationAge = Date.now() - parseInt(timestamp);
                const twentyFourHours = 24 * 60 * 60 * 1000;

                if (verificationAge < twentyFourHours) {
                    // Still valid, restore verification state
                    this.turnstileToken = token;
                    this.isVerified = true;

                    // Hide verification and show lead form or enable chat
                    const verification = document.getElementById('turnstile-verification');
                    if (verification) {
                        verification.style.display = 'none';
                    }

                    // Check if we have lead info
                    const leadName = localStorage.getItem('lead_name');
                    const leadMobile = localStorage.getItem('lead_mobile');

                    if (leadName && leadMobile) {
                        // Lead already captured, enable chat
                        this.leadCaptured = true;
                        this.userName = leadName;
                        this.enableChatInput();
                        console.log('🔐 Restored verification and lead info from localStorage');
                    } else {
                        // Show lead form
                        const leadForm = document.getElementById('lead-capture-form');
                        if (leadForm) {
                            leadForm.style.display = 'block';
                            leadForm.classList.add('show');
                        }
                        console.log('🔐 Restored verification, showing lead form');
                    }
                    return;
                } else {
                    // Expired, clear storage
                    localStorage.removeItem('turnstile_verified');
                    localStorage.removeItem('turnstile_token');
                    localStorage.removeItem('verification_timestamp');
                }
            }

            // No valid verification, show verification form
            this.showVerification();
        }

        showVerification() {
            if (this.elements.turnstileVerification) {
                this.elements.turnstileVerification.style.display = 'block';
                this.elements.turnstileVerification.classList.add('show');
            }
            this.setupTurnstileCallbacks();
        }

        hideVerification() {
            if (this.elements.turnstileVerification) {
                this.elements.turnstileVerification.style.display = 'none';
                this.elements.turnstileVerification.classList.remove('show');
            }
        }

        // Lead Form Management
        showLeadForm() {
            if (this.elements.leadForm) {
                this.elements.leadForm.style.display = 'block';
            }
        }

        hideLeadForm() {
            if (this.elements.leadForm) {
                this.elements.leadForm.style.display = 'none';
            }
        }

        blockLeadForm() {
            if (this.elements.userNameInput) {
                this.elements.userNameInput.disabled = true;
                this.elements.userNameInput.placeholder = '🔒 Complete verification first';
                this.elements.userNameInput.style.opacity = '0.6';
            }

            if (this.elements.userMobileInput) {
                this.elements.userMobileInput.disabled = true;
                this.elements.userMobileInput.placeholder = '🔒 Complete verification first';
                this.elements.userMobileInput.style.opacity = '0.6';
            }

            if (this.elements.continueBtn) {
                this.elements.continueBtn.disabled = true;
                this.elements.continueBtn.innerHTML = '<i class="fas fa-lock"></i> Complete Verification First';
                this.elements.continueBtn.style.opacity = '0.6';
            }
        }

        enableLeadForm() {
            if (this.elements.userNameInput) {
                this.elements.userNameInput.disabled = false;
                this.elements.userNameInput.placeholder = 'Enter your full name';
                this.elements.userNameInput.style.opacity = '1';
            }

            if (this.elements.userMobileInput) {
                this.elements.userMobileInput.disabled = false;
                this.elements.userMobileInput.placeholder = '+91 98765 43210';
                this.elements.userMobileInput.style.opacity = '1';
            }

            if (this.elements.continueBtn) {
                this.elements.continueBtn.disabled = false;
                this.elements.continueBtn.innerHTML = 'Continue <i class="fas fa-arrow-right"></i>';
                this.elements.continueBtn.style.opacity = '1';
            }
        }

        // Chat Input Management
        enableChatInput() {
            if (this.elements.input) {
                this.elements.input.disabled = false;
                this.elements.input.placeholder = 'Type your message...';
            }

            if (this.elements.sendBtn) {
                this.elements.sendBtn.disabled = false;
            }
        }

        disableChatInput() {
            if (this.elements.input) {
                this.elements.input.disabled = true;
                this.elements.input.placeholder = '🔒 Complete verification and provide details first';
            }

            if (this.elements.sendBtn) {
                this.elements.sendBtn.disabled = true;
            }
        }

        // Validation
        validateName() {
            const name = this.elements.userNameInput.value.trim();
            const errorElement = this.elements.nameError;

            if (name.length < 2) {
                this.showError(errorElement, 'Name must be at least 2 characters');
                this.elements.userNameInput.classList.add('error');
                this.elements.userNameInput.classList.remove('valid');
                return false;
            } else if (!/^[a-zA-Z\s]+$/.test(name)) {
                this.showError(errorElement, 'Name can only contain letters and spaces');
                this.elements.userNameInput.classList.add('error');
                this.elements.userNameInput.classList.remove('valid');
                return false;
            } else {
                this.hideError(errorElement);
                this.elements.userNameInput.classList.remove('error');
                this.elements.userNameInput.classList.add('valid');
                return true;
            }
        }

        validateMobile() {
            const mobile = this.elements.userMobileInput.value.trim();
            const errorElement = this.elements.mobileError;

            if (mobile.length === 0) {
                this.hideError(errorElement);
                this.elements.userMobileInput.classList.remove('error', 'valid');
                return false;
            }

            const validation = this.validateIndianMobile(mobile);
            if (validation.valid) {
                this.hideError(errorElement);
                this.elements.userMobileInput.classList.remove('error');
                this.elements.userMobileInput.classList.add('valid');
                return true;
            } else {
                this.showError(errorElement, validation.message);
                this.elements.userMobileInput.classList.add('error');
                this.elements.userMobileInput.classList.remove('valid');
                return false;
            }
        }

        validateIndianMobile(mobile) {
            const cleanMobile = mobile.replace(/[^0-9]/g, '');

            const patterns = [
                /^[6-9][0-9]{9}$/,
                /^0[6-9][0-9]{9}$/,
                /^91[6-9][0-9]{9}$/,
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

        showError(errorElement, message) {
            if (errorElement) {
                errorElement.textContent = message;
                errorElement.classList.add('show');
            }
        }

        hideError(errorElement) {
            if (errorElement) {
                errorElement.classList.remove('show');
            }
        }

        // Form Submissions
        async submitLeadInfo() {
            if (this.leadFormBlocked) {
                this.showAlert('🔒 Please complete the security verification first!', 'warning');
                return;
            }

            const name = this.elements.userNameInput.value.trim();
            const mobile = this.elements.userMobileInput.value.trim();

            if (!this.validateName() || !this.validateMobile()) {
                return;
            }

            try {
                const response = await fetch('/api/v2/lead', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        name: name,
                        mobile: mobile,
                        session_id: this.sessionId,
                        turnstile_token: this.turnstileToken
                    })
                });

                const data = await response.json();

                if (data.success) {
                    this.leadCaptured = true;
                    this.userName = name;

                    this.hideLeadForm();
                    this.enableChatInput();

                    this.showAlert(`✅ Welcome ${name}! You can now start chatting.`, 'success', 3000);

                    console.log('Lead captured successfully:', data);
                } else {
                    throw new Error(data.error || 'Failed to capture lead');
                }
            } catch (error) {
                console.error('Lead capture error:', error);
                this.showAlert('❌ Failed to save your information. Please try again.', 'error');
            }
        }

        // Message Handling
        async handleSendMessage() {
            const message = this.elements.input.value.trim();

            if (!message || this.isProcessing) return;

            if (!this.firstMessageSent && !this.isVerified) {
                this.showVerification();
                this.addMessage('🔒 Please complete the security verification above to start chatting.', false);
                return;
            }

            if (!this.leadCaptured || !this.userName) {
                this.showAlert('👋 Please provide your details first to get personalized assistance!', 'warning');
                return;
            }

            if (!this.checkRateLimit()) return;

            this.isProcessing = true;
            this.messageCount++;
            this.firstMessageSent = true;

            this.addMessage(message, true);
            this.elements.input.value = '';

            const loadingMessage = this.addLoadingMessage();

            try {
                const response = await fetch('/api/v2/chat', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        message: message,
                        session_id: this.sessionId,
                        turnstile_token: this.turnstileToken,
                        lead_info: {
                            name: this.userName,
                            mobile: this.elements.userMobileInput.value.trim()
                        },
                        interaction_data: {
                            mouse_movements: this.mouseMovements,
                            key_presses: this.keyPresses,
                            focus_events: this.focusEvents
                        }
                    })
                });

                const data = await response.json();
                this.removeLoadingMessage(loadingMessage);

                if (data.status === 'success') {
                    this.addMessage(data.response, false, false, true); // Add appointment button
                } else {
                    this.addMessage(data.message || 'Sorry, I encountered an error. Please try again.', false);
                }

            } catch (error) {
                console.error('Error sending message:', error);
                this.removeLoadingMessage(loadingMessage);
                this.addMessage('Sorry, I\'m having trouble connecting right now. Please refresh the page and try again.', false);
            } finally {
                this.isProcessing = false;
            }
        }

        checkRateLimit() {
            const now = Date.now();

            this.messageTimes = this.messageTimes.filter(time => now - time < 60000);

            if (this.messageTimes.length >= this.MAX_MESSAGES_PER_MINUTE) {
                this.showAlert('⚠️ Please slow down. Too many messages in the last minute.', 'warning');
                return false;
            }

            if (now - this.lastMessageTime < this.MIN_MESSAGE_INTERVAL) {
                this.showAlert('⚠️ Please wait a moment before sending another message.', 'warning');
                return false;
            }

            this.lastMessageTime = now;
            this.messageTimes.push(now);
            return true;
        }

        // Message Display
        addMessage(content, isUser = false, isBlocked = false, showAppointmentBtn = false) {
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${isUser ? 'user-message' : 'bot-message'}${isBlocked ? ' blocked' : ''}`;

            const labelDiv = document.createElement('div');
            labelDiv.className = 'message-label';
            labelDiv.textContent = isUser ? 'You:' : 'Medical Assistant:';

            const contentDiv = document.createElement('div');
            contentDiv.className = 'message-content';
            contentDiv.innerHTML = this.formatMessage(content);

            messageDiv.appendChild(labelDiv);
            messageDiv.appendChild(contentDiv);

            // Add appointment booking option for bot messages
            if (!isUser && !isBlocked && this.leadCaptured && showAppointmentBtn) {
                const appointmentOption = document.createElement('div');
                appointmentOption.className = 'book-appointment-option';
                appointmentOption.innerHTML = `
                    <button class="book-appointment-trigger" onclick="window.RebornChatbotCore.showAppointmentForm()">
                        <i class="fas fa-calendar-plus"></i> Book Appointment
                    </button>
                `;
                messageDiv.appendChild(appointmentOption);
            }

            if (this.elements.messages) {
                this.elements.messages.appendChild(messageDiv);
                this.scrollToBottom();
            }

            return messageDiv;
        }

        addLoadingMessage() {
            const messageDiv = document.createElement('div');
            messageDiv.className = 'message loading';

            const loadingDiv = document.createElement('div');
            loadingDiv.className = 'loading-dots';
            loadingDiv.innerHTML = '<div class="loading-dot"></div><div class="loading-dot"></div><div class="loading-dot"></div>';

            messageDiv.appendChild(loadingDiv);

            if (this.elements.messages) {
                this.elements.messages.appendChild(messageDiv);
                this.scrollToBottom();
            }

            return messageDiv;
        }

        removeLoadingMessage(loadingMessage) {
            if (loadingMessage && loadingMessage.parentNode) {
                loadingMessage.parentNode.removeChild(loadingMessage);
            }
        }

        formatMessage(content) {
            // Basic formatting
            content = content.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
            content = content.replace(/\n/g, '<br>');
            content = content.replace(/(https?:\/\/[^\s]+)/g, '<a href="$1" target="_blank">$1</a>');
            content = content.replace(/(\d{10})/g, '<a href="tel:$1" class="phone-number">$1</a>');

            return content;
        }

        scrollToBottom() {
            if (this.elements.messages) {
                setTimeout(() => {
                    this.elements.messages.scrollTop = this.elements.messages.scrollHeight;
                }, 100);
            }
        }

        // Appointment Management
        showAppointmentForm() {
            if (this.elements.appointmentForm) {
                this.elements.appointmentForm.classList.add('show');
                this.elements.appointmentForm.style.display = 'block';

                // Pre-fill with lead data
                if (this.userName && this.elements.aptNameInput) {
                    this.elements.aptNameInput.value = this.userName;
                }

                if (this.elements.userMobileInput && this.elements.aptMobileInput) {
                    const mobile = this.elements.userMobileInput.value.replace('+91', '');
                    this.elements.aptMobileInput.value = mobile;
                }

                // Set date constraints
                this.setupDateConstraints();

                this.elements.appointmentForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }

        setupDateConstraints() {
            if (this.elements.aptDateInput) {
                const today = new Date();
                const maxDate = new Date();
                maxDate.setDate(today.getDate() + 30);

                this.elements.aptDateInput.min = today.toISOString().split('T')[0];
                this.elements.aptDateInput.max = maxDate.toISOString().split('T')[0];
            }
        }

        setupAppointmentValidation() {
            // Add real-time validation for appointment form
            // Implementation similar to lead form validation
        }

        async submitAppointment() {
            // Implementation for appointment submission
            console.log('Submitting appointment...');
            // This will be implemented similar to submitLeadInfo
        }

        // Alert System
        showAlert(message, type = 'info', duration = 4000) {
            if (!this.elements.inputArea) return;

            const existingAlerts = this.elements.inputArea.querySelectorAll('.alert-message');
            existingAlerts.forEach(alert => alert.remove());

            const alertDiv = document.createElement('div');
            alertDiv.className = `alert-message alert-${type}`;
            alertDiv.textContent = message;

            this.elements.inputArea.insertBefore(alertDiv, this.elements.inputArea.firstChild);

            if (duration > 0) {
                setTimeout(() => {
                    if (alertDiv.parentNode) {
                        alertDiv.remove();
                    }
                }, duration);
            }
        }

        // Public API
        open() {
            this.openChat();
        }

        close() {
            this.closeChat();
        }

        toggle() {
            if (this.isOpen()) {
                this.closeChat();
            } else {
                this.openChat();
            }
        }

        isVisible() {
            return this.isOpen();
        }

        getStatus() {
            return {
                isOpen: this.isOpen(),
                isInitialized: this.isInitialized,
                isVerified: this.isVerified,
                leadCaptured: this.leadCaptured,
                userName: this.userName,
                messageCount: this.messageCount,
                sessionId: this.sessionId,
                turnstileToken: this.turnstileToken ? 'Present' : 'None',
                lastActivity: new Date().toISOString(),
                elementsFound: {
                    button: !!this.elements?.button,
                    window: !!this.elements?.window,
                    messages: !!this.elements?.messages,
                    input: !!this.elements?.input
                }
            };
        }

        isReady() {
            return this.isInitialized && this.elements?.button && this.elements?.window;
        }

        // Turnstile handlers
        handleTurnstileSuccess(token) {
            console.log('🔐 Processing Turnstile success');
            this.turnstileToken = token;
            this.isVerified = true;

            // Store verification in localStorage for persistence
            localStorage.setItem('turnstile_verified', 'true');
            localStorage.setItem('turnstile_token', token);
            localStorage.setItem('verification_timestamp', Date.now().toString());

            // Hide verification section
            const verification = document.getElementById('turnstile-verification');
            if (verification) {
                verification.classList.add('hidden');
                verification.style.display = 'none';
            }

            // Show lead capture form
            const leadForm = document.getElementById('lead-capture-form');
            if (leadForm) {
                leadForm.classList.add('show');
                leadForm.style.display = 'block';

                // Enable form inputs
                const nameInput = document.getElementById('user-name');
                const mobileInput = document.getElementById('user-mobile');
                const continueBtn = document.getElementById('continue-btn');

                if (nameInput) {
                    nameInput.disabled = false;
                    nameInput.placeholder = 'Enter your full name';
                }
                if (mobileInput) {
                    mobileInput.disabled = false;
                    mobileInput.placeholder = '+91 98765 43210';
                }
                if (continueBtn) {
                    continueBtn.disabled = false;
                    continueBtn.innerHTML = 'Continue <i class="fas fa-arrow-right"></i>';
                }

                // Focus on name input
                setTimeout(() => {
                    if (nameInput) nameInput.focus();
                }, 300);
            }

            this.showAlert('✅ Verification successful! Please provide your details to continue.', 'success');
        }

        handleTurnstileError(error) {
            console.error('❌ Turnstile error:', error);
            this.showAlert('❌ Verification failed. Please try again.', 'error');

            // Try to reset Turnstile
            if (window.turnstile && window.turnstile.reset) {
                setTimeout(() => {
                    try {
                        window.turnstile.reset();
                    } catch (e) {
                        console.error('Failed to reset Turnstile:', e);
                    }
                }, 2000);
            }
        }

        handleTurnstileTimeout() {
            console.warn('⏰ Turnstile timeout');
            this.showAlert('⏰ Verification timed out. Please try again.', 'warning');
        }

        // Lead form submission
        submitLeadInfo() {
            const nameInput = document.getElementById('user-name');
            const mobileInput = document.getElementById('user-mobile');
            const nameError = document.getElementById('name-error');
            const mobileError = document.getElementById('mobile-error');

            if (!nameInput || !mobileInput) return;

            const name = nameInput.value.trim();
            const mobile = mobileInput.value.trim();

            // Validation
            let isValid = true;

            if (!name || name.length < 2) {
                this.showError(nameError, 'Please enter your full name');
                nameInput.classList.add('error');
                isValid = false;
            } else {
                this.hideError(nameError);
                nameInput.classList.remove('error');
            }

            if (!mobile || mobile.length < 10) {
                this.showError(mobileError, 'Please enter a valid mobile number');
                mobileInput.classList.add('error');
                isValid = false;
            } else {
                this.hideError(mobileError);
                mobileInput.classList.remove('error');
            }

            if (!isValid) return;

            // Store lead info
            this.leadCaptured = true;
            this.userName = name;

            // Store in localStorage for persistence
            localStorage.setItem('lead_captured', 'true');
            localStorage.setItem('lead_name', name);
            localStorage.setItem('lead_mobile', mobile);

            // Hide lead form
            const leadForm = document.getElementById('lead-capture-form');
            if (leadForm) {
                leadForm.classList.remove('show');
                leadForm.style.display = 'none';
            }

            // Enable chat
            this.enableChatInput();
            this.showAlert(`✅ Welcome ${name}! You can now start chatting.`, 'success');
        }

        // Appointment form methods
        showAppointmentForm() {
            const appointmentForm = document.getElementById('appointment-form');
            if (appointmentForm) {
                appointmentForm.classList.add('show');
                appointmentForm.style.display = 'block';

                // Pre-fill with lead info if available
                if (this.userName) {
                    const nameField = document.getElementById('apt-name');
                    if (nameField && !nameField.value) {
                        nameField.value = this.userName;
                    }
                }

                // Set date constraints
                const dateField = document.getElementById('apt-date');
                if (dateField) {
                    const today = new Date();
                    const maxDate = new Date();
                    maxDate.setDate(today.getDate() + 30);

                    dateField.min = today.toISOString().split('T')[0];
                    dateField.max = maxDate.toISOString().split('T')[0];
                }
            }
        }

        async submitAppointment() {
            const nameField = document.getElementById('apt-name');
            const mobileField = document.getElementById('apt-mobile');
            const emailField = document.getElementById('apt-email');
            const dateField = document.getElementById('apt-date');
            const submitBtn = document.getElementById('book-appointment-btn');

            if (!nameField || !mobileField || !emailField || !dateField) {
                this.showAlert('❌ Form fields not found', 'error');
                return;
            }

            const appointmentData = {
                full_name: nameField.value.trim(),
                mobile: mobileField.value.trim(),
                email: emailField.value.trim(),
                appointment_date: dateField.value,
                session_id: this.sessionId
            };

            // Basic validation
            if (!appointmentData.full_name || !appointmentData.mobile || !appointmentData.email || !appointmentData.appointment_date) {
                this.showAlert('❌ Please fill all required fields', 'error');
                return;
            }

            // Disable submit button
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Booking...';
            }

            try {
                const response = await fetch('/api/v2/appointment', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(appointmentData)
                });

                const result = await response.json();

                if (result.success) {
                    this.showAlert(`✅ Appointment booked successfully! ID: ${result.appointment_id}`, 'success');

                    // Clear form
                    nameField.value = '';
                    mobileField.value = '';
                    emailField.value = '';
                    dateField.value = '';

                    // Hide form
                    const appointmentForm = document.getElementById('appointment-form');
                    if (appointmentForm) {
                        appointmentForm.classList.remove('show');
                        appointmentForm.style.display = 'none';
                    }

                    // Add success message to chat
                    this.addMessage(`🎉 Great! Your appointment has been booked for ${appointmentData.appointment_date}. Appointment ID: ${result.appointment_id}. We'll contact you soon to confirm the time.`, false);
                } else {
                    const errorMsg = result.errors ? result.errors.join(', ') : result.error || 'Unknown error';
                    this.showAlert('❌ ' + errorMsg, 'error');
                }
            } catch (error) {
                console.error('Appointment booking error:', error);
                this.showAlert('❌ Failed to book appointment. Please try again or call 9970702000.', 'error');
            } finally {
                // Re-enable submit button
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fas fa-calendar-check"></i> Book Appointment';
                }
            }
        }

        // Helper methods
        showError(errorElement, message) {
            if (errorElement) {
                errorElement.textContent = message;
                errorElement.classList.add('show');
            }
        }

        hideError(errorElement) {
            if (errorElement) {
                errorElement.classList.remove('show');
            }
        }

        showAlert(message, type = 'info') {
            console.log(`[${type.toUpperCase()}] ${message}`);

            // Create alert element
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert-message alert-${type}`;
            alertDiv.textContent = message;
            alertDiv.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 12px 20px;
                border-radius: 8px;
                color: white;
                font-weight: 600;
                z-index: 10000;
                animation: slideIn 0.3s ease-out;
                max-width: 300px;
            `;

            // Set background color based on type
            const colors = {
                success: '#27ae60',
                error: '#e74c3c',
                warning: '#f39c12',
                info: '#3498db'
            };
            alertDiv.style.backgroundColor = colors[type] || colors.info;

            document.body.appendChild(alertDiv);

            // Remove after 4 seconds
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.remove();
                }
            }, 4000);
        }

        enableChatInput() {
            const input = document.querySelector('.chatbot-input-controls input');
            const button = document.querySelector('.chatbot-input-controls button');

            if (input) {
                input.disabled = false;
                input.placeholder = 'Type your message...';
            }
            if (button) {
                button.disabled = false;
            }
        }
    }

    // Initialize and expose globally
    try {
        console.log('🔧 Creating RebornChatbotCore instance...');
        window.RebornChatbotCore = new RebornChatbotCore();
        console.log('✅ RebornChatbotCore created successfully');

        // Also expose main API
        window.RebornChatbot = {
            open: () => window.RebornChatbotCore.open(),
            close: () => window.RebornChatbotCore.close(),
            toggle: () => window.RebornChatbotCore.toggle(),
            isVisible: () => window.RebornChatbotCore.isVisible(),
            getStatus: () => window.RebornChatbotCore.getStatus(),
            isReady: () => window.RebornChatbotCore.isReady()
        };
        console.log('✅ RebornChatbot API exposed successfully');
    } catch (error) {
        console.error('❌ Failed to initialize RebornChatbotCore:', error);
        console.error('Stack trace:', error.stack);

        // Create a minimal fallback API
        window.RebornChatbot = {
            open: () => console.error('Widget not initialized'),
            close: () => console.error('Widget not initialized'),
            toggle: () => console.error('Widget not initialized'),
            isVisible: () => false,
            getStatus: () => ({ error: 'Widget not initialized', details: error.message }),
            isReady: () => false
        };
    }

    // Turnstile callback functions
    window.turnstileCallback = function (token) {
        console.log('🔐 Turnstile verification successful');
        if (window.RebornChatbotCore) {
            window.RebornChatbotCore.handleTurnstileSuccess(token);
        }
    };

    window.turnstileErrorCallback = function (error) {
        console.error('❌ Turnstile verification failed:', error);
        if (window.RebornChatbotCore) {
            window.RebornChatbotCore.handleTurnstileError(error);
        }
    };

    window.turnstileTimeoutCallback = function () {
        console.warn('⏰ Turnstile verification timed out');
        if (window.RebornChatbotCore) {
            window.RebornChatbotCore.handleTurnstileTimeout();
        }
    };

    // Lead form submission function
    window.submitLeadInfo = function () {
        if (window.RebornChatbotCore) {
            window.RebornChatbotCore.submitLeadInfo();
        }
    };

    // Appointment form functions
    window.showAppointmentForm = function () {
        if (window.RebornChatbotCore) {
            window.RebornChatbotCore.showAppointmentForm();
        }
    };

    window.submitAppointment = function () {
        if (window.RebornChatbotCore) {
            window.RebornChatbotCore.submitAppointment();
        }
    };

    console.log('✅ Reborn Chatbot Core loaded successfully');
    console.log('🎯 IIFE completed successfully');

})();

console.log('📦 Core.js file execution completed');

window.RebornChatbotCore.initializeTurnstileLogging = function () {
    // Track Turnstile loading performance
    const startTime = performance.now();

    const checkTurnstileLoaded = () => {
        if (window.turnstile) {
            const loadTime = performance.now() - startTime;
            window.RebornChatbotCore.logTurnstileEvent('LOAD_TIME', {
                load_time: loadTime,
                device_type: window.RebornChatbotCore.getDeviceInfo().type,
                browser: window.RebornChatbotCore.getDeviceInfo().browser
            });
        } else if (performance.now() - startTime < 10000) {
            setTimeout(checkTurnstileLoaded, 100);
        }
    };

    setTimeout(checkTurnstileLoaded, 100);
};

window.RebornChatbotCore.setupTurnstileCallbacks = function () {
    const self = window.RebornChatbotCore;

    // Enhanced Turnstile callbacks with comprehensive logging
    window.turnstileCallback = function (token) {
        const deviceInfo = self.getDeviceInfo();
        const screenInfo = self.getScreenInfo();
        const timestamp = new Date().toISOString();

        console.log('🔐 Turnstile verification successful', {
            token: token.substring(0, 10) + '...',
            device: deviceInfo,
            screen: screenInfo,
            timestamp: timestamp
        });

        self.turnstileToken = token;
        self.isVerified = true;
        self.leadFormBlocked = false;

        // Enable form inputs
        self.enableLeadFormInputs();

        // Log successful verification
        self.logTurnstileEvent('SUCCESS', {
            tokenLength: token.length,
            device: deviceInfo,
            screen: screenInfo
        });

        // Hide verification and show lead form
        self.hideTurnstileVerification();

        if (self.leadCaptured && self.userName) {
            self.showAlert('✅ Verification successful! You can now chat.', 'success', 3000);
            self.enableChatInput();
        } else {
            self.showLeadCaptureForm();
            self.showAlert('✅ Verification successful! Please provide your details to continue.', 'success', 3000);
        }
    };

    window.turnstileErrorCallback = function (error) {
        const deviceInfo = self.getDeviceInfo();
        const screenInfo = self.getScreenInfo();

        console.error('❌ Turnstile verification failed', {
            error: error,
            device: deviceInfo,
            screen: screenInfo,
            timestamp: new Date().toISOString()
        });

        const errorCode = (typeof error === 'object' && error) ? (error.code || error.error || error) : String(error || '');

        self.logTurnstileEvent('ERROR', {
            error: errorCode,
            device: deviceInfo.full,
            screen: `${screenInfo.width}x${screenInfo.height}@${screenInfo.devicePixelRatio}x`,
            userAgent: navigator.userAgent.substring(0, 100),
            isMobile: deviceInfo.type === 'Mobile'
        });

        // Handle specific error codes
        if (String(errorCode).includes('600010')) {
            self.handleTurnstileLoadError(deviceInfo);
        } else {
            self.showAlert('❌ Verification failed. Please try again.', 'error');
            self.resetTurnstileWidget();
        }
    };

    window.turnstileTimeoutCallback = function () {
        const deviceInfo = self.getDeviceInfo();

        console.warn('⏰ Turnstile verification timed out', {
            device: deviceInfo,
            timestamp: new Date().toISOString()
        });

        self.logTurnstileEvent('TIMEOUT', {
            device: deviceInfo,
            isMobile: deviceInfo.type === 'Mobile'
        });

        if (deviceInfo.type === 'Mobile') {
            self.showAlert('📱 Mobile verification timed out. Refreshing widget...', 'warning', 4000);
            setTimeout(() => self.resetTurnstileWidget(), 1500);
        } else {
            self.showAlert('⏰ Verification timed out. Please try again.', 'warning', 5000);
        }
    };
};

window.RebornChatbotCore.handleTurnstileLoadError = function (deviceInfo) {
    let errorMessage = '⚠️ Loading verification widget. Please wait...';
    let alertDuration = 3000;

    if (deviceInfo.type === 'Mobile') {
        errorMessage = '📱 Mobile verification loading. Please wait a moment...';
        alertDuration = 4000;
    }

    window.RebornChatbotCore.showAlert(errorMessage, 'warning', alertDuration);

    if (!window.RebornChatbotCore.mobileRetryCount) window.RebornChatbotCore.mobileRetryCount = 0;
    window.RebornChatbotCore.mobileRetryCount++;

    const retryDelay = deviceInfo.type === 'Mobile' ? 4000 : 2000;

    setTimeout(() => {
        if (window.turnstile && window.turnstile.reset && window.RebornChatbotCore.mobileRetryCount < 3) {
            try {
                window.turnstile.reset();
                console.log(`🔄 Turnstile reset attempt ${window.RebornChatbotCore.mobileRetryCount} (${deviceInfo.type})`);
            } catch (e) {
                console.error('Failed to reset Turnstile widget:', e);
                if (deviceInfo.type === 'Mobile' && window.RebornChatbotCore.mobileRetryCount >= 2) {
                    setTimeout(() => window.RebornChatbotCore.enableMobileFallback(), 1000);
                }
            }
        } else if (deviceInfo.type === 'Mobile' && window.RebornChatbotCore.mobileRetryCount >= 3) {
            setTimeout(() => window.RebornChatbotCore.enableMobileFallback(), 1000);
        }
    }, retryDelay);
};

window.RebornChatbotCore.enableMobileFallback = function () {
    const deviceInfo = window.RebornChatbotCore.getDeviceInfo();
    console.log('📱 Enabling mobile fallback verification');

    const turnstileVerification = document.getElementById('turnstile-verification');
    if (turnstileVerification) {
        turnstileVerification.style.display = 'none';
    }

    // Create mobile verification fallback
    const mobileVerification = document.createElement('div');
    mobileVerification.className = 'mobile-verification';
    mobileVerification.innerHTML = `
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; border-radius: 12px; text-align: center; margin: 20px 0;">
                    <h4 style="color: white; margin: 0 0 10px 0;">📱 Mobile Verification</h4>
                    <p style="color: rgba(255,255,255,0.9); margin: 0 0 15px 0; font-size: 14px;">
                        Standard verification is having issues on your device. Click below to proceed with mobile verification.
                    </p>
                    <button onclick="window.RebornChatbot.completeMobileVerification()" style="
                        background: rgba(255,255,255,0.2); 
                        color: white; 
                        border: 2px solid rgba(255,255,255,0.3); 
                        padding: 12px 24px; 
                        border-radius: 8px; 
                        cursor: pointer;
                        font-weight: 600;
                        transition: all 0.3s ease;
                    ">
                        ✅ Verify Mobile Device
                    </button>
                </div>
            `;

    if (turnstileVerification && turnstileVerification.parentNode) {
        turnstileVerification.parentNode.insertBefore(mobileVerification, turnstileVerification.nextSibling);
    }

    window.RebornChatbotCore.logTurnstileEvent('FALLBACK', {
        device: deviceInfo.full,
        retryCount: window.RebornChatbotCore.mobileRetryCount || 0
    });
};

window.RebornChatbotCore.completeMobileVerification = function () {
    const deviceInfo = window.RebornChatbotCore.getDeviceInfo();
    console.log('📱 Completing mobile fallback verification');

    window.RebornChatbotCore.turnstileToken = 'mobile_fallback_' + Date.now();
    window.RebornChatbotCore.isVerified = true;
    window.RebornChatbotCore.leadFormBlocked = false;

    window.RebornChatbotCore.enableLeadFormInputs();

    const mobileVerification = document.querySelector('.mobile-verification');
    if (mobileVerification) {
        mobileVerification.style.display = 'none';
    }

    window.RebornChatbotCore.showLeadCaptureForm();
    window.RebornChatbotCore.showAlert('✅ Mobile verification successful! Please provide your details to continue.', 'success', 3000);

    window.RebornChatbotCore.logTurnstileEvent('SUCCESS', {
        device: deviceInfo.full,
        fallbackUsed: true
    });
};

window.RebornChatbotCore.resetTurnstileWidget = function () {
    if (window.turnstile && window.turnstile.reset) {
        try {
            window.turnstile.reset();
            console.log('🔄 Turnstile widget reset');
        } catch (e) {
            console.error('Failed to reset Turnstile widget:', e);
        }
    }
};

window.RebornChatbotCore.hideTurnstileVerification = function () {
    const turnstileVerification = document.getElementById('turnstile-verification');
    if (turnstileVerification) {
        turnstileVerification.style.display = 'none';
        turnstileVerification.classList.remove('show');
    }
};

window.RebornChatbotCore.showLeadCaptureForm = function () {
    const leadForm = document.getElementById('lead-capture-form');
    if (leadForm) {
        leadForm.style.display = 'block';
        leadForm.classList.add('show');
    }
};

window.RebornChatbotCore.enableLeadFormInputs = function () {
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
        continueBtn.innerHTML = 'Continue <i class="fas fa-arrow-right"></i>';
        continueBtn.style.opacity = '1';
    }
};

window.RebornChatbotCore.enableChatInput = function () {
    const input = document.querySelector('.chatbot-input-controls input');
    const sendBtn = document.querySelector('.chatbot-input-controls button');

    if (input) {
        input.disabled = false;
        input.placeholder = 'Type your message...';
    }
    if (sendBtn) {
        sendBtn.disabled = false;
    }
};

window.RebornChatbotCore.logTurnstileEvent = function (event, data = {}) {
    const logData = {
        event: event,
        timestamp: new Date().toISOString(),
        session_id: window.RebornChatbotCore.sessionId || 'unknown',
        data: data
    };

    // Log to console with appropriate level
    if (event === 'ERROR') {
        console.error('🔐 Turnstile:', event, logData);
    } else if (event === 'WARNING' || event === 'TIMEOUT') {
        console.warn('🔐 Turnstile:', event, logData);
    } else {
        console.log('🔐 Turnstile:', event, logData);
    }

    // Send to server
    fetch('/api/v2/turnstile_log', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(logData)
    }).catch(err => {
        console.warn('Failed to send Turnstile log to server:', err);
    });

    // Store in session storage for debugging
    try {
        const logs = JSON.parse(sessionStorage.getItem('turnstile_logs') || '[]');
        logs.push(logData);
        if (logs.length > 50) {
            logs.splice(0, logs.length - 50);
        }
        sessionStorage.setItem('turnstile_logs', JSON.stringify(logs));
    } catch (e) {
        console.warn('Failed to store Turnstile log:', e);
    }
};

window.RebornChatbotCore.getDeviceInfo = function () {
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
};

window.RebornChatbotCore.getScreenInfo = function () {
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
};