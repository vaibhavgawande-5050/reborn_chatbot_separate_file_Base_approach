/**
 * Reborn Chatbot Widget - Fallback JavaScript
 * Provides basic functionality when main widget fails to load
 * Version: 2.0.0
 */

(function () {
    'use strict';

    // Prevent multiple initialization
    if (window.RebornChatbotFallback) {
        return;
    }

    /**
     * Fallback Widget Class
     */
    class RebornChatbotFallback {
        constructor() {
            this.isOpen = false;
            this.retryCount = 0;
            this.maxRetries = 3;

            this.init();
        }

        init() {
            console.log('🔄 Reborn Chatbot Fallback initialized');

            // Check if main widget is already loaded
            if (window.RebornChatbot || window.RebornChatbotCore) {
                console.log('✅ Main widget detected, hiding fallback');
                this.hideFallback();
                return;
            }

            // Wait for DOM to be ready
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', () => this.setupEventListeners());
            } else {
                this.setupEventListeners();
            }

            // Check periodically if main widget loads
            this.checkMainWidget();

            // Set up analytics
            this.sendAnalytics('fallback_loaded');
        }

        checkMainWidget() {
            let checkCount = 0;
            const maxChecks = 30; // Check for 30 seconds

            const checkInterval = setInterval(() => {
                checkCount++;

                if (window.RebornChatbot || window.RebornChatbotCore) {
                    console.log('✅ Main widget loaded, hiding fallback');
                    this.hideFallback();
                    clearInterval(checkInterval);
                } else if (checkCount >= maxChecks) {
                    console.log('⚠️ Main widget not detected, showing fallback');
                    this.showFallback();
                    clearInterval(checkInterval);
                }
            }, 1000);
        }

        hideFallback() {
            const container = document.getElementById('rcb-fallback-container');
            if (container) {
                container.style.display = 'none';
            }
        }

        showFallback() {
            const container = document.getElementById('rcb-fallback-container');
            if (container) {
                container.style.display = 'block';
            }
        }

        setupEventListeners() {
            const button = document.getElementById('rcb-fallback-button');
            const closeBtn = document.getElementById('rcb-fallback-close');
            const retryBtn = document.getElementById('rcb-fallback-retry');
            const window = document.getElementById('rcb-fallback-window');

            if (!button || !closeBtn || !retryBtn || !window) {
                console.error('❌ Fallback elements not found');
                return;
            }

            // Open/close chat
            button.addEventListener('click', () => this.toggleChat());
            closeBtn.addEventListener('click', () => this.closeChat());

            // Retry functionality
            retryBtn.addEventListener('click', () => this.retryMainWidget());

            // Keyboard accessibility
            button.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    this.toggleChat();
                }
            });

            closeBtn.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    this.closeChat();
                }
            });

            // Close on escape key
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && this.isOpen) {
                    this.closeChat();
                }
            });

            // Close on outside click
            document.addEventListener('click', (e) => {
                if (this.isOpen && !window.contains(e.target) && !button.contains(e.target)) {
                    this.closeChat();
                }
            });

            // Mobile touch handling
            this.setupMobileHandling();
        }

        setupMobileHandling() {
            // Prevent body scroll when chat is open on mobile
            const isMobile = window.innerWidth <= 768;

            if (isMobile) {
                const originalBodyOverflow = document.body.style.overflow;

                document.addEventListener('chatOpen', () => {
                    document.body.style.overflow = 'hidden';
                });

                document.addEventListener('chatClose', () => {
                    document.body.style.overflow = originalBodyOverflow;
                });
            }
        }

        toggleChat() {
            if (this.isOpen) {
                this.closeChat();
            } else {
                this.openChat();
            }
        }

        openChat() {
            const window = document.getElementById('rcb-fallback-window');
            const button = document.getElementById('rcb-fallback-button');

            if (!window || !button) return;

            window.classList.add('active');
            window.setAttribute('aria-hidden', 'false');
            button.setAttribute('aria-expanded', 'true');

            this.isOpen = true;

            // Focus management for accessibility
            const closeBtn = document.getElementById('rcb-fallback-close');
            if (closeBtn) {
                setTimeout(() => closeBtn.focus(), 100);
            }

            // Dispatch custom event
            document.dispatchEvent(new CustomEvent('chatOpen'));

            this.sendAnalytics('fallback_opened');
        }

        closeChat() {
            const window = document.getElementById('rcb-fallback-window');
            const button = document.getElementById('rcb-fallback-button');

            if (!window || !button) return;

            window.classList.remove('active');
            window.setAttribute('aria-hidden', 'true');
            button.setAttribute('aria-expanded', 'false');

            this.isOpen = false;

            // Return focus to button
            button.focus();

            // Dispatch custom event
            document.dispatchEvent(new CustomEvent('chatClose'));

            this.sendAnalytics('fallback_closed');
        }

        retryMainWidget() {
            if (this.retryCount >= this.maxRetries) {
                this.showMaxRetriesMessage();
                return;
            }

            this.retryCount++;
            this.sendAnalytics('fallback_retry', { attempt: this.retryCount });

            // Show loading state
            const retryBtn = document.getElementById('rcb-fallback-retry');
            if (retryBtn) {
                const originalText = retryBtn.innerHTML;
                retryBtn.innerHTML = '⏳ Retrying...';
                retryBtn.disabled = true;

                // Attempt to reload the main widget
                setTimeout(() => {
                    this.attemptMainWidgetReload();

                    // Reset button after delay
                    setTimeout(() => {
                        retryBtn.innerHTML = originalText;
                        retryBtn.disabled = false;
                    }, 2000);
                }, 1000);
            }
        }

        attemptMainWidgetReload() {
            try {
                // Try to reload the main embed script
                const existingScript = document.querySelector('script[src*="embed.js"]');
                if (existingScript) {
                    existingScript.remove();
                }

                // Create new script element
                const script = document.createElement('script');
                const currentScript = document.currentScript || document.querySelector('script[src*="fallback.js"]');

                if (currentScript) {
                    const fallbackSrc = currentScript.src;
                    const embedSrc = fallbackSrc.replace('/fallbacks/fallback.js', '/embed.js');
                    script.src = embedSrc;
                    script.async = true;

                    script.onload = () => {
                        console.log('✅ Main widget reload successful');
                        this.sendAnalytics('fallback_retry_success');

                        // Hide fallback after successful load
                        setTimeout(() => {
                            const container = document.getElementById('rcb-fallback-container');
                            if (container) {
                                container.style.display = 'none';
                            }
                        }, 1000);
                    };

                    script.onerror = () => {
                        console.warn('❌ Main widget reload failed');
                        this.sendAnalytics('fallback_retry_failed');
                    };

                    document.head.appendChild(script);
                }
            } catch (error) {
                console.error('❌ Retry failed:', error);
                this.sendAnalytics('fallback_retry_error', { error: error.message });
            }
        }

        showMaxRetriesMessage() {
            const content = document.querySelector('.rcb-fallback-content');
            if (content) {
                const message = content.querySelector('.rcb-fallback-description');
                if (message) {
                    message.innerHTML = `
                        Maximum retry attempts reached. Please refresh the page or contact us directly using the information below.
                    `;
                }

                const retryBtn = document.getElementById('rcb-fallback-retry');
                if (retryBtn) {
                    retryBtn.style.display = 'none';
                }
            }

            this.sendAnalytics('fallback_max_retries');
        }

        sendAnalytics(event, data = {}) {
            try {
                const analyticsData = {
                    event: event,
                    type: 'fallback',
                    timestamp: new Date().toISOString(),
                    url: window.location.href,
                    user_agent: navigator.userAgent,
                    retry_count: this.retryCount,
                    ...data
                };

                // Try to send to main analytics endpoint
                if (navigator.sendBeacon) {
                    const analyticsUrl = '/api/v2/analytics';
                    navigator.sendBeacon(analyticsUrl, JSON.stringify(analyticsData));
                }

                // Also log to console in development
                if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
                    console.log('📊 Fallback Analytics:', analyticsData);
                }
            } catch (error) {
                console.warn('Analytics failed:', error);
            }
        }

        // Public API methods
        open() {
            this.openChat();
        }

        close() {
            this.closeChat();
        }

        toggle() {
            this.toggleChat();
        }

        isVisible() {
            return this.isOpen;
        }

        getStatus() {
            return {
                isOpen: this.isOpen,
                retryCount: this.retryCount,
                maxRetries: this.maxRetries,
                type: 'fallback'
            };
        }
    }

    // Initialize fallback widget
    const fallbackWidget = new RebornChatbotFallback();

    // Expose global API
    window.RebornChatbotFallback = fallbackWidget;

    // Also expose as main API if not already present
    if (!window.RebornChatbot) {
        window.RebornChatbot = {
            open: () => fallbackWidget.open(),
            close: () => fallbackWidget.close(),
            toggle: () => fallbackWidget.toggle(),
            isVisible: () => fallbackWidget.isVisible(),
            getStatus: () => fallbackWidget.getStatus()
        };
    }

    // Auto-hide fallback if main widget loads
    document.addEventListener('RebornChatbotLoaded', () => {
        console.log('✅ Main widget loaded, hiding fallback');
        const container = document.getElementById('rcb-fallback-container');
        if (container) {
            container.style.display = 'none';
        }
    });

    console.log('✅ Reborn Chatbot Fallback ready');

})();