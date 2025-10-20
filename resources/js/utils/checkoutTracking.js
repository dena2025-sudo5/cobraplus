/**
 * Checkout Tracking Helper
 * 
 * Tracks user events during checkout flow for analytics and conversion optimization.
 * Uses fire-and-forget approach to avoid blocking user experience.
 */

class CheckoutTracker {
    constructor() {
        this.sessionId = this.generateSessionId();
        this.planId = null;
        this.userId = null;
        this.teamId = null;
        this.endpoint = '/api/checkout/track';
        this.isEnabled = true;
        
        // Auto-detect abandonment
        this.abandonmentTimer = null;
        this.resetAbandonmentTimer();
    }
    
    /**
     * Generate unique session ID
     */
    generateSessionId() {
        const stored = sessionStorage.getItem('checkout_session_id');
        if (stored) return stored;
        
        const sessionId = 'ck_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        sessionStorage.setItem('checkout_session_id', sessionId);
        return sessionId;
    }
    
    /**
     * Initialize tracker with context
     */
    init(context = {}) {
        this.planId = context.planId;
        this.userId = context.userId;
        this.teamId = context.teamId;
        
        // Track initial page view
        this.track('checkout_view');
        
        // Listen for page unload for abandonment detection
        window.addEventListener('beforeunload', () => this.handleAbandonmentIfNeeded());
    }
    
    /**
     * Track an event
     */
    track(step, options = {}) {
        if (!this.isEnabled) return;
        
        const eventData = {
            session_id: this.sessionId,
            step: step,
            plan_id: this.planId,
            user_id: this.userId,
            team_id: this.teamId,
            payment_method: options.paymentMethod,
            status: options.status,
            error_code: options.errorCode,
            metadata: this.sanitizeMetadata(options.metadata || {})
        };
        
        // Reset abandonment timer on user activity
        this.resetAbandonmentTimer();
        
        // Send event (fire-and-forget)
        this.sendEvent(eventData);
        
        console.log('📊 Checkout Tracking:', step, eventData);
    }
    
    /**
     * Send event to backend (non-blocking)
     */
    async sendEvent(eventData) {
        try {
            // Use sendBeacon for reliable delivery even on page unload
            if (navigator.sendBeacon && typeof navigator.sendBeacon === 'function') {
                const blob = new Blob([JSON.stringify(eventData)], { type: 'application/json' });
                navigator.sendBeacon(this.endpoint, blob);
                return;
            }
            
            // Fallback to fetch with minimal timeout
            await fetch(this.endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify(eventData),
                keepalive: true,
                signal: AbortSignal.timeout(2000) // 2s timeout
            });
            
        } catch (error) {
            // Silent fail to avoid disrupting user experience
            console.warn('Tracking failed (non-critical):', error.message);
        }
    }
    
    /**
     * Remove PII from metadata
     */
    sanitizeMetadata(metadata) {
        const sanitized = {};
        const blockedKeys = ['password', 'token', 'secret', 'key', 'email', 'phone', 'cpf', 'cnpj', 'card', 'number'];
        
        for (const [key, value] of Object.entries(metadata)) {
            const keyLower = key.toLowerCase();
            if (!blockedKeys.some(blocked => keyLower.includes(blocked))) {
                sanitized[key] = value;
            }
        }
        
        return sanitized;
    }
    
    /**
     * Reset abandonment detection timer
     */
    resetAbandonmentTimer() {
        if (this.abandonmentTimer) {
            clearTimeout(this.abandonmentTimer);
        }
        
        // Track abandonment after 10 minutes of inactivity
        this.abandonmentTimer = setTimeout(() => {
            this.track('abandoned', { 
                metadata: { reason: 'timeout', duration_minutes: 10 }
            });
        }, 10 * 60 * 1000);
    }
    
    /**
     * Handle potential abandonment on page unload
     */
    handleAbandonmentIfNeeded() {
        const lastStep = sessionStorage.getItem('checkout_last_step');
        if (lastStep && !['payment_approved', 'payment_failed'].includes(lastStep)) {
            this.track('abandoned', { 
                metadata: { reason: 'page_unload', last_step: lastStep }
            });
        }
    }
    
    /**
     * Convenience methods for common events
     */
    trackMethodSelect(method) {
        this.track('method_select', { paymentMethod: method });
        sessionStorage.setItem('checkout_last_step', 'method_select');
    }
    
    trackPixGenerated() {
        this.track('pix_qr_generated', { paymentMethod: 'pix' });
        sessionStorage.setItem('checkout_last_step', 'pix_qr_generated');
    }
    
    trackPaymentInitiated(method, status = 'pending') {
        this.track('payment_initiated', { paymentMethod: method, status });
        sessionStorage.setItem('checkout_last_step', 'payment_initiated');
    }
    
    trackPaymentApproved(method) {
        this.track('payment_approved', { paymentMethod: method, status: 'approved' });
        sessionStorage.setItem('checkout_last_step', 'payment_approved');
        this.cleanupSession();
    }
    
    trackPaymentFailed(method, errorCode) {
        this.track('payment_failed', { 
            paymentMethod: method, 
            status: 'rejected', 
            errorCode 
        });
        sessionStorage.setItem('checkout_last_step', 'payment_failed');
    }
    
    /**
     * Clean up session data on completion
     */
    cleanupSession() {
        sessionStorage.removeItem('checkout_session_id');
        sessionStorage.removeItem('checkout_last_step');
        if (this.abandonmentTimer) {
            clearTimeout(this.abandonmentTimer);
        }
    }
    
    /**
     * Disable tracking (for testing or privacy)
     */
    disable() {
        this.isEnabled = false;
    }
}

// Export singleton instance
export default new CheckoutTracker();