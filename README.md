# Reborn Chatbot Widget - SaaS Version 2.0

A professional, modular, and SaaS-ready chatbot widget for Reborn Skin & Hair Clinics with complete functionality, security features, and responsive design.

## 🚀 Features

### ✅ **Complete Functionality**
- **AI-powered medical assistant** with contextual responses
- **Lead capture system** with real-time validation
- **Appointment booking** with date/time validation
- **Security verification** using Cloudflare Turnstile + mobile fallback
- **Real-time messaging** with typing indicators
- **Quick action buttons** for common queries
- **Location maps** and clinic information
- **Call-to-action** buttons with phone integration

### 🎨 **Professional Design**
- **Dark theme** matching the original backup.index.html design
- **Responsive layout** optimized for mobile, tablet, and desktop
- **Smooth animations** and transitions
- **Accessibility compliant** with ARIA labels and keyboard navigation
- **Loading states** and error handling
- **Professional gradients** and modern UI elements

### 🔧 **SaaS Architecture**
- **Modular file structure** for easy maintenance
- **Namespaced CSS** (rcb-*) to prevent conflicts
- **Client-specific configuration** via URL parameters
- **Analytics tracking** for usage insights
- **Error logging** and debugging capabilities
- **Rate limiting** and bot protection

### 🛡️ **Security Features**
- **Cloudflare Turnstile** verification
- **Mobile fallback** verification for compatibility
- **Input validation** and sanitization
- **Rate limiting** to prevent abuse
- **Session management** with unique IDs
- **CSRF protection** and secure API calls

## 📁 File Structure

```
├── embed.js                 # Main embed script (SaaS loader)
├── assets/v2/
│   ├── core.css            # Core widget styles
│   ├── widget.css          # UI component styles  
│   ├── core.js             # Core functionality
│   ├── widget.js           # UI extensions
│   └── templates.html      # HTML templates
├── backup.index.html       # Original monolithic version
├── test.html              # Test page
└── README.md              # This documentation
```

## 🚀 Quick Start

### 1. **Basic Integration**
Add this single line to any website:

```html
<script src="https://widget.rebornclinics.com/embed.js?client=CLIENT_ID"></script>
```

### 2. **Custom Configuration**
```html
<script src="https://widget.rebornclinics.com/embed.js?client=demo&autoOpen=true&theme=dark"></script>
```

### 3. **Programmatic Control**
```javascript
// Open widget
window.RebornChatbot.open();

// Close widget  
window.RebornChatbot.close();

// Toggle widget
window.RebornChatbot.toggle();
```

## 🔧 Configuration Options

### URL Parameters
- `client` - Client ID for configuration (required)
- `autoOpen` - Auto-open widget on page load
- `theme` - Widget theme (light/dark)
- `position` - Widget position (bottom-right, bottom-left, etc.)

### API Endpoints
The widget expects these API endpoints:
- `GET /api/v2/config/{client_id}` - Client configuration
- `POST /api/v2/chat` - Chat messages
- `POST /api/v2/appointment` - Appointment booking
- `POST /api/v2/analytics` - Analytics tracking

## 🎨 Design System

### Color Palette
```css
--rcb-primary-color: #e74c3c;      /* Red primary */
--rcb-secondary-color: #3498db;     /* Blue secondary */
--rcb-background-dark: #121212;     /* Dark background */
--rcb-background-light: #1e1e1e;    /* Light dark background */
--rcb-text-white: #ffffff;          /* White text */
--rcb-text-light: #cccccc;          /* Light gray text */
--rcb-success-color: #27ae60;       /* Green success */
--rcb-error-color: #e74c3c;         /* Red error */
--rcb-warning-color: #f39c12;       /* Orange warning */
```

### Typography
- **Font Family**: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif
- **Base Font Size**: 0.95rem
- **Line Height**: 1.5
- **Font Weights**: 400 (normal), 600 (semibold), 700 (bold)

### Spacing
- **Base Unit**: 8px
- **Small**: 4px, 8px, 12px
- **Medium**: 16px, 20px, 24px  
- **Large**: 32px, 40px, 48px

## 📱 Responsive Breakpoints

```css
/* Desktop */
@media screen and (min-width: 1025px) { /* Default styles */ }

/* Tablet */
@media screen and (max-width: 1024px) { /* Tablet optimizations */ }

/* Mobile */
@media screen and (max-width: 768px) { /* Mobile optimizations */ }

/* Small Mobile */
@media screen and (max-width: 480px) { /* Small mobile optimizations */ }

/* Extra Small */
@media screen and (max-width: 360px) { /* Extra small optimizations */ }
```

## 🔒 Security Implementation

### Turnstile Integration
```javascript
// Turnstile callbacks
window.rcbTurnstileCallback = (token) => {
    // Handle successful verification
};

window.rcbTurnstileError = (error) => {
    // Handle verification errors
};

window.rcbTurnstileTimeout = () => {
    // Handle verification timeout
};
```

### Mobile Fallback
When Turnstile fails on mobile devices, the widget automatically shows a mobile-friendly verification option.

### Input Validation
- **Name**: 2+ characters, letters and spaces only
- **Mobile**: Indian mobile format (10 digits, starts with 6-9)
- **Email**: Standard email validation
- **Date**: Future dates only, max 30 days ahead

## 📊 Analytics & Tracking

### Tracked Events
- `widget_loaded` - Widget initialization
- `button_clicked` - Chat button clicked
- `message_sent` - User message sent
- `message_received` - Bot response received
- `lead_captured` - User details submitted
- `appointment_booked` - Appointment scheduled
- `error_occurred` - Error events

### Analytics Data
```javascript
{
    event: 'message_sent',
    client_id: 'demo',
    session_id: 'sess_123456789',
    version: '2.0.0',
    timestamp: '2024-01-01T12:00:00Z',
    url: 'https://example.com',
    user_agent: 'Mozilla/5.0...',
    interactions: {
        mouse_movements: 150,
        key_presses: 25,
        clicks: 5
    }
}
```

## 🛠️ Development

### Local Testing
1. Open `test.html` in a web browser
2. The widget will load with demo configuration
3. Test all functionality including forms and verification

### Customization
1. **Styling**: Modify `assets/v2/core.css` and `assets/v2/widget.css`
2. **Functionality**: Extend `assets/v2/core.js` and `assets/v2/widget.js`
3. **Templates**: Update `assets/v2/templates.html`
4. **Configuration**: Modify `embed.js` for SaaS settings

### Building for Production
1. Minify CSS and JavaScript files
2. Set up CDN for static assets
3. Configure API endpoints
4. Set up client configuration system
5. Enable analytics tracking

## 🔧 API Integration

### Chat API Request
```javascript
POST /api/v2/chat
{
    "message": "I want to book an appointment",
    "session_id": "sess_123456789",
    "client_id": "demo",
    "user_name": "John Doe",
    "user_mobile": "+919876543210",
    "turnstile_token": "token_here",
    "timestamp": "2024-01-01T12:00:00Z"
}
```

### Chat API Response
```javascript
{
    "response": "I'd be happy to help you book an appointment...",
    "action": "show_appointment_form",
    "action_data": {},
    "verified": true,
    "response_time": 150
}
```

### Appointment API Request
```javascript
POST /api/v2/appointment
{
    "name": "John Doe",
    "mobile": "9876543210",
    "email": "john@example.com",
    "date": "2024-01-15",
    "session_id": "sess_123456789",
    "timestamp": "2024-01-01T12:00:00Z"
}
```

## 🎯 Key Improvements from Original

### Architecture
- ✅ **Modular structure** vs monolithic single file
- ✅ **SaaS-ready** with client configuration
- ✅ **Namespaced CSS** to prevent conflicts
- ✅ **Proper separation** of concerns

### Functionality  
- ✅ **Enhanced error handling** with user-friendly messages
- ✅ **Better mobile support** with fallback verification
- ✅ **Improved validation** with real-time feedback
- ✅ **Professional animations** and loading states

### Security
- ✅ **Rate limiting** to prevent abuse
- ✅ **Input sanitization** for XSS protection
- ✅ **Session management** with unique IDs
- ✅ **Fallback verification** for compatibility

### User Experience
- ✅ **Responsive design** optimized for all devices
- ✅ **Accessibility compliance** with ARIA labels
- ✅ **Loading indicators** and progress feedback
- ✅ **Error recovery** with helpful suggestions

## 📞 Support

For technical support or customization requests:
- **Phone**: 9970702000
- **Website**: https://rebornclinics.com
- **Email**: support@rebornclinics.com

## 📄 License

© 2024 Reborn Skin & Hair Clinics. All rights reserved.

---

**Version**: 2.0.0  
**Last Updated**: January 2024  
**Compatibility**: All modern browsers, IE11+  
**Dependencies**: Font Awesome 6.4.0, Cloudflare Turnstile