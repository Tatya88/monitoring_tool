<?php
// index.php - Splash screen with logo
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Monitoring Tool - Loading</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: white;
            overflow: hidden;
        }
        
        .splash-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            background: white;
        }
        
        .splash-content {
            text-align: center;
            animation: fadeInUp 0.8s ease-out;
        }
        
        .logo-wrapper {
            margin-bottom: 30px;
            padding: 20px;
        }
        
        .logo-img {
            width: 350px;
            height: 350px;
            max-width: 80vw;
            max-height: 60vh;
            object-fit: contain;
            animation: pulse 2s infinite;
            display: block;
            margin: 0 auto;
        }
        
        .loading-bar {
            width: 280px;
            max-width: 70vw;
            height: 4px;
            background: #e5e7eb;
            border-radius: 4px;
            margin: 30px auto 0;
            overflow: hidden;
            position: relative;
        }
        
        .loading-progress {
            position: absolute;
            top: 0;
            left: 0;
            width: 0%;
            height: 100%;
            background: #ff6b35;
            border-radius: 4px;
            animation: loading 4s linear forwards;
        }
        
        .loading-text {
            margin-top: 20px;
            color: #6b7280;
            font-size: 16px;
            font-weight: 500;
            letter-spacing: 1px;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
        }
        
        @keyframes loading {
            0% {
                width: 0%;
            }
            100% {
                width: 100%;
            }
        }
        
        .dots {
            display: inline-flex;
            gap: 4px;
        }
        
        .dots span {
            width: 5px;
            height: 5px;
            background: #ff6b35;
            border-radius: 50%;
            display: inline-block;
            animation: bounce 1.4s infinite ease-in-out both;
        }
        
        .dots span:nth-child(1) {
            animation-delay: -0.32s;
        }
        
        .dots span:nth-child(2) {
            animation-delay: -0.16s;
        }
        
        @keyframes bounce {
            0%, 80%, 100% {
                transform: scale(0);
            }
            40% {
                transform: scale(1);
            }
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .logo-img {
                width: 250px;
                height: 250px;
            }
            
            .loading-bar {
                width: 200px;
            }
        }
        
        @media (max-width: 480px) {
            .logo-img {
                width: 180px;
                height: 180px;
            }
            
            .loading-text {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="splash-container">
        <div class="splash-content">
            <div class="logo-wrapper">
                <!-- Logo Image - Place logo.png in the same directory -->
                <img src="logo.png" alt="Logo" class="logo-img" onerror="this.src='https://via.placeholder.com/350x350?text=Logo'">
            </div>
            
            <div class="loading-bar">
                <div class="loading-progress"></div>
            </div>
            
            <div class="loading-text">
                Loading<span class="dots"><span>.</span><span>.</span><span>.</span></span>
            </div>
        </div>
    </div>
    
    <script>
        // Redirect after 4 seconds
        setTimeout(function() {
            window.location.href = 'login.php';
        }, 4000);
        
        // Animated loading text
        const loadingText = document.querySelector('.loading-text');
        let dotCount = 0;
        const dots = ['', '.', '..', '...'];
        
        setInterval(function() {
            dotCount = (dotCount + 1) % 4;
            loadingText.innerHTML = `Loading<span class="dots">${dots[dotCount]}</span>`;
        }, 500);
    </script>
</body>
</html>