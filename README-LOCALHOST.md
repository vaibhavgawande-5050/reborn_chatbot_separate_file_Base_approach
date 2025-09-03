# Reborn Chatbot Widget - Localhost Development Setup

## 🚀 Quick Start

### Prerequisites
- PHP 7.4 or higher
- Web browser (Chrome, Firefox, Safari, Edge)

### Starting the Development Server

#### Windows:
```bash
double-click start-server.bat
```

#### Mac/Linux:
```bash
chmod +x start-server.sh
./start-server.sh
```

#### Manual Start:
```bash
php -S localhost:80 server.php
```

### Access Points

- **Main Test Page**: http://localhost:8000/localhost-test.html
- **Original Backup**: http://localhost:8000/backup.index.html
- **Simple Test**: http://localhost:8000/test.html
- **API Test**: http://localhost:8000/api/v2/config/demo

## 🔧 Development Configuration

### Environment Settings
The chatbot is configured for localhost development with:

- **Environment**: Development mode
- **Debug Mode**: Enabled
- **CORS**: Allowed for all localhost origins
- **Turnstile**: Bypassed in development
- **API Base**: http://localhost:8000

### File Structure
```
├── server.php              # Development server router
├── localhost-test.html     # Main test page with debug info
├── embed.js               # Widget loader (configured for localhost)
├── api/
│   ├── config.php         # Configuration (set to development)
│   ├── chatbot.php        # Main chat API
│   ├── book_appointment.php
│   └── lead_capture.php
├── assets/v2/
│   ├── core.css          # Core widget styles
│   ├── widget.css        # UI component styles
│   ├── core.js           # Core functionality
│   ├── widget.js         # UI extensions
│   └── templates.html    # HTML templates
└── README-LOCALHOST.md   # This file
```

## 🧪 Testing Features

### Debug Panel
The localhost test page includes a debug panel showing:
- Environment status
- API connection status
- Widget loading status
- Turnstile availability
- CSS loading status

### Debug Functions
Open browser console and use:
```javascript
// Debug widget state
debugWidget();

// Test API directly
testAPI();

// Open widget programmatically
window.RebornChatbot.open();
```

### API Endpoints
- `GET /api/v2/config/demo` - Widget configuration
- `POST /api/v2/chat` - Chat messages
- `POST /api/v2/appointment` - Appointment booking
- `POST /api/v2/lead` - Lead capture
- `POST /api/v2/analytics` - Analytics (mock)

## 🔍 Development Features

### Automatic Bypasses
- **Turnstile Verification**: Automatically bypassed in development
- **Rate Limiting**: Relaxed for testing
- **CORS**: Fully open for localhost
- **Error Reporting**: Full PHP error display

### Debug Information
- All API responses include debug data
- Console logging for widget events
- Network request logging
- State change notifications

## 🎯 Testing Scenarios

### 1. Basic Chat Flow
1. Open http://localhost:8000/localhost-test.html
2. Click the chat button
3. Complete verification (auto-bypassed)
4. Fill lead form
5. Send test messages

### 2. Appointment Booking
1. Start chat conversation
2. Ask about appointments
3. Fill appointment form
4. Submit booking

### 3. Mobile Testing
1. Open in mobile browser or dev tools mobile view
2. Test responsive design
3. Test touch interactions
4. Test mobile fallback verification

### 4. Error Handling
1. Disconnect internet
2. Test offline behavior
3. Test API error responses
4. Test form validation

## 🛠️ Customization

### Changing API Responses
Edit `api/chatbot.php` function `generateAIResponse()` to modify bot responses.

### Styling Changes
Modify files in `assets/v2/`:
- `core.css` - Core widget styles
- `widget.css` - UI component styles

### Configuration Changes
Edit `api/config.php` for:
- Database settings
- API endpoints
- Security settings
- Environment variables

## 🚨 Troubleshooting

### Common Issues

**Widget not loading:**
- Check browser console for errors
- Verify PHP server is running
- Check file permissions

**API not responding:**
- Verify server.php is routing correctly
- Check api/config.php settings
- Look at PHP error logs

**Styles not applying:**
- Check CSS file paths
- Verify MIME types in server.php
- Clear browser cache

**Turnstile errors:**
- Normal in development (bypassed)
- Check console for fallback activation

### Debug Steps
1. Open browser developer tools
2. Check Console tab for errors
3. Check Network tab for failed requests
4. Use debug functions in console
5. Check PHP error logs

## 📝 Development Notes

- All security features are relaxed for development
- Turnstile verification is automatically bypassed
- CORS is fully open for localhost
- Debug mode provides extensive logging
- Mobile fallback is always available

## 🔄 Deployment Preparation

Before deploying to production:
1. Change `ENVIRONMENT` to 'production' in config.php
2. Set `DEBUG_MODE` to false
3. Configure proper CORS origins
4. Set up SSL certificates
5. Configure Turnstile properly
6. Set up proper database connections

---

**Happy Development! 🚀**