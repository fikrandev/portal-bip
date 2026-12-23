<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    
    <!-- SEO Meta -->
    <title><?= e($pageTitle ?? SYS_APP_NAME) ?> — <?= SYS_APP_NAME ?></title>
    <meta name="description" content="<?= e($pageDescription ?? APP_DESCRIPTION) ?>">
    <meta name="robots" content="noindex, nofollow">
    
    <!-- Favicon -->
    <?= function_exists('renderFaviconTags') ? renderFaviconTags() : '' ?>
    
    <!-- CSRF Token for AJAX -->
    <?= CSRF::meta() ?>
    <?php if (!empty($_SERVER['REQUEST_URI'])): ?>
    <meta name="pjax-url" content="<?= e((string)$_SERVER['REQUEST_URI']) ?>">
    <?php endif; ?>
    
    <!-- Preconnect -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://code.jquery.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    
    <!-- Google Fonts: Inter (weights 400-800 only for faster download on low bandwidth) -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS 4 (CDN for development) -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4" onerror="(function(){var s=document.createElement('script');s.src='https://unpkg.com/@tailwindcss/browser@4';document.head.appendChild(s);})()"></script>
    
    <!-- Tailwind Custom Theme -->
    <style type="text/tailwindcss">
        @theme {
            --font-sans: 'Inter', ui-sans-serif, system-ui, sans-serif;
            --color-primary-50: #eff6ff;
            --color-primary-100: #dbeafe;
            --color-primary-200: #bfdbfe;
            --color-primary-300: #93c5fd;
            --color-primary-400: #60a5fa;
            --color-primary-500: #3b82f6;
            --color-primary-600: #2563eb;
            --color-primary-700: #1d4ed8;
            --color-primary-800: #1e40af;
            --color-primary-900: #1e3a8a;
            --color-primary-950: #172554;
        }
        
        @layer base {
            /* Fix chrome autofill background and retain border radius */
            input:-webkit-autofill,
            input:-webkit-autofill:hover, 
            input:-webkit-autofill:focus, 
            input:-webkit-autofill:active{
                -webkit-box-shadow: 0 0 0 30px white inset !important;
                border-radius: 9999px !important;
            }
        }
    </style>
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>?v=<?= file_exists(PUBLIC_PATH . '/css/app.css') ? filemtime(PUBLIC_PATH . '/css/app.css') : '1.2' ?>">
    
    <?php if (isset($extraCss)): ?>
        <?= $extraCss ?>
    <?php endif; ?>
</head>
