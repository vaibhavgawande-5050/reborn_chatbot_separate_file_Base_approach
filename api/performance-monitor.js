/**
 * Performance Monitor for Reborn Chatbot Widget
 * Tracks and reports performance metrics for optimization
 */

class WidgetPerformanceMonitor {
    constructor(widgetInstance) {
        this.widget = widgetInstance;
        this.metrics = {
            loadTime: 0,
            initTime: 0,
            firstInteraction: 0,
            memoryUsage: [],
            apiResponseTimes: [],
            errorCount: 0,
            userInteractions: 0,
            sessionDuration: 0,
            renderTimes: []
        };

        this.startTime = performance.now();
        this.sessionStart = Date.now();
        this.observers = [];

        this.init();
    }

    init() {
        this.setupPerformanceObservers();
        this.trackMemoryUsage();
        this.trackUserInteractions();
        this.trackNetworkRequests();
        this.setupErrorTracking();

        // Mark initialization complete
        this.metrics.initTime = performance.now() - this.startTime;
        this.log('Performance monitoring initialized');
    }

    setupPerformanceObservers() {
        // Performance Observer for navigation timing
        if ('PerformanceObserver' in window) {
            try {
                // Observe navigation entries
                const navObserver = new PerformanceObserver((list) => {
                    const entries = list.getEntries();
                    entries.forEach(entry => {
                        if (entry.entryType === 'navigation') {
                            this.metrics.loadTime = entry.loadEventEnd - entry.fetchStart;
                        }
                    });
                });
                navObserver.observe({ entryTypes: ['navigation'] });
                this.observers.push(navObserver);

                // Observe resource timing
                const resourceObserver = new PerformanceObserver((list) => {
                    const entries = list.getEntries();
                    entries.forEach(entry => {
                        if (entry.name.includes('bot.js') || entry.name.includes('chatbot')) {
                            this.metrics.renderTimes.push({
                                name: entry.name,
                                duration: entry.duration,
                                timestamp: entry.startTime
                            });
                        }
                    });
                });
                resourceObserver.observe({ entryTypes: ['resource'] });
                this.observers.push(resourceObserver);

                // Observe paint timing
                const paintObserver = new PerformanceObserver((list) => {
                    const entries = list.getEntries();
                    entries.forEach(entry => {
                        this.metrics[entry.name.replace('-', '_')] = entry.startTime;
                    });
                });
                paintObserver.observe({ entryTypes: ['paint'] });
                this.observers.push(paintObserver);

            } catch (error) {
                this.log('Performance Observer setup failed:', error);
            }
        }
    }

    trackMemoryUsage() {
        if ('memory' in performance) {
            const trackMemory = () => {
                const memory = performance.memory;
                this.metrics.memoryUsage.push({
                    used: memory.usedJSHeapSize,
                    total: memory.totalJSHeapSize,
                    limit: memory.jsHeapSizeLimit,
                    timestamp: Date.now()
                });

                // Keep only last 100 measurements
                if (this.metrics.memoryUsage.length > 100) {
                    this.metrics.memoryUsage = this.metrics.memoryUsage.slice(-100);
                }
            };

            // Track memory every 30 seconds
            trackMemory();
            this.memoryInterval = setInterval(trackMemory, 30000);
        }
    }

    trackUserInteractions() {
        const interactionEvents = ['click', 'keydown', 'touchstart', 'scroll'];

        interactionEvents.forEach(eventType => {
            document.addEventListener(eventType, (event) => {
                // Only track interactions with widget elements
                if (event.target.closest('.reborn-chatbot-widget')) {
                    this.metrics.userInteractions++;

                    // Track first interaction time
                    if (this.metrics.firstInteraction === 0) {
                        this.metrics.firstInteraction = performance.now() - this.startTime;
                    }
                }
            }, { passive: true });
        });
    }

    trackNetworkRequests() {
        // Intercept fetch requests
        const originalFetch = window.fetch;
        window.fetch = async (...args) => {
            const startTime = performance.now();

            try {
                const response = await originalFetch(...args);
                const endTime = performance.now();
                const duration = endTime - startTime;

                // Track API response times for widget requests
                const url = args[0];
                if (typeof url === 'string' && (url.includes('chatbot') || url.includes('appointment'))) {
                    this.metrics.apiResponseTimes.push({
                        url: url,
                        duration: duration,
                        status: response.status,
                        timestamp: Date.now()
                    });

                    // Keep only last 50 API calls
                    if (this.metrics.apiResponseTimes.length > 50) {
                        this.metrics.apiResponseTimes = this.metrics.apiResponseTimes.slice(-50);
                    }
                }

                return response;
            } catch (error) {
                const endTime = performance.now();
                const duration = endTime - startTime;

                this.metrics.apiResponseTimes.push({
                    url: args[0],
                    duration: duration,
                    status: 'error',
                    error: error.message,
                    timestamp: Date.now()
                });

                throw error;
            }
        };
    }

    setupErrorTracking() {
        // Track JavaScript errors
        window.addEventListener('error', (event) => {
            if (event.filename && event.filename.includes('bot.js')) {
                this.metrics.errorCount++;
                this.reportError({
                    type: 'javascript',
                    message: event.message,
                    filename: event.filename,
                    lineno: event.lineno,
                    colno: event.colno,
                    stack: event.error?.stack
                });
            }
        });

        // Track unhandled promise rejections
        window.addEventListener('unhandledrejection', (event) => {
            this.metrics.errorCount++;
            this.reportError({
                type: 'promise',
                message: event.reason?.message || 'Unhandled promise rejection',
                stack: event.reason?.stack
            });
        });
    }

    // Core Web Vitals measurement
    measureCoreWebVitals() {
        return new Promise((resolve) => {
            const vitals = {};

            // Largest Contentful Paint (LCP)
            if ('PerformanceObserver' in window) {
                try {
                    const lcpObserver = new PerformanceObserver((list) => {
                        const entries = list.getEntries();
                        const lastEntry = entries[entries.length - 1];
                        vitals.lcp = lastEntry.startTime;
                    });
                    lcpObserver.observe({ entryTypes: ['largest-contentful-paint'] });

                    // First Input Delay (FID)
                    const fidObserver = new PerformanceObserver((list) => {
                        const entries = list.getEntries();
                        entries.forEach(entry => {
                            vitals.fid = entry.processingStart - entry.startTime;
                        });
                    });
                    fidObserver.observe({ entryTypes: ['first-input'] });

                    // Cumulative Layout Shift (CLS)
                    let clsValue = 0;
                    const clsObserver = new PerformanceObserver((list) => {
                        const entries = list.getEntries();
                        entries.forEach(entry => {
                            if (!entry.hadRecentInput) {
                                clsValue += entry.value;
                            }
                        });
                        vitals.cls = clsValue;
                    });
                    clsObserver.observe({ entryTypes: ['layout-shift'] });

                    // Resolve after a delay to collect metrics
                    setTimeout(() => {
                        resolve(vitals);
                    }, 5000);

                } catch (error) {
                    this.log('Core Web Vitals measurement failed:', error);
                    resolve({});
                }
            } else {
                resolve({});
            }
        });
    }

    // Widget-specific performance metrics
    measureWidgetPerformance() {
        const widgetElement = document.querySelector('.reborn-chatbot-widget');
        if (!widgetElement) return {};

        const rect = widgetElement.getBoundingClientRect();
        const computedStyle = window.getComputedStyle(widgetElement);

        return {
            renderTime: this.measureRenderTime(widgetElement),
            layoutTime: this.measureLayoutTime(widgetElement),
            paintTime: this.measurePaintTime(widgetElement),
            elementCount: widgetElement.querySelectorAll('*').length,
            cssRules: this.countCSSRules(),
            dimensions: {
                width: rect.width,
                height: rect.height
            },
            visibility: computedStyle.visibility,
            display: computedStyle.display
        };
    }

    measureRenderTime(element) {
        const startTime = performance.now();

        // Force a reflow
        element.offsetHeight;

        return performance.now() - startTime;
    }

    measureLayoutTime(element) {
        const startTime = performance.now();

        // Force layout calculation
        element.getBoundingClientRect();

        return performance.now() - startTime;
    }

    measurePaintTime(element) {
        return new Promise((resolve) => {
            requestAnimationFrame(() => {
                const startTime = performance.now();
                requestAnimationFrame(() => {
                    resolve(performance.now() - startTime);
                });
            });
        });
    }

    countCSSRules() {
        let ruleCount = 0;

        try {
            for (let i = 0; i < document.styleSheets.length; i++) {
                const sheet = document.styleSheets[i];
                if (sheet.href && sheet.href.includes('bot')) {
                    ruleCount += sheet.cssRules ? sheet.cssRules.length : 0;
                }
            }
        } catch (error) {
            // CORS restrictions may prevent access
            this.log('CSS rule counting failed:', error);
        }

        return ruleCount;
    }

    // Generate performance report
    generateReport() {
        this.metrics.sessionDuration = Date.now() - this.sessionStart;

        const report = {
            timestamp: new Date().toISOString(),
            sessionId: this.widget?.state?.sessionId || 'unknown',
            clientId: this.widget?.config?.clientId || 'unknown',
            userAgent: navigator.userAgent,
            viewport: {
                width: window.innerWidth,
                height: window.innerHeight
            },
            connection: this.getConnectionInfo(),
            metrics: { ...this.metrics },
            summary: this.generateSummary()
        };

        return report;
    }

    generateSummary() {
        const avgApiTime = this.metrics.apiResponseTimes.length > 0
            ? this.metrics.apiResponseTimes.reduce((sum, req) => sum + req.duration, 0) / this.metrics.apiResponseTimes.length
            : 0;

        const currentMemory = this.metrics.memoryUsage.length > 0
            ? this.metrics.memoryUsage[this.metrics.memoryUsage.length - 1]
            : null;

        return {
            performance_grade: this.calculatePerformanceGrade(),
            load_time_ms: Math.round(this.metrics.loadTime),
            init_time_ms: Math.round(this.metrics.initTime),
            first_interaction_ms: Math.round(this.metrics.firstInteraction),
            avg_api_response_ms: Math.round(avgApiTime),
            memory_usage_mb: currentMemory ? Math.round(currentMemory.used / 1024 / 1024) : 0,
            error_rate: this.metrics.userInteractions > 0
                ? (this.metrics.errorCount / this.metrics.userInteractions * 100).toFixed(2) + '%'
                : '0%',
            session_duration_min: Math.round(this.metrics.sessionDuration / 60000),
            total_interactions: this.metrics.userInteractions
        };
    }

    calculatePerformanceGrade() {
        let score = 100;

        // Deduct points for slow load time
        if (this.metrics.loadTime > 3000) score -= 20;
        else if (this.metrics.loadTime > 2000) score -= 10;

        // Deduct points for slow initialization
        if (this.metrics.initTime > 1000) score -= 15;
        else if (this.metrics.initTime > 500) score -= 5;

        // Deduct points for errors
        score -= this.metrics.errorCount * 5;

        // Deduct points for high memory usage
        const currentMemory = this.metrics.memoryUsage.length > 0
            ? this.metrics.memoryUsage[this.metrics.memoryUsage.length - 1]
            : null;

        if (currentMemory && currentMemory.used > 50 * 1024 * 1024) { // 50MB
            score -= 20;
        } else if (currentMemory && currentMemory.used > 20 * 1024 * 1024) { // 20MB
            score -= 10;
        }

        // Grade based on score
        if (score >= 90) return 'A';
        if (score >= 80) return 'B';
        if (score >= 70) return 'C';
        if (score >= 60) return 'D';
        return 'F';
    }

    getConnectionInfo() {
        if ('connection' in navigator) {
            const conn = navigator.connection;
            return {
                effectiveType: conn.effectiveType,
                downlink: conn.downlink,
                rtt: conn.rtt,
                saveData: conn.saveData
            };
        }
        return null;
    }

    // Send performance data to analytics endpoint
    async sendReport(endpoint) {
        if (!endpoint) return;

        try {
            const report = this.generateReport();

            // Use sendBeacon for reliability
            if (navigator.sendBeacon) {
                const success = navigator.sendBeacon(
                    endpoint,
                    JSON.stringify(report)
                );

                if (success) {
                    this.log('Performance report sent successfully');
                } else {
                    throw new Error('sendBeacon failed');
                }
            } else {
                // Fallback to fetch
                await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(report),
                    keepalive: true
                });

                this.log('Performance report sent via fetch');
            }
        } catch (error) {
            this.log('Failed to send performance report:', error);
        }
    }

    reportError(errorData) {
        const errorReport = {
            timestamp: new Date().toISOString(),
            sessionId: this.widget?.state?.sessionId || 'unknown',
            clientId: this.widget?.config?.clientId || 'unknown',
            userAgent: navigator.userAgent,
            url: window.location.href,
            error: errorData,
            context: {
                widgetOpen: this.widget?.isOpen || false,
                verified: this.widget?.state?.isVerified || false,
                messageCount: this.widget?.state?.messageCount || 0
            }
        };

        // Send error report immediately
        if (this.widget?.config?.errorReportingEndpoint) {
            this.sendErrorReport(errorReport);
        }

        this.log('Error reported:', errorReport);
    }

    async sendErrorReport(errorReport) {
        try {
            const endpoint = this.widget.config.errorReportingEndpoint;

            if (navigator.sendBeacon) {
                navigator.sendBeacon(endpoint, JSON.stringify(errorReport));
            } else {
                fetch(endpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(errorReport),
                    keepalive: true
                }).catch(() => {
                    // Ignore fetch failures for error reporting
                });
            }
        } catch (error) {
            this.log('Failed to send error report:', error);
        }
    }

    // Cleanup and final report
    destroy() {
        // Clear intervals
        if (this.memoryInterval) {
            clearInterval(this.memoryInterval);
        }

        // Disconnect observers
        this.observers.forEach(observer => {
            try {
                observer.disconnect();
            } catch (error) {
                this.log('Failed to disconnect observer:', error);
            }
        });

        // Send final performance report
        if (this.widget?.config?.performanceEndpoint) {
            this.sendReport(this.widget.config.performanceEndpoint);
        }

        this.log('Performance monitor destroyed');
    }

    log(...args) {
        if (this.widget?.config?.debugMode) {
            console.log('[PerformanceMonitor]', ...args);
        }
    }
}

// Export for use in main widget
if (typeof module !== 'undefined' && module.exports) {
    module.exports = WidgetPerformanceMonitor;
} else if (typeof window !== 'undefined') {
    window.WidgetPerformanceMonitor = WidgetPerformanceMonitor;
}