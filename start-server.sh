#!/bin/bash

echo "Starting Reborn Chatbot Development Server..."
echo ""
echo "Server will be available at: http://localhost"
echo "Test page: http://localhost/localhost-test.html"
echo ""
echo "Press Ctrl+C to stop the server"
echo ""

# Start PHP development server
php -S localhost:80 server.php