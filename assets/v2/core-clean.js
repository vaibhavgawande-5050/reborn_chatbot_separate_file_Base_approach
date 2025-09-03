/**
 * Reborn Chatbot Widget - Core JavaScript (Clean Version)
 * Version: 2.0.0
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

            // Keyboard shortcuts
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && this.isOpen()) {
                    this.closeChat();
                }
            });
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

        // UI State Management
        openChat() {
            if (this.elements.window && this.elements.button) {
                this.elements.window.classList.add('active');
                this.elements.button.classList.add('active');

                if (this.elements.overlay) {
                    this.elements.overlay.classList.add('active');
                }

                console.log('💬 Chat opened');
            }
        }

        closeChat() {
            if (this.elements.window && this.elements.button) {
                this.elements.window.classList.remove('active');
                this.elements.button.classList.remove('active');

                if (this.elements.overlay) {
                    this.elements.overlay.classList.remove('active');
                }

                console.log('💬 Chat closed');
            }
        }

        isOpen() {
            return this.elements.window && this.elements.window.classList.contains('active');
        }

        // Message handling
        handleSendMessage() {
            if (!this.elements.input) return;

            const message = this.elements.input.value.trim();
            if (!message) return;

            console.log('📤 Sending message:', message);
            this.elements.input.value = '';

            // Add user message to chat
            this.addMessage(message, 'user');

            // Simple echo response for testing
            setTimeout(() => {
                this.addMessage('Thank you for your message: "' + message + '". This is a test response.', 'bot');
            }, 1000);
        }

        addMessage(content, sender) {
            if (!this.elements.messages) return;

            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${sender}-message`;

            const messageContent = document.createElement('div');
            messageContent.className = 'message-content';
            messageContent.textContent = content;

            messageDiv.appendChild(messageContent);
            this.elements.messages.appendChild(messageDiv);

            // Scroll to bottom
            this.elements.messages.scrollTop = this.elements.messages.scrollHeight;
        }

        // Public API methods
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

    console.log('✅ Reborn Chatbot Core loaded successfully');
    console.log('🎯 IIFE completed successfully');

})();

console.log('📦 Core.js file execution completed');