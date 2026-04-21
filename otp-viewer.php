<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OTP Viewer - Farmers Market</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 40px;
            width: 100%;
            max-width: 500px;
            text-align: center;
        }
        
        h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 1.8rem;
        }
        
        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 0.95rem;
        }
        
        .otp-display {
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8ec 100%);
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 25px;
            border: 2px solid #e1e5eb;
        }
        
        .otp-code {
            font-size: 4rem;
            font-weight: 700;
            color: #667eea;
            letter-spacing: 15px;
            margin-bottom: 10px;
            word-break: break-all;
        }
        
        .otp-type {
            display: inline-block;
            background: #667eea;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .user-info {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            text-align: left;
        }
        
        .user-info h3 {
            color: #333;
            font-size: 1rem;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .user-info p {
            color: #555;
            margin: 8px 0;
            font-size: 0.95rem;
        }
        
        .user-info strong {
            color: #333;
        }
        
        .status {
            display: inline-block;
            padding: 8px 20px;
            border-radius: 25px;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 20px;
        }
        
        .status.active {
            background: #d4edda;
            color: #155724;
        }
        
        .status.expired {
            background: #f8d7da;
            color: #721c24;
        }
        
        .status.verified {
            background: #cce5ff;
            color: #004085;
        }
        
        .timestamp {
            color: #777;
            font-size: 0.85rem;
            margin-bottom: 20px;
        }
        
        .refresh-info {
            color: #888;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .refresh-icon {
            width: 16px;
            height: 16px;
            animation: spin 2s linear infinite;
        }
        
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        .loading {
            opacity: 0.5;
        }
        
        .no-otp {
            color: #666;
            font-size: 1.2rem;
            padding: 40px;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        /* Mobile responsiveness */
        @media (max-width: 480px) {
            .container {
                padding: 25px;
                border-radius: 15px;
            }
            
            h1 {
                font-size: 1.5rem;
            }
            
            .otp-code {
                font-size: 2.5rem;
                letter-spacing: 10px;
            }
            
            .user-info {
                padding: 15px;
            }
            
            .otp-display {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 OTP Viewer</h1>
        <p class="subtitle">Latest One-Time Password</p>
        
        <div id="content">
            <div class="loading">Loading...</div>
        </div>
        
        <div class="refresh-info">
            <svg class="refresh-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M23 4v6h-6M1 20v-6h6"/>
                <path d="M3.51 9a9 9 0 0114.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0020.49 15"/>
            </svg>
            Auto-refreshes every 2 seconds
        </div>
    </div>
    
    <script>
        // Function to fetch latest OTP
        async function fetchLatestOTP() {
            const content = document.getElementById('content');
            content.classList.add('loading');
            
            try {
                const response = await fetch('api/get-latest-otp.php');
                const data = await response.json();
                
                content.classList.remove('loading');
                
                if (data.success && data.otp) {
                    renderOTP(data.otp);
                } else {
                    content.innerHTML = '<div class="no-otp">📭 No OTP found in database</div>';
                }
            } catch (error) {
                content.classList.remove('loading');
                content.innerHTML = '<div class="error">Error fetching OTP: ' + error.message + '</div>';
            }
        }
        
        // Render OTP data
        function renderOTP(otp) {
            const content = document.getElementById('content');
            
            let statusClass = 'active';
            let statusText = 'Active';
            
            if (otp.verified) {
                statusClass = 'verified';
                statusText = 'Verified';
            } else if (otp.is_expired) {
                statusClass = 'expired';
                statusText = 'Expired';
            }
            
            const createdDate = new Date(otp.created_at);
            const expiresDate = new Date(otp.expires_at);
            
            const html = '<div class="otp-display">' +
                '<div class="otp-code">' + otp.code + '</div>' +
                '<span class="otp-type">' + otp.type + '</span>' +
                '</div>' +
                '<div class="status ' + statusClass + '">' + statusText + '</div>' +
                '<div class="user-info">' +
                '<h3>User Details</h3>' +
                '<p><strong>Name:</strong> ' + otp.user.name + '</p>' +
                '<p><strong>Email:</strong> ' + otp.user.email + '</p>' +
                '<p><strong>Phone:</strong> ' + otp.user.phone + '</p>' +
                '</div>' +
                '<div class="timestamp">' +
                '<p>Created: ' + formatDate(createdDate) + '</p>' +
                '<p>Expires: ' + formatDate(expiresDate) + '</p>' +
                '</div>';
            
            content.innerHTML = html;
        }
        
        // Format date nicely
        function formatDate(date) {
            return date.toLocaleString('en-US', {
                month: 'short',
                day: 'numeric',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
        }
        
        // Initial fetch
        fetchLatestOTP();
        
        // Auto-refresh every 2 seconds
        setInterval(fetchLatestOTP, 2000);
    </script>
</body>
</html>
