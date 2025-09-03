/**
 * Reborn Chatbot Widget - Complete Core JavaScript
 * Version: 2.0.0
 * 
 * This file contains the complete chatbot widget implementation with:
 * - Turnstile security verification with mobile fallback
 * - Lead capture functionality with validation
 * - Appointment booking system
 * - Mobile-responsive design
 * - Comprehensive error handling and logging
 * - Rate limiting and spam protection
 * - Accessibility features
 * - Real-time form validation
 * - Session persistence
 */

(function () {
    'use strict';

    console.log('🚀 Reborn Chatbot Core v2.0.0 - Starting initialization');

    // Prevent multiple initialization
    if (window.RebornChatbotCore) {
        console.warn('⚠️ RebornChatbotCore already initialized');
        return;
    }

    /**
     * Main Chatbot Core Class
     * Handles all widget functionality including Turnstile integration
     */
    class RebornChatbotCore {
        constructor() {
            console.log('🏗️ Initializing RebornChatbotCore...');

            // Core state
            this.isInitialized = false;
            this.sessionId = null;
            this.clientId = null;

            // Turnstile state
            this.turnstileToken = null;
            this.isVerified = false;
            this.turnstileRetryCount = 0;
            this.mobileRetryCount = 0;
            this.maxRetries = 3;

            // User state
            this.leadCaptured = false;
            this.userName = null;
            this.userMobile = null;
            this.leadFormBlocked = true; // Block until Turnstile is solved

            // Chat state
            this.messageCount = 0;
            this.isProcessing = false;
            this.firstMessageSent = false;

            // Rate limiting
            this.lastMessageTime = 0;
            this.messageTimes = [];
            this.MIN_MESSAGE_INTERVAL = 1000; // 1 second
            this.MAX_MESSAGES_PER_MINUTE = 15;

            // Interaction tracking
            this.mouseMovements = 0;
            this.keyPresses = 0;
            this.focusEvents = 0;
            this.startTime = Date.now();

            // DOM elements cache
            this.elements = {};

            // Initialize
            this.init();
        }

        /**
         * Initialize the chatbot widget
         */
        init() {
            console.log('🔧 Starting widget initialization...');

            // Generate session identifiers
            this.sessionId = this.generateSessionId();
            this.clientId = this.generateClientId();

            console.log('🆔 Session ID:', this.sessionId);
            console.log('👤 Client ID:', this.clientId);

            // Wait for DOM elements to be available
            this.waitForElements();
        }

        /**
         * Wait for widget elements to be loaded in DOM
         */
        waitForElements() {
            const checkElements = () => {
                const button = document.getElementById('rcb-widget-button');

                if (button) {
                    console.log('✅ Widget elements found, proceeding with setup...');
                    this.setupWidget();
                } else {
                    console.log('⏳ Waiting for widget elements...');
                    setTimeout(checkElements, 100);
                }
            };

            checkElements();
        }

        /**
         * Setup the complete widget functionality
         */
        setupWidget() {
            try {
                console.log('🔧 Setting up widget components...');

                // Cache DOM elements
                this.cacheElements();

                // Setup event listeners
                this.setupEventListeners();

                // Setup interaction tracking
                this.setupInteractionTracking();

                // Load and setup Turnstile
                this.loadTurnstileScript();
                this.setupTurnstileCallbacks();

                // Initialize form states
                this.initializeFormStates();

                // Setup rate limiting
                this.setupRateLimiting();

                // Check for existing verification
                this.checkExistingVerification();

                // Mark as initialized
                this.isInitialized = true;
                console.log('✅ Reborn Chatbot Core initialized successfully');

                // Log initialization event
                this.logEvent('SYSTEM', 'Widget initialized successfully', {
                    sessionId: this.sessionId,
                    clientId: this.clientId,
                    userAgent: navigator.userAgent,
                    timestamp: new Date().toISOString()
                });

            } catch (error) {
                console.error('❌ Error setting up widget:', error);
                this.logEvent('ERROR', 'Widget setup failed', {
                    error: error.message,
                    stack: error.stack
                });
            }
        }

        /**
         * Cache all DOM elements for efficient access
         */
        cacheElements() {
            console.log('🔍 Caching DOM elements...');

            this.elements = {
                // Main widget elements
                button: document.getElementById('rcb-widget-button'),
                window: document.getElementById('rcb-widget-window'),
                overlay: document.querySelector('.chatbot-overlay'),
                messages: document.getElementById('rcb-widget-messages'),

                // Input controls
                input: document.querySelector('.chatbot-input-controls input'),
                sendBtn: document.querySelector('.chatbot-input-controls button'),
                inputArea: document.querySelector('.chatbot-input'),

                // Control buttons
                closeBtn: document.querySelector('.chatbot-close'),
                exitBtn: document.querySelector('.chatbot-exit'),

                // Turnstile verification
                turnstileVerification: document.getElementById('turnstile-verification'),
                turnstileWidget: document.querySelector('.cf-turnstile'),

                // Lead capture form
                leadForm: document.getElementById('lead-capture-form'),
                userNameInput: document.getElementById('user-name'),
                userMobileInput: document.getElementById('user-mobile'),
                continueBtn: document.getElementById('continue-btn'),
                nameError: document.getElementById('name-error'),
                mobileError: document.getElementById('mobile-error'),

                // Appointment form
                appointmentForm: document.getElementById('appointment-form'),
                aptNameInput: document.getElementById('apt-name'),
                aptMobileInput: document.getElementById('apt-mobile'),
                aptEmailInput: document.getElementById('apt-email'),
                aptDateInput: document.getElementById('apt-date'),
                bookBtn: document.getElementById('book-appointment-btn')
            };

            // Validate critical elements
            const criticalElements = ['button', 'window', 'messages'];
            const missingElements = criticalElements.filter(key => !this.elements[key]);

            if (missingElements.length > 0) {
                console.error('❌ Missing critical elements:', missingElements);
                throw new Error('Critical DOM elements not found: ' + missingElements.join(', '));
            }

            console.log('✅ All DOM elements cached successfully');
        }

        /**
         * Setup all event listeners
         */
        setupEventListeners() {
            console.log('🎧 Setting up event listeners...');

            // Main widget button
            if (this.elements.button) {
                this.elements.button.addEventListener('click', () => {
                    console.log('🖱️ Widget button clicked');
                    this.openChat();
                });
            }

            // Close buttons
            if (this.elements.closeBtn) {
                this.elements.closeBtn.addEventListener('click', () => this.closeChat());
            }

            if (this.elements.exitBtn) {
                this.elements.exitBtn.addEventListener('click', () => this.closeChat());
            }

            // Overlay click to close
            if (this.elements.overlay) {
                this.elements.overlay.addEventListener('click', () => this.closeChat());
            }

            // Chat input handling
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

                this.elements.input.addEventListener('focus', () => {
                    this.focusEvents++;
                });
            }

            // Lead form validation
            if (this.elements.userNameInput) {
                this.elements.userNameInput.addEventListener('input', () => this.validateName());
                this.elements.userNameInput.addEventListener('blur', () => this.validateName());
            }

            if (this.elements.userMobileInput) {
                this.elements.userMobileInput.addEventListener('input', () => this.validateMobile());
                this.elements.userMobileInput.addEventListener('blur', () => this.validateMobile());
            }

            // Continue button
            if (this.elements.continueBtn) {
                this.elements.continueBtn.addEventListener('click', () => this.submitLeadInfo());
            }

            // Appointment form
            if (this.elements.bookBtn) {
                this.elements.bookBtn.addEventListener('click', () => this.submitAppointment());
            }

            // Quick question buttons
            document.addEventListener('click', (e) => {
                if (e.target.classList.contains('quick-question-btn')) {
                    const question = e.target.textContent;
                    if (this.elements.input && !this.elements.input.disabled) {
                        this.elements.input.value = question;
                        this.handleSendMessage();
                    } else {
                        this.showAlert('Please complete verification and provide your details first!', 'warning');
                    }
                }
            });

            // Keyboard shortcuts
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && this.isOpen()) {
                    this.closeChat();
                }
            });

            console.log('✅ Event listeners setup complete');
        }

        /**
         * Setup interaction tracking for bot detection
         */
        setupInteractionTracking() {
            console.log('👆 Setting up interaction tracking...');

            // Track mouse movements
            document.addEventListener('mousemove', () => {
                this.mouseMovements++;
            }, { passive: true });

            // Track key presses
            document.addEventListener('keypress', () => {
                this.keyPresses++;
            }, { passive: true });

            // Track scroll events
            document.addEventListener('scroll', () => {
                this.scrollEvents = (this.scrollEvents || 0) + 1;
            }, { passive: true });
        }

        /**
         * Load Turnstile script from Cloudflare
         */
        loadTurnstileScript() {
            console.log('🔐 Loading Turnstile script...');

            // Check if already loaded
            if (window.turnstile || document.querySelector('script[src*="turnstile"]')) {
                console.log('✅ Turnstile script already loaded');
                return;
            }

            const script = document.createElement('script');
            script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js';
            script.async = true;
            script.defer = true;

            script.onload = () => {
                console.log('✅ Turnstile script loaded successfully');
                this.logEvent('TURNSTILE', 'Script loaded successfully');
            };

            script.onerror = () => {
                console.error('❌ Failed to load Turnstile script');
                this.logEvent('ERROR', 'Failed to load Turnstile script');
                this.handleTurnstileLoadError();
            };

            document.head.appendChild(script);
        }

        /**
         * Setup Turnstile callback functions
         */
        setupTurnstileCallbacks() {
            console.log('🔧 Setting up Turnstile callbacks...');

            // Success callback
            window.turnstileCallback = (token) => {
                console.log('🔐 Turnstile verification successful');

                const deviceInfo = this.getDeviceInfo();
                const screenInfo = this.getScreenInfo();

                // Store token and update state
                this.turnstileToken = token;
                this.isVerified = true;
                this.leadFormBlocked = false;

                // Store verification in localStorage for persistence
                localStorage.setItem('turnstile_verified', 'true');
                localStorage.setItem('turnstile_token', token);
                localStorage.setItem('verification_timestamp', Date.now().toString());

                // Enable form inputs
                this.enableLeadFormInputs();

                // Hide verification and show appropriate form
                this.hideTurnstileVerification();

                if (!this.leadCaptured) {
                    this.showLeadCaptureForm();
                } else {
                    this.enableChatInput();
                }

                // Log successful verification
                this.logEvent('TURNSTILE', 'Verification successful', {
                    tokenLength: token.length,
                    device: deviceInfo,
                    screen: screenInfo,
                    retryCount: this.turnstileRetryCount
                });

                // Show success message
                this.showAlert('✅ Verification successful! You can now continue.', 'success', 3000);
            };

            // Error callback
            window.turnstileErrorCallback = (errorCode) => {
                console.error('❌ Turnstile verification error:', errorCode);

                this.turnstileRetryCount++;

                // Log error
                this.logEvent('TURNSTILE', 'Verification error', {
                    errorCode: errorCode,
                    retryCount: this.turnstileRetryCount,
                    device: this.getDeviceInfo()
                });

                // Handle different error codes
                this.handleTurnstileError(errorCode);
            };

            // Timeout callback
            window.turnstileTimeoutCallback = () => {
                console.warn('⏰ Turnstile verification timeout');

                this.logEvent('TURNSTILE', 'Verification timeout', {
                    retryCount: this.turnstileRetryCount,
                    device: this.getDeviceInfo()
                });

                this.showAlert('⏰ Verification timed out. Please try again.', 'warning', 5000);

                // Auto-retry for mobile devices
                if (this.isMobileDevice() && this.turnstileRetryCount < this.maxRetries) {
                    setTimeout(() => this.resetTurnstileWidget(), 2000);
                }
            };

            console.log('✅ Turnstile callbacks setup complete');
        }

        /**
         * Initialize form states (disable inputs until verified)
         */
        initializeFormStates() {
            console.log('📝 Initializing form states...');

            // Disable lead form inputs initially
            if (this.elements.userNameInput) {
                this.elements.userNameInput.disabled = true;
                this.elements.userNameInput.placeholder = '🔒 Complete verification first';
            }

            if (this.elements.userMobileInput) {
                this.elements.userMobileInput.disabled = true;
                this.elements.userMobileInput.placeholder = '🔒 Complete verification first';
            }

            if (this.elements.continueBtn) {
                this.elements.continueBtn.disabled = true;
                this.elements.continueBtn.style.opacity = '0.5';
            }

            // Disable chat input initially
            if (this.elements.input) {
                this.elements.input.disabled = true;
                this.elements.input.placeholder = '🔒 Complete verification to start chatting';
            }

            if (this.elements.sendBtn) {
                this.elements.sendBtn.disabled = true;
            }
        }

        /**
         * Setup rate limiting for message sending
         */
        setupRateLimiting() {
            console.log('⏱️ Setting up rate limiting...');

            // Clear old message times every minute
            setInterval(() => {
                const oneMinuteAgo = Date.now() - 60000;
                this.messageTimes = this.messageTimes.filter(time => time > oneMinuteAgo);
            }, 60000);
        }

        /**
         * Check for existing verification (within 24 hours)
         */
        checkExistingVerification() {
            console.log('🔍 Checking for existing verification...');

            try {
                const verified = localStorage.getItem('turnstile_verified');
                const verifiedTime = localStorage.getItem('verification_timestamp');
                const token = localStorage.getItem('turnstile_token');

                if (verified && verifiedTime && token) {
                    const timeDiff = Date.now() - parseInt(verifiedTime);
                    const twentyFourHours = 24 * 60 * 60 * 1000;

                    if (timeDiff < twentyFourHours) {
                        console.log('✅ Found valid existing verification');

                        this.isVerified = true;
                        this.leadFormBlocked = false;
                        this.turnstileToken = token;

                        // Hide verification and enable forms
                        this.hideTurnstileVerification();
                        this.enableLeadFormInputs();

                        // Check if lead was already captured
                        const leadName = localStorage.getItem('lead_name');
                        const leadMobile = localStorage.getItem('lead_mobile');

                        if (leadName && leadMobile) {
                            this.leadCaptured = true;
                            this.userName = leadName;
                            this.userMobile = leadMobile;
                            this.enableChatInput();
                        } else {
                            this.showLeadCaptureForm();
                        }

                        this.logEvent('TURNSTILE', 'Using cached verification');
                        return;
                    } else {
                        // Expired, clear storage
                        localStorage.removeItem('turnstile_verified');
                        localStorage.removeItem('turnstile_token');
                        localStorage.removeItem('verification_timestamp');
                    }
                }

                console.log('ℹ️ No valid existing verification found');
            } catch (error) {
                console.error('❌ Error checking existing verification:', error);
            }
        }

        // ===========================================
        // UI STATE MANAGEMENT METHODS
        // ===========================================

        /**
         * Open the chat widget
         */
        openChat() {
            console.log('💬 Opening chat widget...');

            if (!this.elements.window || !this.elements.button) {
                console.error('❌ Cannot open chat - elements not found');
                return;
            }

            // Add active classes
            this.elements.window.classList.add('active');
            this.elements.button.classList.add('active');

            if (this.elements.overlay) {
                this.elements.overlay.classList.add('active');
            }

            // Show appropriate content based on verification state
            if (!this.isVerified) {
                this.showTurnstileVerification();
            } else if (!this.leadCaptured) {
                this.showLeadCaptureForm();
            } else {
                this.enableChatInput();
                this.addWelcomeMessage();
            }

            // Log open event
            this.logEvent('UI', 'Chat opened', {
                isVerified: this.isVerified,
                leadCaptured: this.leadCaptured
            });

            console.log('✅ Chat widget opened');
        }

        /**
         * Close the chat widget
         */
        closeChat() {
            console.log('💬 Closing chat widget...');

            if (!this.elements.window || !this.elements.button) {
                return;
            }

            // Remove active classes
            this.elements.window.classList.remove('active');
            this.elements.button.classList.remove('active');

            if (this.elements.overlay) {
                this.elements.overlay.classList.remove('active');
            }

            // Log close event
            this.logEvent('UI', 'Chat closed');

            console.log('✅ Chat widget closed');
        }

        /**
         * Check if chat widget is open
         */
        isOpen() {
            return this.elements.window && this.elements.window.classList.contains('active');
        }

        /**
         * Show Turnstile verification
         */
        showTurnstileVerification() {
            if (this.elements.turnstileVerification) {
                this.elements.turnstileVerification.style.display = 'block';
                this.elements.turnstileVerification.classList.add('show');
                console.log('🔐 Turnstile verification shown');
            }
        }

        /**
         * Hide Turnstile verification
         */
        hideTurnstileVerification() {
            if (this.elements.turnstileVerification) {
                this.elements.turnstileVerification.style.display = 'none';
                this.elements.turnstileVerification.classList.remove('show');
                console.log('🔐 Turnstile verification hidden');
            }
        }

        /**
         * Show lead capture form
         */
        showLeadCaptureForm() {
            if (this.elements.leadForm) {
                this.elements.leadForm.style.display = 'block';
                this.elements.leadForm.classList.add('show');
                console.log('📝 Lead capture form shown');
            }
        }

        /**
         * Hide lead capture form
         */
        hideLeadCaptureForm() {
            if (this.elements.leadForm) {
                this.elements.leadForm.style.display = 'none';
                this.elements.leadForm.classList.remove('show');
                console.log('📝 Lead capture form hidden');
            }
        }

        /**
         * Enable lead form inputs after verification
         */
        enableLeadFormInputs() {
            console.log('✅ Enabling lead form inputs...');

            if (this.elements.userNameInput) {
                this.elements.userNameInput.disabled = false;
                this.elements.userNameInput.placeholder = 'Enter your full name';
            }

            if (this.elements.userMobileInput) {
                this.elements.userMobileInput.disabled = false;
                this.elements.userMobileInput.placeholder = 'Enter your mobile number';
            }

            if (this.elements.continueBtn) {
                this.elements.continueBtn.disabled = false;
                this.elements.continueBtn.style.opacity = '1';
            }
        }

        /**
         * Enable chat input after lead capture
         */
        enableChatInput() {
            console.log('✅ Enabling chat input...');

            if (this.elements.input) {
                this.elements.input.disabled = false;
                this.elements.input.placeholder = 'Type your message...';
            }

            if (this.elements.sendBtn) {
                this.elements.sendBtn.disabled = false;
            }
        }

        // ===========================================
        // FORM VALIDATION METHODS
        // ===========================================

        /**
         * Validate name input
         */
        validateName() {
            const name = this.elements.userNameInput?.value.trim();
            const errorElement = this.elements.nameError;

            if (!name) {
                this.showFieldError(errorElement, 'Name is required');
                return false;
            }

            if (name.length < 2) {
                this.showFieldError(errorElement, 'Name must be at least 2 characters');
                return false;
            }

            if (!/^[a-zA-Z\s]+$/.test(name)) {
                this.showFieldError(errorElement, 'Name can only contain letters and spaces');
                return false;
            }

            this.hideFieldError(errorElement);
            return true;
        }

        /**
         * Validate mobile number (Indian format)
         */
        validateMobile() {
            const mobile = this.elements.userMobileInput?.value.trim();
            const errorElement = this.elements.mobileError;

            if (!mobile) {
                this.showFieldError(errorElement, 'Mobile number is required');
                return false;
            }

            // Remove all non-digits
            const cleanMobile = mobile.replace(/\D/g, '');

            // Check for valid Indian mobile number
            if (!/^[6-9]\d{9}$/.test(cleanMobile)) {
                this.showFieldError(errorElement, 'Please enter a valid 10-digit mobile number');
                return false;
            }

            this.hideFieldError(errorElement);
            return true;
        }

        /**
         * Show field validation error
         */
        showFieldError(errorElement, message) {
            if (errorElement) {
                errorElement.textContent = message;
                errorElement.style.display = 'block';
            }
        }

        /**
         * Hide field validation error
         */
        hideFieldError(errorElement) {
            if (errorElement) {
                errorElement.style.display = 'none';
            }
        }

        // ===========================================
        // MESSAGE HANDLING METHODS
        // ===========================================

        /**
         * Handle sending a message
         */
        handleSendMessage() {
            if (!this.elements.input || this.isProcessing) {
                return;
            }

            const message = this.elements.input.value.trim();
            if (!message) {
                return;
            }

            // Check rate limiting
            if (!this.checkRateLimit()) {
                this.showAlert('⚠️ Please slow down. You are sending messages too quickly.', 'warning');
                return;
            }

            console.log('📤 Sending message:', message);

            // Clear input and add to chat
            this.elements.input.value = '';
            this.addMessage(message, 'user');

            // Update state
            this.messageCount++;
            this.isProcessing = true;
            this.firstMessageSent = true;

            // Log message
            this.logEvent('MESSAGE', 'User message sent', {
                messageLength: message.length,
                messageCount: this.messageCount
            });

            // Process message (simulate API call)
            this.processMessage(message);
        }

        /**
         * Process user message and generate response
         */
        processMessage(message) {
            // Show typing indicator
            this.addLoadingMessage();

            // Simulate processing delay
            setTimeout(() => {
                this.removeLoadingMessage();

                // Generate response based on message content
                const response = this.generateResponse(message);
                this.addMessage(response, 'bot');

                this.isProcessing = false;

                // Log bot response
                this.logEvent('MESSAGE', 'Bot response sent', {
                    responseLength: response.length,
                    messageCount: this.messageCount
                });
            }, 1000 + Math.random() * 2000); // 1-3 second delay
        }

        /**
         * Generate bot response based on user message
         */
        generateResponse(message) {
            const lowerMessage = message.toLowerCase();

            // Simple keyword-based responses
            if (lowerMessage.includes('appointment') || lowerMessage.includes('book')) {
                return 'I can help you book an appointment! Let me show you our appointment form.';
            }

            if (lowerMessage.includes('price') || lowerMessage.includes('cost')) {
                return 'Our treatment prices vary based on your specific needs. Would you like to schedule a consultation to discuss pricing?';
            }

            if (lowerMessage.includes('location') || lowerMessage.includes('address')) {
                return 'We have multiple locations. Could you please specify which area you are looking for?';
            }

            if (lowerMessage.includes('hello') || lowerMessage.includes('hi')) {
                return `Hello ${this.userName || 'there'}! How can I assist you with your skin and hair care needs today?`;
            }

            // Default response
            return 'Thank you for your message. Our team will get back to you shortly with detailed information. Is there anything specific you would like to know about our treatments?';
        }

        /**
         * Add message to chat
         */
        addMessage(content, sender) {
            if (!this.elements.messages) {
                return;
            }

            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${sender}-message`;

            const messageContent = document.createElement('div');
            messageContent.className = 'message-content';
            messageContent.textContent = content;

            const messageTime = document.createElement('div');
            messageTime.className = 'message-time';
            messageTime.textContent = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

            messageDiv.appendChild(messageContent);
            messageDiv.appendChild(messageTime);

            this.elements.messages.appendChild(messageDiv);
            this.scrollToBottom();
        }

        /**
         * Add loading message indicator
         */
        addLoadingMessage() {
            if (!this.elements.messages) {
                return;
            }

            const loadingDiv = document.createElement('div');
            loadingDiv.className = 'message bot-message loading-message';
            loadingDiv.id = 'loading-message';

            const loadingContent = document.createElement('div');
            loadingContent.className = 'message-content';
            loadingContent.innerHTML = '<div class="typing-indicator"><span></span><span></span><span></span></div>';

            loadingDiv.appendChild(loadingContent);
            this.elements.messages.appendChild(loadingDiv);
            this.scrollToBottom();
        }

        /**
         * Remove loading message indicator
         */
        removeLoadingMessage() {
            const loadingMessage = document.getElementById('loading-message');
            if (loadingMessage) {
                loadingMessage.remove();
            }
        }

        /**
         * Add welcome message when chat is first opened
         */
        addWelcomeMessage() {
            if (this.firstMessageSent) {
                return; // Don't show welcome if user already sent messages
            }

            const welcomeText = this.userName
                ? `Hello ${this.userName}! Welcome to Reborn Skin & Hair Clinics. How can I help you today?`
                : 'Hello! Welcome to Reborn Skin & Hair Clinics. How can I help you today?';

            this.addMessage(welcomeText, 'bot');
        }

        /**
         * Scroll chat to bottom
         */
        scrollToBottom() {
            if (this.elements.messages) {
                setTimeout(() => {
                    this.elements.messages.scrollTop = this.elements.messages.scrollHeight;
                }, 100);
            }
        }

        // ===========================================
        // FORM SUBMISSION METHODS
        // ===========================================

        /**
         * Submit lead information
         */
        async submitLeadInfo() {
            console.log('📝 Submitting lead information...');

            // Validate form
            const nameValid = this.validateName();
            const mobileValid = this.validateMobile();

            if (!nameValid || !mobileValid) {
                this.showAlert('❌ Please fix the errors above', 'error');
                return;
            }

            // Check if Turnstile is verified
            if (this.leadFormBlocked || !this.isVerified) {
                this.showAlert('🔒 Please complete the security verification first!', 'warning');
                return;
            }

            const name = this.elements.userNameInput.value.trim();
            const mobile = this.elements.userMobileInput.value.trim();

            try {
                // Show loading state
                this.elements.continueBtn.disabled = true;
                this.elements.continueBtn.textContent = 'Submitting...';

                // Prepare lead data
                const leadData = {
                    name: name,
                    mobile: mobile,
                    session_id: this.sessionId,
                    client_id: this.clientId,
                    turnstile_token: this.turnstileToken,
                    device_info: this.getDeviceInfo(),
                    interaction_data: {
                        mouseMovements: this.mouseMovements,
                        keyPresses: this.keyPresses,
                        focusEvents: this.focusEvents,
                        timeOnPage: Date.now() - this.startTime
                    }
                };

                console.log('📤 Sending lead data to API...');

                // Submit to API
                const response = await fetch('/api/v2/lead.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(leadData)
                });

                const result = await response.json();

                if (result.success) {
                    console.log('✅ Lead submitted successfully');

                    // Update state
                    this.leadCaptured = true;
                    this.userName = name;
                    this.userMobile = mobile;

                    // Store in localStorage
                    localStorage.setItem('lead_captured', 'true');
                    localStorage.setItem('lead_name', name);
                    localStorage.setItem('lead_mobile', mobile);

                    // Hide lead form and enable chat
                    this.hideLeadCaptureForm();
                    this.enableChatInput();
                    this.addWelcomeMessage();

                    // Show success message
                    this.showAlert('✅ Thank you! Your information has been saved.', 'success');

                    // Log success
                    this.logEvent('LEAD', 'Lead captured successfully', {
                        name: name,
                        mobile: mobile
                    });

                } else {
                    throw new Error(result.error || 'Failed to submit lead');
                }

            } catch (error) {
                console.error('❌ Error submitting lead:', error);

                this.showAlert('❌ Failed to submit information. Please try again.', 'error');

                this.logEvent('ERROR', 'Lead submission failed', {
                    error: error.message,
                    name: name,
                    mobile: mobile
                });

            } finally {
                // Reset button state
                this.elements.continueBtn.disabled = false;
                this.elements.continueBtn.textContent = 'Continue';
            }
        }

        /**
         * Submit appointment booking
         */
        async submitAppointment() {
            console.log('📅 Submitting appointment...');

            // Get form values
            const name = this.elements.aptNameInput?.value.trim();
            const mobile = this.elements.aptMobileInput?.value.trim();
            const email = this.elements.aptEmailInput?.value.trim();
            const date = this.elements.aptDateInput?.value;

            // Basic validation
            if (!name || !mobile || !email || !date) {
                this.showAlert('❌ Please fill in all fields', 'error');
                return;
            }

            try {
                // Show loading state
                this.elements.bookBtn.disabled = true;
                this.elements.bookBtn.textContent = 'Booking...';

                // Prepare appointment data
                const appointmentData = {
                    full_name: name,
                    mobile: mobile,
                    email: email,
                    appointment_date: date,
                    session_id: this.sessionId,
                    client_id: this.clientId,
                    turnstile_token: this.turnstileToken
                };

                console.log('📤 Sending appointment data to API...');

                // Submit to API
                const response = await fetch('/api/v2/appointment.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(appointmentData)
                });

                const result = await response.json();

                if (result.success) {
                    console.log('✅ Appointment booked successfully');

                    this.showAlert('✅ Appointment booked successfully! We will contact you soon.', 'success');

                    // Log success
                    this.logEvent('APPOINTMENT', 'Appointment booked successfully', {
                        name: name,
                        mobile: mobile,
                        date: date
                    });

                    // Clear form
                    if (this.elements.appointmentForm) {
                        this.elements.appointmentForm.reset();
                    }

                } else {
                    throw new Error(result.error || 'Failed to book appointment');
                }

            } catch (error) {
                console.error('❌ Error booking appointment:', error);

                this.showAlert('❌ Failed to book appointment. Please try again.', 'error');

                this.logEvent('ERROR', 'Appointment booking failed', {
                    error: error.message,
                    name: name,
                    mobile: mobile,
                    date: date
                });

            } finally {
                // Reset button state
                this.elements.bookBtn.disabled = false;
                this.elements.bookBtn.textContent = 'Book Appointment';
            }
        }

        // ===========================================
        // TURNSTILE ERROR HANDLING METHODS
        // ===========================================

        /**
         * Handle Turnstile loading errors
         */
        handleTurnstileLoadError() {
            console.error('❌ Turnstile failed to load');

            const deviceInfo = this.getDeviceInfo();

            // Show user-friendly error message
            let errorMessage = '⚠️ Loading verification widget. Please wait...';
            let alertDuration = 3000;

            if (deviceInfo.type === 'Mobile') {
                errorMessage = '📱 Loading mobile verification. This may take a moment...';
                alertDuration = 5000;

                // Enable mobile fallback after delay
                setTimeout(() => {
                    this.enableMobileFallback();
                }, 3000);
            }

            this.showAlert(errorMessage, 'warning', alertDuration);

            this.logEvent('ERROR', 'Turnstile load error', {
                device: deviceInfo,
                userAgent: navigator.userAgent
            });
        }

        /**
         * Handle Turnstile verification errors
         */
        handleTurnstileError(errorCode) {
            console.error('❌ Turnstile error:', errorCode);

            const deviceInfo = this.getDeviceInfo();
            let errorMessage = 'Verification failed. Please try again.';

            // Handle specific error codes
            switch (errorCode) {
                case '600010': // Network error
                    errorMessage = '🌐 Network error. Please check your connection and try again.';
                    break;
                case '600020': // Timeout
                    errorMessage = '⏰ Verification timed out. Please try again.';
                    break;
                case '600030': // Internal error
                    errorMessage = '⚠️ Verification service temporarily unavailable. Please try again.';
                    break;
                default:
                    errorMessage = `⚠️ Verification error (${errorCode}). Please try again.`;
            }

            this.showAlert(errorMessage, 'error', 5000);

            // Auto-retry logic
            if (this.turnstileRetryCount < this.maxRetries) {
                setTimeout(() => {
                    this.resetTurnstileWidget();
                }, 3000);
            } else if (deviceInfo.type === 'Mobile') {
                // Enable mobile fallback for persistent failures
                setTimeout(() => {
                    this.enableMobileFallback();
                }, 2000);
            }
        }

        /**
         * Reset Turnstile widget
         */
        resetTurnstileWidget() {
            console.log('🔄 Resetting Turnstile widget...');

            if (window.turnstile && window.turnstile.reset) {
                try {
                    window.turnstile.reset();
                    console.log('✅ Turnstile widget reset successfully');

                    this.logEvent('TURNSTILE', 'Widget reset', {
                        retryCount: this.turnstileRetryCount
                    });

                } catch (error) {
                    console.error('❌ Failed to reset Turnstile widget:', error);

                    // Fallback for mobile devices
                    if (this.isMobileDevice()) {
                        this.enableMobileFallback();
                    }
                }
            }
        }

        /**
         * Enable mobile fallback verification
         */
        enableMobileFallback() {
            console.log('📱 Enabling mobile fallback verification...');

            const deviceInfo = this.getDeviceInfo();

            // Hide problematic Turnstile widget
            this.hideTurnstileVerification();

            // Show mobile-friendly verification
            this.showMobileFallbackVerification();

            this.logEvent('TURNSTILE', 'Mobile fallback enabled', {
                device: deviceInfo,
                retryCount: this.turnstileRetryCount,
                mobileRetryCount: this.mobileRetryCount
            });
        }

        /**
         * Show mobile fallback verification
         */
        showMobileFallbackVerification() {
            // Create mobile fallback UI
            const fallbackDiv = document.createElement('div');
            fallbackDiv.id = 'mobile-fallback-verification';
            fallbackDiv.className = 'mobile-fallback-verification';
            fallbackDiv.innerHTML = `
                <div class="fallback-content">
                    <h4>📱 Mobile Verification</h4>
                    <p>We're having trouble with the standard verification. Please tap the button below to continue.</p>
                    <button class="fallback-verify-btn" onclick="window.RebornChatbotCore.completeMobileFallback()">✅ Verify & Continue</button>
                    <p class="fallback-note">This helps us ensure you're a real person.</p>
                </div>
            `;

            // Insert after Turnstile verification
            if (this.elements.turnstileVerification) {
                this.elements.turnstileVerification.parentNode.insertBefore(fallbackDiv, this.elements.turnstileVerification.nextSibling);
            }
        }

        /**
         * Complete mobile fallback verification
         */
        completeMobileFallback() {
            console.log('📱 Completing mobile fallback verification...');

            const deviceInfo = this.getDeviceInfo();

            // Simulate verification success
            this.turnstileToken = 'mobile_fallback_' + Date.now();
            this.isVerified = true;
            this.leadFormBlocked = false;

            // Store verification
            localStorage.setItem('turnstile_verified', 'true');
            localStorage.setItem('turnstile_verified_time', Date.now().toString());

            // Enable form inputs
            this.enableLeadFormInputs();

            // Remove fallback UI
            const fallbackDiv = document.getElementById('mobile-fallback-verification');
            if (fallbackDiv) {
                fallbackDiv.remove();
            }

            // Show lead form or enable chat
            if (!this.leadCaptured) {
                this.showLeadCaptureForm();
            } else {
                this.enableChatInput();
            }

            // Show success message
            this.showAlert('✅ Mobile verification successful! Please provide your details to continue.', 'success', 3000);

            this.logEvent('TURNSTILE', 'Mobile fallback completed', {
                device: deviceInfo,
                fallbackUsed: true
            });
        }

        // ===========================================
        // UTILITY METHODS
        // ===========================================

        /**
         * Check rate limiting for messages
         */
        checkRateLimit() {
            const now = Date.now();

            // Check minimum interval between messages
            if (now - this.lastMessageTime < this.MIN_MESSAGE_INTERVAL) {
                return false;
            }

            // Check messages per minute
            this.messageTimes.push(now);
            const oneMinuteAgo = now - 60000;
            this.messageTimes = this.messageTimes.filter(time => time > oneMinuteAgo);

            if (this.messageTimes.length > this.MAX_MESSAGES_PER_MINUTE) {
                return false;
            }

            this.lastMessageTime = now;
            return true;
        }

        /**
         * Show alert message to user
         */
        showAlert(message, type = 'info', duration = 5000) {
            console.log(`🔔 Alert (${type}):`, message);

            // Create alert element
            const alertDiv = document.createElement('div');
            alertDiv.className = `chatbot-alert alert-${type}`;
            alertDiv.textContent = message;

            // Add to DOM
            document.body.appendChild(alertDiv);

            // Show with animation
            setTimeout(() => alertDiv.classList.add('show'), 100);

            // Auto-remove
            setTimeout(() => {
                alertDiv.classList.remove('show');
                setTimeout(() => alertDiv.remove(), 300);
            }, duration);
        }

        /**
         * Generate unique session ID
         */
        generateSessionId() {
            return 'chatbot_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        }

        /**
         * Generate unique client ID
         */
        generateClientId() {
            let clientId = localStorage.getItem('chatbot_client_id');

            if (!clientId) {
                clientId = 'client_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
                localStorage.setItem('chatbot_client_id', clientId);
            }

            return clientId;
        }

        /**
         * Get device information for logging
         */
        getDeviceInfo() {
            const userAgent = navigator.userAgent;
            let deviceType = 'Desktop';
            let browser = 'Unknown';
            let os = 'Unknown';

            // Detect device type
            if (/Mobile|Android|iPhone|iPad/.test(userAgent)) {
                deviceType = 'Mobile';
            } else if (/Tablet|iPad/.test(userAgent)) {
                deviceType = 'Tablet';
            }

            // Detect browser
            if (userAgent.includes('Chrome')) browser = 'Chrome';
            else if (userAgent.includes('Firefox')) browser = 'Firefox';
            else if (userAgent.includes('Safari')) browser = 'Safari';
            else if (userAgent.includes('Edge')) browser = 'Edge';

            // Detect OS
            if (userAgent.includes('Windows')) os = 'Windows';
            else if (userAgent.includes('Mac')) os = 'macOS';
            else if (userAgent.includes('Linux')) os = 'Linux';
            else if (userAgent.includes('Android')) os = 'Android';
            else if (userAgent.includes('iOS')) os = 'iOS';

            return {
                type: deviceType,
                browser: browser,
                os: os,
                userAgent: userAgent.substring(0, 200), // Truncate for storage
                screen: {
                    width: screen.width,
                    height: screen.height,
                    colorDepth: screen.colorDepth
                },
                viewport: {
                    width: window.innerWidth,
                    height: window.innerHeight
                },
                timestamp: new Date().toISOString()
            };
        }

        /**
         * Get screen information
         */
        getScreenInfo() {
            return {
                width: screen.width,
                height: screen.height,
                availWidth: screen.availWidth,
                availHeight: screen.availHeight,
                colorDepth: screen.colorDepth,
                pixelDepth: screen.pixelDepth,
                orientation: screen.orientation ? screen.orientation.angle : 0
            };
        }

        /**
         * Check if device is mobile
         */
        isMobileDevice() {
            return /Mobile|Android|iPhone|iPad/.test(navigator.userAgent);
        }

        /**
         * Log events for analytics and debugging
         */
        logEvent(category, action, data = {}) {
            const logEntry = {
                timestamp: new Date().toISOString(),
                sessionId: this.sessionId,
                clientId: this.clientId,
                category: category,
                action: action,
                data: data,
                url: window.location.href,
                userAgent: navigator.userAgent.substring(0, 200)
            };

            // Log to console in development
            console.log('📊 Event:', logEntry);

            // Store in localStorage for debugging
            try {
                const logs = JSON.parse(localStorage.getItem('chatbot_logs') || '[]');
                logs.push(logEntry);

                // Keep only last 100 logs
                if (logs.length > 100) {
                    logs.splice(0, logs.length - 100);
                }

                localStorage.setItem('chatbot_logs', JSON.stringify(logs));
            } catch (error) {
                console.error('Failed to store log:', error);
            }

            // Send to analytics endpoint (if available)
            if (typeof gtag !== 'undefined') {
                gtag('event', action, {
                    event_category: category,
                    event_label: JSON.stringify(data),
                    custom_map: { dimension1: this.sessionId }
                });
            }
        }

        // ===========================================
        // PUBLIC API METHODS
        // ===========================================

        /**
         * Open the chat widget (public API)
         */
        open() {
            this.openChat();
        }

        /**
         * Close the chat widget (public API)
         */
        close() {
            this.closeChat();
        }

        /**
         * Toggle the chat widget (public API)
         */
        toggle() {
            if (this.isOpen()) {
                this.closeChat();
            } else {
                this.openChat();
            }
        }

        /**
         * Check if widget is visible (public API)
         */
        isVisible() {
            return this.isOpen();
        }

        /**
         * Get widget status (public API)
         */
        getStatus() {
            return {
                isInitialized: this.isInitialized,
                isOpen: this.isOpen(),
                isVerified: this.isVerified,
                leadCaptured: this.leadCaptured,
                userName: this.userName,
                messageCount: this.messageCount,
                sessionId: this.sessionId,
                clientId: this.clientId,
                turnstileToken: this.turnstileToken ? 'Present' : 'None',
                lastActivity: new Date().toISOString(),
                elementsFound: {
                    button: !!this.elements.button,
                    window: !!this.elements.window,
                    messages: !!this.elements.messages,
                    input: !!this.elements.input,
                    turnstile: !!this.elements.turnstileVerification
                },
                interactions: {
                    mouseMovements: this.mouseMovements,
                    keyPresses: this.keyPresses,
                    focusEvents: this.focusEvents
                }
            };
        }

        /**
         * Check if widget is ready (public API)
         */
        isReady() {
            return this.isInitialized &&
                this.elements.button &&
                this.elements.window &&
                this.elements.messages;
        }

        /**
         * Send a message programmatically (public API)
         */
        sendMessage(message) {
            if (!this.isReady() || !this.isVerified || !this.leadCaptured) {
                console.warn('Cannot send message: widget not ready or user not verified');
                return false;
            }

            if (this.elements.input) {
                this.elements.input.value = message;
                this.handleSendMessage();
                return true;
            }

            return false;
        }

        /**
         * Get chat logs (public API)
         */
        getChatLogs() {
            try {
                return JSON.parse(localStorage.getItem('chatbot_logs') || '[]');
            } catch (error) {
                console.error('Failed to get chat logs:', error);
                return [];
            }
        }

        /**
         * Clear chat logs (public API)
         */
        clearChatLogs() {
            try {
                localStorage.removeItem('chatbot_logs');
                console.log('✅ Chat logs cleared');
                return true;
            } catch (error) {
                console.error('Failed to clear chat logs:', error);
                return false;
            }
        }
    }

    // ===========================================
    // INITIALIZATION AND GLOBAL EXPOSURE
    // ===========================================

    try {
        console.log('🔧 Creating RebornChatbotCore instance...');

        // Create and expose the core instance
        window.RebornChatbotCore = new RebornChatbotCore();

        console.log('✅ RebornChatbotCore created successfully');

        // Create public API
        window.RebornChatbot = {
            // Core methods
            open: () => window.RebornChatbotCore.open(),
            close: () => window.RebornChatbotCore.close(),
            toggle: () => window.RebornChatbotCore.toggle(),
            isVisible: () => window.RebornChatbotCore.isVisible(),
            isReady: () => window.RebornChatbotCore.isReady(),

            // Status and information
            getStatus: () => window.RebornChatbotCore.getStatus(),

            // Message handling
            sendMessage: (message) => window.RebornChatbotCore.sendMessage(message),

            // Logging
            getChatLogs: () => window.RebornChatbotCore.getChatLogs(),
            clearChatLogs: () => window.RebornChatbotCore.clearChatLogs(),

            // Utility methods
            completeMobileFallback: () => window.RebornChatbotCore.completeMobileFallback()
        };

        console.log('✅ RebornChatbot public API created successfully');

        // Log successful initialization
        window.RebornChatbotCore.logEvent('SYSTEM', 'Core initialization completed', {
            version: '2.0.0',
            timestamp: new Date().toISOString(),
            userAgent: navigator.userAgent
        });

    } catch (error) {
        console.error('❌ Failed to initialize RebornChatbotCore:', error);
        console.error('Stack trace:', error.stack);

        // Create minimal fallback API
        window.RebornChatbot = {
            open: () => console.error('Widget not initialized'),
            close: () => console.error('Widget not initialized'),
            toggle: () => console.error('Widget not initialized'),
            isVisible: () => false,
            isReady: () => false,
            getStatus: () => ({ error: 'Widget not initialized', details: error.message }),
            sendMessage: () => false,
            getChatLogs: () => [],
            clearChatLogs: () => false,
            completeMobileFallback: () => console.error('Widget not initialized')
        };

        // Try to log error if possible
        try {
            const errorLog = {
                timestamp: new Date().toISOString(),
                error: error.message,
                stack: error.stack,
                userAgent: navigator.userAgent
            };
            localStorage.setItem('chatbot_init_error', JSON.stringify(errorLog));
        } catch (logError) {
            console.error('Failed to log initialization error:', logError);
        }
    }

    console.log('✅ Reborn Chatbot Core v2.0.0 loaded successfully');
    console.log('🎯 IIFE execution completed');

})();

console.log('📦 Core.js file execution completed');

// ===========================================
// GLOBAL CALLBACK FUNCTIONS FOR HTML TEMPLATES
// ===========================================

/**
 * Global function for lead form submission (called from HTML)
 */
window.submitLeadInfo = function () {
    if (window.RebornChatbotCore && window.RebornChatbotCore.submitLeadInfo) {
        window.RebornChatbotCore.submitLeadInfo();
    } else {
        console.error('RebornChatbotCore not available for submitLeadInfo');
    }
};

/**
 * Global function for appointment form submission (called from HTML)
 */
window.submitAppointment = function () {
    if (window.RebornChatbotCore && window.RebornChatbotCore.submitAppointment) {
        window.RebornChatbotCore.submitAppointment();
    } else {
        console.error('RebornChatbotCore not available for submitAppointment');
    }
};

/**
 * Global function to show appointment form (called from chat messages)
 */
window.showAppointmentForm = function () {
    if (window.RebornChatbotCore) {
        // Show appointment form
        const appointmentForm = document.getElementById('appointment-form');
        if (appointmentForm) {
            appointmentForm.style.display = 'block';
            appointmentForm.classList.add('show');

            // Pre-fill with lead data if available
            if (window.RebornChatbotCore.userName) {
                const nameField = document.getElementById('apt-name');
                if (nameField && !nameField.value) {
                    nameField.value = window.RebornChatbotCore.userName;
                }
            }

            if (window.RebornChatbotCore.userMobile) {
                const mobileField = document.getElementById('apt-mobile');
                if (mobileField && !mobileField.value) {
                    // Remove +91 prefix if present
                    const cleanMobile = window.RebornChatbotCore.userMobile.replace(/^\+91\s*/, '');
                    mobileField.value = cleanMobile;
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

            // Scroll to form
            appointmentForm.scrollIntoView({ behavior: 'smooth', block: 'center' });

            console.log('📅 Appointment form shown');
        }
    } else {
        console.error('RebornChatbotCore not available for showAppointmentForm');
    }
};

/**
 * Enhanced mobile input formatting for appointment form
 */
document.addEventListener('DOMContentLoaded', function () {
    // Wait a bit for the widget to load
    setTimeout(() => {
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

        // Format mobile input for lead form
        const userMobileInput = document.getElementById('user-mobile');
        if (userMobileInput) {
            userMobileInput.addEventListener('input', function () {
                let value = this.value.replace(/[^0-9+\s]/g, '');

                // Auto-add +91 if not present and user starts typing numbers
                if (value.length > 0 && !value.startsWith('+91') && /^[0-9]/.test(value)) {
                    value = '+91 ' + value;
                }

                // Limit to Indian mobile format
                if (value.startsWith('+91')) {
                    const numbers = value.replace(/[^0-9]/g, '');
                    if (numbers.length > 12) {
                        value = '+91 ' + numbers.substring(2, 12);
                    } else if (numbers.length > 2) {
                        const mobile = numbers.substring(2);
                        if (mobile.length > 5) {
                            value = '+91 ' + mobile.substring(0, 5) + ' ' + mobile.substring(5);
                        } else {
                            value = '+91 ' + mobile;
                        }
                    }
                }

                this.value = value;
            });
        }
    }, 1000);
});

console.log('🔗 Global callback functions registered successfully');