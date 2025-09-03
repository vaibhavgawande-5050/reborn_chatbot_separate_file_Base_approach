/**
 * Reborn Chatbot Widget - Main Embed Script (SaaS Version)
 * Usage: <script src="https://widget.rebornclinics.com/embed.js?client=CLIENT_ID"></script>
 */
(function () {
    'use strict';

    // Prevent multiple loads
    if (window.RebornChatbotLoaded) {
        console.warn('Reborn Chatbot already loaded');
        return;
    }
    window.RebornChatbotLoaded = true;

    // Extract client configuration from script URL
    const currentScript = document.currentScript || (function () {
        const scripts = document.getElementsByTagName('script');
        return scripts[scripts.length - 1];
    })();

    const scriptSrc = currentScript.src;
    const urlParams = new URLSearchParams(scriptSrc.split('?')[1] || '');

    // SaaS Configuration
    const SAAS_CONFIG = {
        BASE_URL: 'http://localhost',
        VERSION: '2.0.0',
        NAMESPACE: 'rcb',
        CLIENT_ID: urlParams.get('client') || 'demo',
        API_VERSION: 'v2',

        // File paths (namespaced)
        FILES: {
            CORE_CSS: '/assets/v2/core.css',
            WIDGET_CSS: '/assets/v2/widget.css',
            CORE_JS: '/assets/v2/core.js',
            WIDGET_JS: '/assets/v2/widget.js',
            TEMPLATES: '/assets/v2/templates.html'
        },

        // API endpoints
        API: {
            CONFIG: '/api/v2/config',
            CHAT: '/api/v2/chat',
            APPOINTMENT: '/api/v2/appointment',
            ANALYTICS: '/api/v2/analytics'
        }
    };

    /**
     * SaaS Resource Loader with Namespacing
     */
    class SaaSResourceLoader {
        constructor(config) {
            this.config = config;
            this.loadedResources = new Set();
            this.loadingPromises = new Map();
            this.namespace = config.NAMESPACE;
        }

        // Load CSS with namespace isolation
        async loadCSS(path, namespace = true) {
            const url = this.config.BASE_URL + path;
            const cacheKey = `css_${path}`;

            if (this.loadedResources.has(cacheKey)) {
                return Promise.resolve();
            }

            if (this.loadingPromises.has(cacheKey)) {
                return this.loadingPromises.get(cacheKey);
            }

            const promise = new Promise((resolve, reject) => {
                const link = document.createElement('link');
                link.rel = 'stylesheet';
                link.type = 'text/css';
                link.href = `${url}?v=${this.config.VERSION}&client=${this.config.CLIENT_ID}`;

                // Add namespace attribute for CSS isolation
                if (namespace) {
                    link.setAttribute('data-namespace', this.namespace);
                }

                link.onload = () => {
                    this.loadedResources.add(cacheKey);
                    console.log(`✅ CSS loaded: ${path}`);
                    resolve();
                };

                link.onerror = () => {
                    console.warn(`❌ CSS failed: ${path}`);
                    this.loadFallbackCSS();
                    resolve(); // Don't reject, use fallback
                };

                document.head.appendChild(link);
            });

            this.loadingPromises.set(cacheKey, promise);
            return promise;
        }

        // Load JavaScript modules
        async loadJS(path, module = false) {
            const url = this.config.BASE_URL + path;
            const cacheKey = `js_${path}`;

            if (this.loadedResources.has(cacheKey)) {
                return Promise.resolve();
            }

            if (this.loadingPromises.has(cacheKey)) {
                return this.loadingPromises.get(cacheKey);
            }

            const promise = new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = `${url}?v=${this.config.VERSION}&client=${this.config.CLIENT_ID}`;
                script.async = true;

                if (module) {
                    script.type = 'module';
                }

                script.onload = () => {
                    this.loadedResources.add(cacheKey);
                    console.log(`✅ JS loaded: ${path}`);
                    resolve();
                };

                script.onerror = () => {
                    console.error(`❌ JS failed: ${path}`);
                    reject(new Error(`Failed to load ${path}`));
                };

                document.head.appendChild(script);
            });

            this.loadingPromises.set(cacheKey, promise);
            return promise;
        }

        // Load HTML templates
        async loadTemplate(path) {
            const url = this.config.BASE_URL + path;
            const cacheKey = `template_${path}`;

            if (this.loadedResources.has(cacheKey)) {
                return this.cachedTemplate;
            }

            try {
                const response = await fetch(`${url}?v=${this.config.VERSION}&client=${this.config.CLIENT_ID}`, {
                    method: 'GET',
                    mode: 'cors',
                    credentials: 'omit',
                    headers: {
                        'X-Client-ID': this.config.CLIENT_ID,
                        'X-Widget-Version': this.config.VERSION
                    }
                });

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                const html = await response.text();
                this.loadedResources.add(cacheKey);
                this.cachedTemplate = html;
                console.log(`✅ Template loaded: ${path}`);
                return html;
            } catch (error) {
                console.warn(`❌ Template failed: ${path}`, error);
                return this.getFallbackTemplate();
            }
        }

        // Fallback CSS for critical functionality
        loadFallbackCSS() {
            const fallbackCSS = `
                .${this.namespace}-fallback-container {
                    position: fixed !important;
                    bottom: 20px !important;
                    right: 20px !important;
                    z-index: 999999 !important;
                    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif !important;
                }
                .${this.namespace}-fallback-button {
                    width: 60px !important;
                    height: 60px !important;
                    border-radius: 50% !important;
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
                    color: white !important;
                    border: none !important;
                    cursor: pointer !important;
                    font-size: 24px !important;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;
                    transition: all 0.3s ease !important;
                    display: flex !important;
                    align-items: center !important;
                    justify-content: center !important;
                    outline: none !important;
                }
                .${this.namespace}-fallback-button:hover {
                    transform: scale(1.05) !important;
                    box-shadow: 0 6px 20px rgba(0,0,0,0.2) !important;
                }
                .${this.namespace}-fallback-window {
                    position: absolute !important;
                    bottom: 80px !important;
                    right: 0 !important;
                    width: 350px !important;
                    max-width: calc(100vw - 40px) !important;
                    height: 500px !important;
                    max-height: calc(100vh - 120px) !important;
                    background: white !important;
                    border-radius: 12px !important;
                    box-shadow: 0 8px 32px rgba(0,0,0,0.12) !important;
                    display: none !important;
                    flex-direction: column !important;
                    overflow: hidden !important;
                    border: 1px solid #e1e5e9 !important;
                }
                .${this.namespace}-fallback-window.active {
                    display: flex !important;
                }
                .${this.namespace}-fallback-header {
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
                    color: white !important;
                    padding: 16px 20px !important;
                    display: flex !important;
                    align-items: center !important;
                    justify-content: space-between !important;
                }
                .${this.namespace}-fallback-title {
                    font-size: 16px !important;
                    font-weight: 600 !important;
                    margin: 0 !important;
                }
                .${this.namespace}-fallback-close {
                    background: none !important;
                    border: none !important;
                    color: white !important;
                    cursor: pointer !important;
                    font-size: 18px !important;
                    padding: 4px !important;
                }
                .${this.namespace}-fallback-content {
                    flex: 1 !important;
                    padding: 24px !important;
                    display: flex !important;
                    flex-direction: column !important;
                    align-items: center !important;
                    justify-content: center !important;
                    text-align: center !important;
                    color: #333 !important;
                }
                .${this.namespace}-fallback-icon {
                    font-size: 48px !important;
                    margin-bottom: 16px !important;
                }
                .${this.namespace}-fallback-message {
                    font-size: 18px !important;
                    font-weight: 600 !important;
                    margin-bottom: 8px !important;
                    color: #2d3748 !important;
                }
                .${this.namespace}-fallback-description {
                    font-size: 14px !important;
                    color: #718096 !important;
                    line-height: 1.5 !important;
                    margin-bottom: 20px !important;
                }
                .${this.namespace}-fallback-retry {
                    background: #667eea !important;
                    color: white !important;
                    border: none !important;
                    padding: 10px 20px !important;
                    border-radius: 6px !important;
                    font-size: 14px !important;
                    cursor: pointer !important;
                    margin-bottom: 16px !important;
                }
                .${this.namespace}-fallback-contact {
                    background: #f7fafc !important;
                    border-radius: 8px !important;
                    padding: 16px !important;
                    width: 100% !important;
                    font-size: 13px !important;
                }
                .${this.namespace}-fallback-contact-title {
                    font-weight: 600 !important;
                    margin-bottom: 8px !important;
                }
                .${this.namespace}-fallback-contact a {
                    color: #667eea !important;
                    text-decoration: none !important;
                }
                .${this.namespace}-button:hover {
                    transform: scale(1.05) !important;
                }
                .${this.namespace}-window {
                    position: absolute !important;
                    bottom: 70px !important;
                    right: 0 !important;
                    width: 380px !important;
                    height: 600px !important;
                    background: white !important;
                    border-radius: 12px !important;
                    box-shadow: 0 8px 30px rgba(0,0,0,0.12) !important;
                    display: none !important;
                    flex-direction: column !important;
                }
                .${this.namespace}-window.active {
                    display: flex !important;
                }
            `;

            const style = document.createElement('style');
            style.id = `${this.namespace}-fallback-css`;
            style.textContent = fallbackCSS;
            document.head.appendChild(style);
        }

        // Fallback HTML template
        getFallbackTemplate() {
            return `
                <div class="${this.namespace}-fallback-container" id="${this.namespace}-fallback-container">
                    <button class="${this.namespace}-fallback-button" id="${this.namespace}-fallback-button" 
                            aria-label="Open chat with Reborn Clinics" title="Chat with our medical assistant">
                        🤖
                    </button>
                    <div class="${this.namespace}-fallback-window" id="${this.namespace}-fallback-window" 
                         role="dialog" aria-labelledby="${this.namespace}-fallback-title" aria-hidden="true">
                        <div class="${this.namespace}-fallback-header">
                            <h3 class="${this.namespace}-fallback-title" id="${this.namespace}-fallback-title">
                                🏥 Reborn Clinics
                            </h3>
                            <button class="${this.namespace}-fallback-close" id="${this.namespace}-fallback-close" 
                                    aria-label="Close chat" title="Close">✕</button>
                        </div>
                        <div class="${this.namespace}-fallback-content">
                            <div class="${this.namespace}-fallback-icon">⚠️</div>
                            <div class="${this.namespace}-fallback-message">Chat Temporarily Unavailable</div>
                            <div class="${this.namespace}-fallback-description">
                                Our AI assistant is currently loading. Please try refreshing the page or contact us directly.
                            </div>
                            <button class="${this.namespace}-fallback-retry" id="${this.namespace}-fallback-retry">
                                🔄 Try Again
                            </button>
                            <div class="${this.namespace}-fallback-contact">
                                <div class="${this.namespace}-fallback-contact-title">📞 Contact Us Directly</div>
                                <div class="${this.namespace}-fallback-contact-info">
                                    <strong>Phone:</strong> <a href="tel:+919970702000">+91 9970702000</a><br>
                                    <strong>Email:</strong> <a href="mailto:info@rebornclinics.com">info@rebornclinics.com</a><br>
                                    <strong>Locations:</strong> Pune (Kothrud & Warje)
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }
    }

    /**
     * SaaS Widget Initializer
     */
    class SaaSWidgetInitializer {
        constructor(config) {
            this.config = config;
            this.loader = new SaaSResourceLoader(config);
            this.clientConfig = null;
            this.isInitialized = false;

            this.init();
        }

        async init() {
            try {
                console.log(`🚀 Initializing Reborn Chatbot Widget v${this.config.VERSION}`);
                console.log(`📋 Client ID: ${this.config.CLIENT_ID}`);

                // Wait for DOM
                await this.waitForDOM();

                // Load client configuration first
                await this.loadClientConfig();

                // Load resources in parallel
                await this.loadResources();

                // Initialize widget
                await this.initializeWidget();

                this.isInitialized = true;
                console.log('✅ Reborn Chatbot Widget initialized successfully');

                // Send analytics
                this.sendAnalytics('widget_loaded');

            } catch (error) {
                console.error('❌ Widget initialization failed:', error);
                this.initializeFallback();
            }
        }

        async waitForDOM() {
            return new Promise((resolve) => {
                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', resolve);
                } else {
                    resolve();
                }
            });
        }

        async loadClientConfig() {
            try {
                const configUrl = `${this.config.BASE_URL}${this.config.API.CONFIG}/${this.config.CLIENT_ID}`;

                const response = await fetch(configUrl, {
                    method: 'GET',
                    headers: {
                        'X-Widget-Version': this.config.VERSION,
                        'X-Client-ID': this.config.CLIENT_ID
                    }
                });

                if (!response.ok) {
                    throw new Error(`Config load failed: ${response.status}`);
                }

                this.clientConfig = await response.json();
                console.log('📋 Client configuration loaded');

                // Merge with global config
                Object.assign(this.config, this.clientConfig.widget_config || {});

            } catch (error) {
                console.warn('⚠️ Using default configuration:', error);
                this.clientConfig = { status: 'fallback' };
            }
        }

        async loadResources() {
            console.log('📦 Loading widget resources...');

            // Load CSS files first (for visual stability)
            await Promise.all([
                this.loader.loadCSS(this.config.FILES.CORE_CSS),
                this.loader.loadCSS(this.config.FILES.WIDGET_CSS)
            ]);

            // Load HTML template
            const template = await this.loader.loadTemplate(this.config.FILES.TEMPLATES);
            this.injectHTML(template);

            // Load JavaScript modules
            await Promise.all([
                this.loader.loadJS(this.config.FILES.CORE_JS),
                this.loader.loadJS(this.config.FILES.WIDGET_JS)
            ]);
        }

        injectHTML(html) {
            // Create container with namespace
            const container = document.createElement('div');
            container.innerHTML = html;

            // Add namespace to all elements
            const elements = container.querySelectorAll('*');
            elements.forEach(el => {
                if (el.className) {
                    el.className = el.className.replace(/\brcb-/g, `${this.config.NAMESPACE}-`);
                }
                if (el.id) {
                    el.id = el.id.replace(/\brcb-/g, `${this.config.NAMESPACE}-`);
                }
            });

            document.body.appendChild(container.firstElementChild);
        }

        async initializeWidget() {
            // Wait for widget classes to be available
            let attempts = 0;
            while ((!window.RebornChatbotCore || !window.RebornChatbot) && attempts < 50) {
                await new Promise(resolve => setTimeout(resolve, 100));
                attempts++;
            }

            if (!window.RebornChatbotCore) {
                throw new Error('Widget core not loaded');
            }

            if (!window.RebornChatbot) {
                throw new Error('Widget API not loaded');
            }

            // Initialize the main widget with UI extensions
            const widgetConfig = {
                ...this.config,
                clientConfig: this.clientConfig,
                namespace: this.config.NAMESPACE,
                apiBase: this.config.BASE_URL,
                endpoints: {
                    chat: `${this.config.BASE_URL}${this.config.API.CHAT}`,
                    appointment: `${this.config.BASE_URL}${this.config.API.APPOINTMENT}`,
                    analytics: `${this.config.BASE_URL}${this.config.API.ANALYTICS}`
                }
            };

            // Widget is already initialized by core.js, just store reference
            window.RebornChatbotInstance = window.RebornChatbot;

            // Apply any additional configuration
            if (window.RebornChatbotCore && window.RebornChatbotCore.updateConfig) {
                window.RebornChatbotCore.updateConfig(widgetConfig);
            }
        }

        initializeFallback() {
            console.log('🔄 Initializing fallback widget...');

            // Load fallback CSS
            this.loader.loadFallbackCSS();

            // Inject fallback HTML
            const fallbackHTML = this.loader.getFallbackTemplate();
            this.injectHTML(fallbackHTML);

            // Load fallback JavaScript functionality
            this.loadFallbackJS();

            this.sendAnalytics('widget_fallback');
        }

        loadFallbackJS() {
            // Try to load external fallback JS file first
            const fallbackScript = document.createElement('script');
            fallbackScript.src = `${this.config.BASE_URL}/fallbacks/fallback.js?v=${this.config.VERSION}`;
            fallbackScript.async = true;

            fallbackScript.onerror = () => {
                // If external file fails, use inline fallback
                this.initializeInlineFallback();
            };

            document.head.appendChild(fallbackScript);
        }

        initializeInlineFallback() {
            // Basic inline functionality as backup
            setTimeout(() => {
                const button = document.getElementById(`${this.config.NAMESPACE}-fallback-button`);
                const window = document.getElementById(`${this.config.NAMESPACE}-fallback-window`);
                const closeBtn = document.getElementById(`${this.config.NAMESPACE}-fallback-close`);
                const retryBtn = document.getElementById(`${this.config.NAMESPACE}-fallback-retry`);

                if (button && window) {
                    let isOpen = false;

                    const toggleWindow = () => {
                        isOpen = !isOpen;
                        window.classList.toggle('active', isOpen);
                        window.setAttribute('aria-hidden', !isOpen);
                    };

                    button.addEventListener('click', toggleWindow);

                    if (closeBtn) {
                        closeBtn.addEventListener('click', () => {
                            isOpen = false;
                            window.classList.remove('active');
                            window.setAttribute('aria-hidden', 'true');
                        });
                    }

                    if (retryBtn) {
                        retryBtn.addEventListener('click', () => {
                            window.location.reload();
                        });
                    }
                }
            }, 100);
        }

        sendAnalytics(event, data = {}) {
            try {
                const analyticsData = {
                    event: event,
                    client_id: this.config.CLIENT_ID,
                    version: this.config.VERSION,
                    timestamp: new Date().toISOString(),
                    url: window.location.href,
                    user_agent: navigator.userAgent,
                    ...data
                };

                // Use sendBeacon for reliability
                if (navigator.sendBeacon) {
                    const analyticsUrl = `${this.config.BASE_URL}${this.config.API.ANALYTICS}`;
                    navigator.sendBeacon(analyticsUrl, JSON.stringify(analyticsData));
                }
            } catch (error) {
                console.warn('Analytics failed:', error);
            }
        }
    }

    // Auto-initialize
    new SaaSWidgetInitializer(SAAS_CONFIG);

    // Expose public API
    window.RebornChatbot = {
        version: SAAS_CONFIG.VERSION,
        clientId: SAAS_CONFIG.CLIENT_ID,
        config: SAAS_CONFIG,

        // Public methods for client customization
        open: function () {
            if (window.RebornChatbotInstance) {
                window.RebornChatbotInstance.open();
            }
        },

        close: function () {
            if (window.RebornChatbotInstance) {
                window.RebornChatbotInstance.close();
            }
        },

        toggle: function () {
            if (window.RebornChatbotInstance) {
                window.RebornChatbotInstance.toggle();
            }
        }
    };

})();