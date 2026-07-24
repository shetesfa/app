<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduLink Ethiopia - Learning Platform</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 0;
            color: white;
        }
        
        .logo {
            font-size: 28px;
            font-weight: bold;
        }
        
        .logo span {
            color: #ffd700;
        }
        
        .nav a {
            color: white;
            text-decoration: none;
            margin-left: 30px;
            font-weight: 500;
            transition: opacity 0.3s;
        }
        
        .nav a:hover {
            opacity: 0.8;
        }
        
        /* Language Selector */
        .language-selector {
            margin-left: 30px;
            padding: 8px 12px;
            border-radius: 5px;
            border: 1px solid white;
            background: transparent;
            color: white;
            cursor: pointer;
        }
        
        .language-selector option {
            color: #333;
        }
        
        /* Hero Section */
        .hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 60px 0;
            color: white;
        }
        
        .hero-content {
            flex: 1;
        }
        
        .hero-content h1 {
            font-size: 48px;
            margin-bottom: 20px;
        }
        
        .hero-content p {
            font-size: 18px;
            margin-bottom: 30px;
            line-height: 1.6;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin-right: 15px;
            transition: transform 0.3s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-primary {
            background: #ffd700;
            color: #333;
            font-weight: bold;
        }
        
        .btn-secondary {
            background: transparent;
            border: 2px solid white;
            color: white;
        }
        
        .hero-image {
            flex: 1;
            text-align: center;
        }
        
        .hero-image svg {
            width: 100%;
            max-width: 400px;
        }
        
        /* Features Section */
        .features {
            background: white;
            padding: 60px 0;
            border-radius: 20px;
            margin-top: 40px;
        }
        
        .features h2 {
            text-align: center;
            font-size: 36px;
            margin-bottom: 40px;
            color: #333;
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            padding: 20px;
        }
        
        .feature-card {
            text-align: center;
            padding: 30px;
            border-radius: 10px;
            background: #f8f9fa;
            transition: transform 0.3s;
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .feature-icon {
            font-size: 48px;
            margin-bottom: 20px;
        }
        
        .feature-card h3 {
            font-size: 20px;
            margin-bottom: 15px;
            color: #667eea;
        }
        
        .feature-card p {
            color: #666;
            line-height: 1.6;
        }
        
        /* Footer */
        .footer {
            text-align: center;
            padding: 40px 0;
            color: white;
            margin-top: 40px;
        }
        
        @media (max-width: 768px) {
            .hero {
                flex-direction: column;
                text-align: center;
            }
            
            .hero-content {
                margin-bottom: 40px;
            }
            
            .nav a {
                margin-left: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">EduLink <span>Ethiopia</span></div>
            <div class="nav">
                <a href="#features">Features</a>
                <a href="#about">About</a>
                <a href="login.php">Login</a>
                <a href="register.php">Register</a>
                <select class="language-selector" id="languageSelect" onchange="changeLanguage(this.value)">
                    <option value="en">English</option>
                    <option value="am">አማርኛ</option>
                    <option value="om">Afaan Oromoo</option>
                    <option value="so">Somali</option>
                </select>
            </div>
        </div>
        
        <div class="hero">
            <div class="hero-content">
                <h1 id="heroTitle">Learn Anytime, Anywhere</h1>
                <p id="heroDesc">EduLink Ethiopia brings quality education to your fingertips. Download lessons, take quizzes, and connect with teachers - all offline!</p>
                <a href="register.php" class="btn btn-primary" id="getStartedBtn">Get Started</a>
                <a href="login.php" class="btn btn-secondary" id="loginBtn">Login</a>
            </div>
            <div class="hero-image">
                <svg viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="100" cy="100" r="90" fill="rgba(255,255,255,0.2)"/>
                    <circle cx="100" cy="100" r="70" fill="rgba(255,255,255,0.3)"/>
                    <text x="100" y="110" text-anchor="middle" fill="white" font-size="40">📚</text>
                </svg>
            </div>
        </div>
        
        <div class="features" id="features">
            <h2 id="featuresTitle">Why Choose EduLink?</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">📱</div>
                    <h3 id="feature1Title">Offline First</h3>
                    <p id="feature1Desc">Download lessons and access them without internet. Share with friends via Bluetooth!</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🌍</div>
                    <h3 id="feature2Title">Multi-Language</h3>
                    <p id="feature2Desc">Support for Amharic, Afaan Oromo, Somali, English and more Ethiopian languages.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🎥</div>
                    <h3 id="feature3Title">Rich Content</h3>
                    <p id="feature3Desc">Videos, PDFs, interactive quizzes, and YouTube lessons all in one place.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">💬</div>
                    <h3 id="feature4Title">Real-time Chat</h3>
                    <p id="feature4Desc">Group chats, voice messages, and video calls with teachers and classmates.</p>
                </div>
            </div>
        </div>
        
        <div class="footer">
            <p>&copy; 2024 EduLink Ethiopia - Empowering Education for All</p>
        </div>
    </div>
    
    <script>
        // Multi-language support
        const translations = {
            en: {
                heroTitle: "Learn Anytime, Anywhere",
                heroDesc: "EduLink Ethiopia brings quality education to your fingertips. Download lessons, take quizzes, and connect with teachers - all offline!",
                getStartedBtn: "Get Started",
                loginBtn: "Login",
                featuresTitle: "Why Choose EduLink?",
                feature1Title: "Offline First",
                feature1Desc: "Download lessons and access them without internet. Share with friends via Bluetooth!",
                feature2Title: "Multi-Language",
                feature2Desc: "Support for Amharic, Afaan Oromo, Somali, English and more Ethiopian languages.",
                feature3Title: "Rich Content",
                feature3Desc: "Videos, PDFs, interactive quizzes, and YouTube lessons all in one place.",
                feature4Title: "Real-time Chat",
                feature4Desc: "Group chats, voice messages, and video calls with teachers and classmates."
            },
            am: {
                heroTitle: "በማንኛውም ጊዜ፣ በማንኛውም ቦታ ይማሩ",
                heroDesc: "ኢዱሊንክ ኢትዮጵያ ጥራት ያለው ትምህርት ወደ እጅዎ ያመጣል። ትምህርቶችን ያውርዱ፣ ፈተናዎችን ይውሰዱ እና ከአስተማሪዎች ጋር ይገናኙ - ሁሉም ከመስመር ውጭ!",
                getStartedBtn: "ይጀምሩ",
                loginBtn: "ግባ",
                featuresTitle: "ለምን ኢዱሊንክ?",
                feature1Title: "ከመስመር ውጭ",
                feature1Desc: "ትምህርቶችን ያውርዱ እና ያለ በይነመረብ ይጠቀሙ። ከጓደኞች ጋር በብሉቱዝ ያጋሩ!",
                feature2Title: "ብዙ ቋንቋ",
                feature2Desc: "ለአማርኛ፣ አፋን ኦሮሞ፣ ሶማሊኛ፣ እንግሊዘኛ እና ሌሎች የኢትዮጵያ ቋንቋዎች ድጋፍ።",
                feature3Title: "የበለፀገ ይዘት",
                feature3Desc: "ቪዲዮዎች፣ ፒዲኤፍዎች፣ በይነተግባር ፈተናዎች እና የዩቲዩብ ትምህርቶች ሁሉም በአንድ ቦታ።",
                feature4Title: "የእውነተኛ ጊዜ ውይይት",
                feature4Desc: "የቡድን ውይይቶች፣ የድምጽ መልዕክቶች እና የቪዲዮ ጥሪዎች ከአስተማሪዎች እና ከክፍል ጓደኞች ጋር።"
            },
            om: {
                heroTitle: "Yeroo Maraa, Bakka Maraa Baradhu",
                heroDesc: "EduLink Ethiopia barumsaa qulqullina qabu harka keessanitti fida. Barannoo buufadhaa, qormaata fudhadhaa, fi waliin walqabsiisaa - hundi offline!",
                getStartedBtn: "Eegali",
                loginBtn: "Seeni",
                featuresTitle: "EduLink Maaliif?",
                feature1Title: "Offline Dura",
                feature1Desc: "Barannoo buufadhuutii internet malee fayyadami. Bluetooth fayyadamuun hiriyaa waliin qoodadhu!",
                feature2Title: "Afaan Hedduu",
                feature2Desc: "Afaan Oromoo, Amxaara, Soomaali, Ingiliffaa fi afaanota Itiyoophiyaa kanneen biraaf deeggarsa.",
                feature3Title: "Qabiyyee Badhaadhe",
                feature3Desc: "Viidiyoo, PDF, qormaata walitti dhufeenya qabu, fi barannoo YouTube hundi iddoo tokko keessa.",
                feature4Title: "Haasa'a Yeroo Dhugaa",
                feature4Desc: "Haasa'a garee, ergaa sagalee, fi bilbilaa viidiyoo waliin barsiisotaa fi hiriyoota waliin."
            },
            so: {
                heroTitle: "Baro Waqti Kasta, Meel Kasta",
                heroDesc: "EduLink Ethiopia waxay keentaa waxbarasho tayo leh gacantaada. Soo deji casharrada, qaado imtixaano, oo kula xiriir macalimiinta - dhammaan offline!",
                getStartedBtn: "Bilow",
                loginBtn: "Soo Gal",
                featuresTitle: "Maxaa EduLink Loogu Dooranayaa?",
                feature1Title: "Offline-horudhac",
                feature1Desc: "Soo deji casharrada oo u adeegso adoon internet lahayn. Asxaabta kula wadaag Bluetooth!",
                feature2Title: "Luqado Badan",
                feature2Desc: "Taageero luqadaha Soomaali, Amxaari, Oromo, Ingiriisi iyo luqadaha kale ee Itoobiya.",
                feature3Title: "Macluumaad Qani Ah",
                feature3Desc: "Fiyoo, PDF-yo, imtixaano is-dhexgal leh, iyo casharro YouTube ah oo dhammaan hal meel ku jira.",
                feature4Title: "Wada-sheekeysi Wakhti Dhaba",
                feature4Desc: "Wada-sheekeysi kooxeed, fariimo cod ah, iyo wicitaan fiyoo ah macalimiinta iyo asxaabta fasalka."
            }
        };
        
        function changeLanguage(lang) {
            const t = translations[lang];
            if (t) {
                document.getElementById('heroTitle').textContent = t.heroTitle;
                document.getElementById('heroDesc').textContent = t.heroDesc;
                document.getElementById('getStartedBtn').textContent = t.getStartedBtn;
                document.getElementById('loginBtn').textContent = t.loginBtn;
                document.getElementById('featuresTitle').textContent = t.featuresTitle;
                document.getElementById('feature1Title').textContent = t.feature1Title;
                document.getElementById('feature1Desc').textContent = t.feature1Desc;
                document.getElementById('feature2Title').textContent = t.feature2Title;
                document.getElementById('feature2Desc').textContent = t.feature2Desc;
                document.getElementById('feature3Title').textContent = t.feature3Title;
                document.getElementById('feature3Desc').textContent = t.feature3Desc;
                document.getElementById('feature4Title').textContent = t.feature4Title;
                document.getElementById('feature4Desc').textContent = t.feature4Desc;
                
                // Save language preference
                localStorage.setItem('preferred_language', lang);
            }
        }
        
        // Load saved language
        const savedLang = localStorage.getItem('preferred_language') || 'en';
        document.getElementById('languageSelect').value = savedLang;
        changeLanguage(savedLang);
        
        // Check if offline
        window.addEventListener('load', () => {
            if (!navigator.onLine) {
                alert('You are offline. Some features may be limited.');
            }
        });
        
        // Service worker for offline support
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').then(() => {
                console.log('Service Worker registered');
            });
        }
    </script>
</body>
</html>