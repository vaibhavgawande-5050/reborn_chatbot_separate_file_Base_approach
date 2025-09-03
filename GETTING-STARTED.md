# 🚀 Reborn Chatbot Widget - Getting Started

## Quick Setup (30 seconds)

### Step 1: Start the Server

**Windows Users:**
```bash
# Double-click this file:
start-server.bat
```

**Mac/Linux Users:**
```bash
# Run in terminal:
./start-server.sh
```

**Manual Start:**
```bash
php -S localhost:80 server.php
```

### Step 2: Test Everything Works

Open your browser and visit:
- **Setup Test**: http://localhost/test-setup.html
- **Full Test Page**: http://localhost/localhost-test.html

## 🎯 What You Get

✅ **Complete chatbot widget** with medical AI responses  
✅ **Lead capture form** with validation  
✅ **Appointment booking** system  
✅ **Mobile responsive** design  
✅ **Turnstile verification** (bypassed in development)  
✅ **Debug mode** with extensive logging  
✅ **CORS enabled** for localhost testing  

## 📁 Key Files

| File | Purpose |
|------|---------|
| `localhost-test.html` | Main test page with debug panel |
| `test-setup.html` | Quick setup verification |
| `embed.js` | Widget loader script |
| `api/chatbot.php` | AI chat responses |
| `api/config.php` | Configuration settings |
| `assets/v2/` | Widget styles and functionality |

## 🔧 Customization

### Change Bot Responses
Edit `api/chatbot.php` → `generateAIResponse()` function

### Modify Styling  
Edit files in `assets/v2/`:
- `core.css` - Core widget styles
- `widget.css` - UI components

### Update Configuration
Edit `api/config.php` for:
- Environment settings
- API endpoints  
- Security options

## 🧪 Testing Features

### Debug Console Commands
```javascript
// Open browser console and try:
debugWidget();           // Show widget state
testAPI();              // Test API connection  
window.RebornChatbot.open(); // Open widget
```

### Test Scenarios
1. **Basic Chat**: Click chat button → fill form → send messages
2. **Appointments**: Ask about booking → fill appointment form
3. **Mobile**: Test in mobile view or device
4. **Error Handling**: Disconnect internet and test offline behavior

## 🚨 Troubleshooting

### Widget Not Loading?
1. Check browser console for errors
2. Verify PHP server is running on port 8000
3. Try refreshing the page

### API Not Working?
1. Check if `server.php` is routing correctly
2. Look at PHP error messages in terminal
3. Verify `api/config.php` settings

### Styles Not Applying?
1. Clear browser cache (Ctrl+F5)
2. Check CSS file paths in browser Network tab
3. Verify MIME types in `server.php`

## 📱 Mobile Testing

The widget is fully responsive. Test on:
- Mobile browsers
- Browser dev tools mobile view
- Different screen sizes
- Touch interactions

## 🔄 Production Deployment

When ready for production:

1. **Update config.php:**
   ```php
   define('ENVIRONMENT', 'production');
   define('DEBUG_MODE', false);
   ```

2. **Configure CORS properly**
3. **Set up SSL certificates**  
4. **Configure Turnstile verification**
5. **Set up database connections**

## 📞 Support

- **Documentation**: `README-LOCALHOST.md`
- **API Reference**: Check `api/` folder
- **Styling Guide**: Check `assets/v2/` folder

---

**🎉 You're all set! Start the server and begin testing!**