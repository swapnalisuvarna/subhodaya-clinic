<?php
require_once 'config.php';

$clinic_name = "Subhodaya Clinic";
$phone       = "+91 98765 43210";
$hours       = "Mon-Sat: 9 AM - 8 PM";
$address     = "123 Health Street, Medical District";
$year        = date("Y");

$loggedIn = isLoggedIn();
$user     = currentUser();

$dashLink = 'index.php';
if ($loggedIn) {
    if ($user['role'] === 'receptionist') $dashLink = 'receptionist.php';
    elseif ($user['role'] === 'dentist')  $dashLink = 'dentist.php';
    else                                  $dashLink = 'book-appointment.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?= $clinic_name ?> - Your Smile, Our Priority</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <style>
    :root {
      --blue-dark:#1a2e6e; --blue-mid:#2d4fcf; --blue-light:#e8eefb;
      --blue-pale:#f0f4ff; --accent:#3b5fe2;
      --text-dark:#111827; --text-mid:#4b5563; --text-light:#6b7280;
      --white:#ffffff; --radius:16px; --shadow:0 4px 24px rgba(30,50,150,0.08);
    }
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
    html{scroll-behavior:smooth;}
    body{font-family:'DM Sans',sans-serif;color:var(--text-dark);background:var(--white);overflow-x:hidden;}

    /* ── WELCOME BAR ── */
    .welcome-bar{
      background:linear-gradient(90deg,var(--accent),var(--blue-dark));
      color:white;text-align:center;padding:10px 24px;
      font-size:0.88rem;font-weight:500;
    }
    .welcome-bar a{color:#bfdbfe;text-decoration:underline;font-weight:600;}
    .welcome-bar a:hover{color:white;}

    /* ── NAVBAR ── */
    nav{
      position:sticky;top:0;z-index:100;
      background:rgba(255,255,255,0.94);backdrop-filter:blur(12px);
      border-bottom:1px solid rgba(30,50,150,0.08);
      padding:0 48px;display:flex;align-items:center;justify-content:space-between;
      height:72px;transition:box-shadow 0.3s;
    }
    nav.scrolled{box-shadow:0 2px 20px rgba(30,50,150,0.10);}

    .logo{display:flex;align-items:center;gap:10px;text-decoration:none;
      color:var(--blue-dark);font-size:1.3rem;font-weight:600;letter-spacing:-0.5px;}
    .logo-icon{width:38px;height:38px;background:var(--blue-light);border-radius:50%;
      display:flex;align-items:center;justify-content:center;font-size:1.3rem;}

    .nav-links{display:flex;gap:36px;list-style:none;}
    .nav-links a{text-decoration:none;color:var(--text-mid);font-weight:500;font-size:0.97rem;
      transition:color 0.2s;position:relative;}
    .nav-links a::after{content:'';position:absolute;bottom:-4px;left:0;right:0;height:2px;
      background:var(--accent);transform:scaleX(0);transition:transform 0.25s;}
    .nav-links a:hover{color:var(--accent);}
    .nav-links a:hover::after{transform:scaleX(1);}

    .nav-cta{display:flex;gap:12px;align-items:center;}

    /* Nav buttons */
    .btn-nav-ghost{
      background:none;border:none;color:var(--text-mid);
      font-family:'DM Sans',sans-serif;font-size:0.95rem;font-weight:500;
      cursor:pointer;padding:8px 16px;border-radius:8px;
      transition:background 0.2s,color 0.2s;text-decoration:none;display:inline-block;
    }
    .btn-nav-ghost:hover{background:var(--blue-light);color:var(--accent);}

    .btn-nav-solid{
      background:var(--accent);color:var(--white);border:none;
      font-family:'DM Sans',sans-serif;font-size:0.95rem;font-weight:600;
      padding:9px 22px;border-radius:10px;cursor:pointer;
      transition:background 0.2s,transform 0.15s,box-shadow 0.2s;
      box-shadow:0 4px 14px rgba(59,95,226,0.25);
      text-decoration:none;display:inline-block;
    }
    .btn-nav-solid:hover{background:var(--blue-dark);transform:translateY(-1px);}

    .btn-nav-logout{
      background:#f1f5f9;color:var(--text-mid);
      border:1.5px solid #e2e8f0;
      font-family:'DM Sans',sans-serif;font-size:0.92rem;font-weight:600;
      padding:8px 16px;border-radius:10px;cursor:pointer;
      text-decoration:none;display:inline-block;
      transition:background 0.2s,color 0.2s,border-color 0.2s;
    }
    .btn-nav-logout:hover{background:#fee2e2;color:#dc2626;border-color:#fecaca;}

    .nav-greeting{color:var(--text-mid);font-size:0.88rem;font-weight:500;}

    /* Hamburger */
    .hamburger{display:none;flex-direction:column;gap:5px;cursor:pointer;background:none;border:none;padding:4px;}
    .hamburger span{display:block;width:24px;height:2px;background:var(--text-dark);border-radius:2px;transition:all 0.3s;}

    /* Mobile menu */
    .mobile-menu{
      display:none;flex-direction:column;
      position:fixed;top:72px;left:0;right:0;
      background:var(--white);border-bottom:1px solid var(--blue-light);
      padding:16px 24px 20px;gap:0;z-index:99;
      box-shadow:0 8px 24px rgba(0,0,0,0.08);
    }
    .mobile-menu.open{display:flex;}
    .mobile-menu a{
      color:var(--text-mid);text-decoration:none;
      font-size:1rem;font-weight:500;
      padding:11px 0;border-bottom:1px solid var(--blue-light);
      transition:color 0.2s;display:block;
    }
    .mobile-menu a:last-child{border-bottom:none;}
    .mobile-menu a:hover{color:var(--accent);}
    .mobile-menu .m-cta{
      margin-top:10px;border-bottom:none;
      background:var(--accent);color:white !important;
      border-radius:10px;padding:12px 16px;text-align:center;font-weight:600;
    }

    /* ── HERO ── */
    #home{
      background:linear-gradient(160deg,#dce8ff 0%,#eaf0ff 60%,#f5f8ff 100%);
      min-height:90vh;display:flex;align-items:center;justify-content:center;
      text-align:center;padding:80px 24px;position:relative;overflow:hidden;
    }
    #home::before{content:'';position:absolute;width:700px;height:700px;border-radius:50%;
      background:radial-gradient(circle,rgba(59,95,226,0.10) 0%,transparent 70%);
      top:-200px;right:-200px;pointer-events:none;}
    #home::after{content:'';position:absolute;width:500px;height:500px;border-radius:50%;
      background:radial-gradient(circle,rgba(59,95,226,0.07) 0%,transparent 70%);
      bottom:-150px;left:-150px;pointer-events:none;}

    .hero-content{position:relative;z-index:1;max-width:780px;}
    .hero-badge{
      display:inline-block;background:rgba(59,95,226,0.10);color:var(--accent);
      border-radius:40px;padding:6px 18px;font-size:0.85rem;font-weight:600;
      letter-spacing:0.5px;margin-bottom:28px;
      opacity:0;animation:fadeUp 0.7s 0.2s forwards;
    }
    .hero-title{
      font-family:'Playfair Display',serif;
      font-size:clamp(2.6rem,6vw,4.2rem);font-weight:800;
      color:var(--blue-dark);line-height:1.1;margin-bottom:20px;
      opacity:0;animation:fadeUp 0.7s 0.4s forwards;
    }
    .hero-title .emoji{display:inline-block;animation:bounce 2s 1.5s infinite;}
    .hero-sub{
      font-size:1.15rem;color:var(--text-mid);
      max-width:560px;margin:0 auto 40px;line-height:1.7;
      opacity:0;animation:fadeUp 0.7s 0.6s forwards;
    }
    .hero-btns{
      display:flex;gap:16px;justify-content:center;flex-wrap:wrap;
      opacity:0;animation:fadeUp 0.7s 0.8s forwards;
    }

    .btn-primary{
      background:var(--accent);color:var(--white);border:none;
      font-family:'DM Sans',sans-serif;font-size:1rem;font-weight:600;
      padding:15px 32px;border-radius:12px;cursor:pointer;
      display:flex;align-items:center;gap:10px;
      box-shadow:0 6px 28px rgba(59,95,226,0.28);
      transition:background 0.2s,transform 0.15s,box-shadow 0.2s;text-decoration:none;
    }
    .btn-primary:hover{background:var(--blue-dark);transform:translateY(-2px);box-shadow:0 10px 36px rgba(59,95,226,0.38);}

    .btn-outline{
      background:var(--white);color:var(--accent);border:2px solid var(--accent);
      font-family:'DM Sans',sans-serif;font-size:1rem;font-weight:600;
      padding:13px 30px;border-radius:12px;cursor:pointer;
      display:flex;align-items:center;gap:10px;
      transition:background 0.2s,color 0.2s,transform 0.15s;text-decoration:none;
    }
    .btn-outline:hover{background:var(--blue-light);transform:translateY(-2px);}

    /* ── SECTIONS ── */
    section{padding:100px 48px;}
    .section-label{display:inline-block;background:var(--blue-light);color:var(--accent);
      border-radius:40px;padding:5px 16px;font-size:0.8rem;font-weight:600;
      letter-spacing:1px;text-transform:uppercase;margin-bottom:16px;}
    .section-title{font-family:'Playfair Display',serif;font-size:clamp(2rem,4vw,2.8rem);
      font-weight:700;color:var(--text-dark);margin-bottom:16px;}
    .section-sub{color:var(--text-light);font-size:1.05rem;line-height:1.7;max-width:620px;}
    .section-header{margin-bottom:60px;}

    /* About */
    #about{background:var(--white);}
    .about-inner{max-width:1100px;margin:0 auto;text-align:center;}
    .features-row{display:grid;grid-template-columns:repeat(3,1fr);gap:40px;margin-top:60px;}
    .feature-card{padding:40px 28px;border-radius:var(--radius);background:var(--blue-pale);
      text-align:center;transition:transform 0.25s,box-shadow 0.25s;}
    .feature-card:hover{transform:translateY(-6px);box-shadow:var(--shadow);}
    .feature-icon{width:72px;height:72px;background:var(--blue-light);border-radius:50%;
      display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:1.8rem;}
    .feature-title{font-size:1.1rem;font-weight:700;color:var(--text-dark);margin-bottom:8px;}
    .feature-desc{color:var(--text-light);font-size:0.95rem;line-height:1.6;}

    /* Services */
    #services{background:#f8faff;}
    .services-inner{max-width:1100px;margin:0 auto;}
    .services-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:24px;}
    .service-card{background:var(--white);border-radius:var(--radius);padding:36px 28px;
      box-shadow:var(--shadow);border:1px solid rgba(30,50,150,0.06);
      transition:transform 0.25s,box-shadow 0.25s,border-color 0.25s;cursor:default;}
    .service-card:hover{transform:translateY(-5px);box-shadow:0 12px 40px rgba(30,50,150,0.13);border-color:rgba(59,95,226,0.2);}
    .service-emoji{font-size:2.2rem;margin-bottom:18px;display:block;}
    .service-name{font-size:1.1rem;font-weight:700;color:var(--text-dark);margin-bottom:8px;}
    .service-desc{color:var(--text-light);font-size:0.95rem;line-height:1.6;}

    /* Contact */
    #contact{background:var(--white);}
    .contact-inner{max-width:900px;margin:0 auto;text-align:center;}
    .contact-cards{display:grid;grid-template-columns:repeat(3,1fr);gap:32px;margin-top:56px;}
    .contact-card{padding:40px 24px;border-radius:var(--radius);background:var(--blue-pale);
      text-align:center;transition:transform 0.25s,box-shadow 0.25s;}
    .contact-card:hover{transform:translateY(-5px);box-shadow:var(--shadow);}
    .contact-icon{width:68px;height:68px;background:var(--blue-light);border-radius:50%;
      display:flex;align-items:center;justify-content:center;margin:0 auto 18px;font-size:1.6rem;color:var(--accent);}
    .contact-label{font-size:1rem;font-weight:700;color:var(--text-dark);margin-bottom:6px;}
    .contact-value{color:var(--text-light);font-size:0.97rem;}

    /* Footer */
    footer{background:#0f1f4e;color:rgba(255,255,255,0.7);text-align:center;padding:40px 24px;font-size:0.9rem;}
    footer p+p{margin-top:6px;color:var(--accent);font-size:0.88rem;}

    /* Animations */
    @keyframes fadeUp{from{opacity:0;transform:translateY(28px);}to{opacity:1;transform:translateY(0);}}
    @keyframes bounce{0%,100%{transform:translateY(0);}50%{transform:translateY(-8px);}}
    .reveal{opacity:0;transform:translateY(32px);transition:opacity 0.65s ease,transform 0.65s ease;}
    .reveal.visible{opacity:1;transform:translateY(0);}

    /* ── CHATBOT ── */
    #chat-fab{
      position:fixed;bottom:28px;right:28px;width:60px;height:60px;
      background:var(--accent);border-radius:50%;border:none;cursor:pointer;
      box-shadow:0 6px 28px rgba(59,95,226,0.40);
      display:flex;align-items:center;justify-content:center;font-size:1.6rem;z-index:999;
      transition:transform 0.25s,box-shadow 0.25s,background 0.2s;
    }
    #chat-fab:hover{transform:scale(1.1);box-shadow:0 10px 36px rgba(59,95,226,0.50);background:var(--blue-dark);}
    #chat-fab .fab-badge{
      position:absolute;top:-4px;right:-4px;width:18px;height:18px;
      background:#ef4444;border-radius:50%;border:2px solid white;
      font-size:0.6rem;color:white;display:flex;align-items:center;justify-content:center;font-weight:700;
    }
    #chat-window{
      position:fixed;bottom:100px;right:28px;width:360px;max-height:520px;
      background:var(--white);border-radius:20px;box-shadow:0 16px 60px rgba(30,50,150,0.18);
      display:flex;flex-direction:column;z-index:998;overflow:hidden;
      transform:scale(0.85) translateY(20px);opacity:0;pointer-events:none;
      transition:transform 0.3s cubic-bezier(.34,1.56,.64,1),opacity 0.25s;
      transform-origin:bottom right;
    }
    #chat-window.open{transform:scale(1) translateY(0);opacity:1;pointer-events:all;}
    .chat-header{background:linear-gradient(135deg,var(--accent),var(--blue-dark));
      padding:16px 20px;display:flex;align-items:center;gap:12px;color:white;}
    .chat-avatar{width:40px;height:40px;background:rgba(255,255,255,0.2);border-radius:50%;
      display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0;}
    .chat-header-info{flex:1;}
    .chat-header-name{font-weight:700;font-size:0.98rem;}
    .chat-header-status{font-size:0.78rem;opacity:0.85;display:flex;align-items:center;gap:5px;}
    .status-dot{width:7px;height:7px;background:#4ade80;border-radius:50%;animation:pulse-dot 1.5s infinite;}
    @keyframes pulse-dot{0%,100%{opacity:1;}50%{opacity:0.4;}}
    .chat-close{background:none;border:none;color:white;font-size:1.3rem;cursor:pointer;opacity:0.8;transition:opacity 0.2s;line-height:1;}
    .chat-close:hover{opacity:1;}
    .chat-messages{flex:1;overflow-y:auto;padding:16px;display:flex;flex-direction:column;gap:10px;background:#f8faff;}
    .chat-messages::-webkit-scrollbar{width:4px;}
    .chat-messages::-webkit-scrollbar-thumb{background:var(--blue-light);border-radius:4px;}
    .msg{max-width:82%;padding:10px 14px;border-radius:16px;font-size:0.9rem;line-height:1.5;animation:msgIn 0.3s ease;}
    @keyframes msgIn{from{opacity:0;transform:translateY(8px);}to{opacity:1;transform:translateY(0);}}
    .msg.bot{background:var(--white);color:var(--text-dark);border-bottom-left-radius:4px;align-self:flex-start;box-shadow:0 2px 8px rgba(30,50,150,0.07);}
    .msg.user{background:var(--accent);color:var(--white);border-bottom-right-radius:4px;align-self:flex-end;}
    .msg-time{font-size:0.7rem;opacity:0.55;margin-top:3px;}
    .chat-suggestions{padding:8px 16px;display:flex;flex-wrap:wrap;gap:6px;background:#f8faff;border-top:1px solid var(--blue-light);}
    .suggestion-chip{background:var(--white);border:1.5px solid var(--blue-light);color:var(--accent);
      border-radius:20px;padding:5px 12px;font-size:0.8rem;font-weight:500;cursor:pointer;
      transition:background 0.2s,border-color 0.2s;font-family:'DM Sans',sans-serif;}
    .suggestion-chip:hover{background:var(--blue-light);border-color:var(--accent);}
    .chat-input-row{display:flex;gap:10px;padding:12px 16px;background:var(--white);border-top:1px solid var(--blue-light);align-items:center;}
    #chat-input{flex:1;border:1.5px solid var(--blue-light);border-radius:24px;padding:9px 16px;
      font-family:'DM Sans',sans-serif;font-size:0.9rem;outline:none;transition:border-color 0.2s;background:#f8faff;}
    #chat-input:focus{border-color:var(--accent);background:white;}
    #chat-send{width:38px;height:38px;background:var(--accent);border:none;border-radius:50%;cursor:pointer;
      display:flex;align-items:center;justify-content:center;color:white;font-size:1rem;flex-shrink:0;
      transition:background 0.2s,transform 0.15s;}
    #chat-send:hover{background:var(--blue-dark);transform:scale(1.08);}
    .typing-indicator{display:flex;gap:4px;align-items:center;padding:10px 14px;background:var(--white);
      border-radius:16px;border-bottom-left-radius:4px;align-self:flex-start;box-shadow:0 2px 8px rgba(30,50,150,0.07);}
    .typing-dot{width:7px;height:7px;background:var(--text-light);border-radius:50%;animation:typing 1.2s infinite;}
    .typing-dot:nth-child(2){animation-delay:0.2s;}
    .typing-dot:nth-child(3){animation-delay:0.4s;}
    @keyframes typing{0%,60%,100%{transform:translateY(0);opacity:0.4;}30%{transform:translateY(-6px);opacity:1;}}

    /* Responsive */
    @media(max-width:900px){
      nav{padding:0 24px;}
      .nav-links,.nav-cta{display:none;}
      .hamburger{display:flex;}
      section{padding:70px 24px;}
      .features-row,.services-grid,.contact-cards{grid-template-columns:1fr;gap:20px;}
      .hero-btns{flex-direction:column;align-items:center;}
      #chat-window{width:calc(100vw - 32px);right:16px;bottom:90px;}
      #chat-fab{right:16px;bottom:16px;}
    }
  </style>
</head>
<body>

<?php if ($loggedIn): ?>
<!-- Welcome bar for logged-in users -->
<div class="welcome-bar">
  👋 Welcome back, <strong><?= htmlspecialchars($user['full_name']) ?></strong>!
  <?php if ($user['role'] === 'patient'): ?>
    &nbsp;·&nbsp; <a href="book-appointment.php">Book Appointment</a>
    &nbsp;·&nbsp; <a href="token-status.php">Check Token</a>
  <?php elseif ($user['role'] === 'receptionist'): ?>
    &nbsp;·&nbsp; <a href="receptionist.php">Go to Receptionist Dashboard →</a>
  <?php elseif ($user['role'] === 'dentist'): ?>
    &nbsp;·&nbsp; <a href="dentist.php">Go to Dentist Dashboard →</a>
  <?php endif; ?>
</div>
<?php endif; ?>

<!-- NAVBAR -->
<nav id="navbar">
  <a href="index.php" class="logo">
    <span class="logo-icon">😊</span>
    <?= $clinic_name ?>
  </a>

  <ul class="nav-links">
    <li><a href="#home">Home</a></li>
    <li><a href="#about">About</a></li>
    <li><a href="#services">Services</a></li>
    <li><a href="#contact">Contact</a></li>
  </ul>

  <div class="nav-cta">
    <?php if ($loggedIn): ?>
      <span class="nav-greeting">Hello, <?= htmlspecialchars(explode(' ', $user['full_name'])[0]) ?> 👋</span>
      <a href="<?= $dashLink ?>" class="btn-nav-solid">Dashboard</a>
      <a href="logout.php"       class="btn-nav-logout">Logout</a>
    <?php else: ?>
      <a href="login.php"  class="btn-nav-ghost">Login</a>
      <a href="signup.php" class="btn-nav-solid">Sign Up</a>
    <?php endif; ?>
  </div>

  <button class="hamburger" id="hamburger" aria-label="Menu">
    <span></span><span></span><span></span>
  </button>
</nav>

<!-- MOBILE MENU -->
<div class="mobile-menu" id="mobileMenu">
  <a href="#home"     onclick="closeMobile()">Home</a>
  <a href="#about"    onclick="closeMobile()">About</a>
  <a href="#services" onclick="closeMobile()">Services</a>
  <a href="#contact"  onclick="closeMobile()">Contact</a>
  <?php if ($loggedIn): ?>
    <a href="<?= $dashLink ?>">📊 Dashboard</a>
    <a href="logout.php">Logout</a>
  <?php else: ?>
    <a href="login.php"  onclick="closeMobile()">Login</a>
    <a href="signup.php" class="m-cta" onclick="closeMobile()">Sign Up Free</a>
  <?php endif; ?>
</div>

<!-- HERO -->
<section id="home">
  <div class="hero-content">
    <span class="hero-badge">✦ Trusted Dental Care Since 2010</span>
    <h1 class="hero-title">
      Your Smile, Our Priority <span class="emoji">😊</span>
    </h1>
    <p class="hero-sub">
      Experience world-class dental care with modern facilities and expert professionals
    </p>
    <div class="hero-btns">
      <a href="book-appointment.php" class="btn-primary">📅 Book Appointment</a>
      <a href="token-status.php"     class="btn-outline">🪪 Check Token Status</a>
    </div>
  </div>
</section>

<!-- ABOUT -->
<section id="about">
  <div class="about-inner">
    <div class="section-header reveal">
      <span class="section-label">About Us</span>
      <h2 class="section-title">About <?= $clinic_name ?></h2>
      <p class="section-sub" style="margin:0 auto;">
        With over 15 years of experience, we provide comprehensive dental care with a focus on patient comfort and satisfaction.
      </p>
    </div>
    <div class="features-row">
      <?php
      $features = [
        ['icon'=>'🏆','title'=>'Expert Care',    'desc'=>'Experienced dentists with proven track records'],
        ['icon'=>'🛡️','title'=>'Safe & Hygienic','desc'=>'State-of-the-art sterilization protocols'],
        ['icon'=>'👥','title'=>'Patient First',  'desc'=>'Personalized care tailored to your needs'],
      ];
      foreach ($features as $f): ?>
      <div class="feature-card reveal">
        <div class="feature-icon"><?= $f['icon'] ?></div>
        <div class="feature-title"><?= $f['title'] ?></div>
        <p class="feature-desc"><?= $f['desc'] ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- SERVICES -->
<section id="services">
  <div class="services-inner">
    <div class="section-header reveal" style="text-align:center;">
      <span class="section-label">What We Offer</span>
      <h2 class="section-title">Our Services</h2>
      <p class="section-sub" style="margin:0 auto;">Comprehensive dental solutions for the whole family</p>
    </div>
    <div class="services-grid">
      <?php
      $services = [
        ['emoji'=>'🦷','name'=>'Dental Cleaning', 'desc'=>'Professional teeth cleaning and polishing'],
        ['emoji'=>'💉','name'=>'Root Canal',       'desc'=>'Pain-free root canal treatments'],
        ['emoji'=>'✨','name'=>'Teeth Whitening',  'desc'=>'Brighten your smile with our whitening services'],
        ['emoji'=>'🦴','name'=>'Orthodontics',     'desc'=>'Braces and aligners for perfect teeth alignment'],
        ['emoji'=>'🔩','name'=>'Dental Implants',  'desc'=>'Permanent solutions for missing teeth'],
        ['emoji'=>'🚨','name'=>'Emergency Care',   'desc'=>'24/7 emergency dental services'],
      ];
      foreach ($services as $s): ?>
      <div class="service-card reveal">
        <span class="service-emoji"><?= $s['emoji'] ?></span>
        <div class="service-name"><?= $s['name'] ?></div>
        <p class="service-desc"><?= $s['desc'] ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CONTACT -->
<section id="contact">
  <div class="contact-inner">
    <div class="section-header reveal">
      <span class="section-label">Get In Touch</span>
      <h2 class="section-title">Contact Us</h2>
      <p class="section-sub" style="margin:0 auto;">Get in touch for appointments or inquiries</p>
    </div>
    <div class="contact-cards">
      <div class="contact-card reveal">
        <div class="contact-icon">📞</div>
        <div class="contact-label">Phone</div>
        <div class="contact-value"><?= $phone ?></div>
      </div>
      <div class="contact-card reveal">
        <div class="contact-icon">🕐</div>
        <div class="contact-label">Hours</div>
        <div class="contact-value"><?= $hours ?></div>
      </div>
      <div class="contact-card reveal">
        <div class="contact-icon">📍</div>
        <div class="contact-label">Address</div>
        <div class="contact-value"><?= $address ?></div>
      </div>
    </div>
  </div>
</section>

<!-- CHATBOT FAB -->
<button id="chat-fab" onclick="toggleChat()" aria-label="Open Chat">
  🦷
  <span class="fab-badge" id="fab-badge">1</span>
</button>

<!-- CHAT WINDOW -->
<div id="chat-window">
  <div class="chat-header">
    <div class="chat-avatar">🦷</div>
    <div class="chat-header-info">
      <div class="chat-header-name">DentaBot · Subhodaya Clinic</div>
      <div class="chat-header-status"><span class="status-dot"></span> Online · Ready to help</div>
    </div>
    <button class="chat-close" onclick="toggleChat()">✕</button>
  </div>
  <div class="chat-messages" id="chat-messages"></div>
  <div class="chat-suggestions">
    <button class="suggestion-chip" onclick="sendChip(this)">🕐 Clinic Hours</button>
    <button class="suggestion-chip" onclick="sendChip(this)">📍 Location</button>
    <button class="suggestion-chip" onclick="sendChip(this)">📞 Phone</button>
    <button class="suggestion-chip" onclick="sendChip(this)">🦷 Services</button>
    <button class="suggestion-chip" onclick="sendChip(this)">📅 Book Appointment</button>
    <button class="suggestion-chip" onclick="sendChip(this)">💰 Fees</button>
  </div>
  <div class="chat-input-row">
    <input id="chat-input" type="text" placeholder="Type your question..." autocomplete="off"
      onkeydown="if(event.key==='Enter') sendMessage()"/>
    <button id="chat-send" onclick="sendMessage()">➤</button>
  </div>
</div>

<!-- FOOTER -->
<footer>
  <p>© <?= $year ?> <?= $clinic_name ?>. All rights reserved.</p>
  <p>Your Smile, Our Priority 😊</p>
</footer>

<script>
// Navbar scroll
const navbar = document.getElementById('navbar');
window.addEventListener('scroll', () => navbar.classList.toggle('scrolled', window.scrollY > 20));

// Hamburger
const hamburger  = document.getElementById('hamburger');
const mobileMenu = document.getElementById('mobileMenu');
hamburger.addEventListener('click', () => mobileMenu.classList.toggle('open'));
function closeMobile() { mobileMenu.classList.remove('open'); }
document.addEventListener('click', e => {
  if (!navbar.contains(e.target) && !mobileMenu.contains(e.target)) closeMobile();
});

// Reveal
const reveals  = document.querySelectorAll('.reveal');
const observer = new IntersectionObserver(entries => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      const siblings = [...entry.target.parentElement.querySelectorAll('.reveal')];
      setTimeout(() => entry.target.classList.add('visible'), siblings.indexOf(entry.target) * 100);
      observer.unobserve(entry.target);
    }
  });
}, { threshold: 0.15 });
reveals.forEach(el => observer.observe(el));

// Smooth anchor scroll
document.querySelectorAll('a[href^="#"]').forEach(link => {
  link.addEventListener('click', e => {
    const t = document.querySelector(link.getAttribute('href'));
    if (t) { e.preventDefault(); t.scrollIntoView({ behavior:'smooth', block:'start' }); }
  });
});

// ── CHATBOT ──
const CLINIC = {
  name:"Subhodaya Clinic", phone:"+91 98765 43210",
  hours:"Monday to Saturday, 9 AM – 8 PM",
  address:"123 Health Street, Medical District",
  services:["Dental Cleaning","Root Canal","Teeth Whitening","Orthodontics","Dental Implants","Emergency Care (24/7)"],
  fees:{"Dental Cleaning":"₹500–₹800","Root Canal":"₹3,000–₹7,000",
    "Teeth Whitening":"₹4,000–₹8,000","Orthodontics":"₹20,000–₹60,000",
    "Dental Implants":"₹25,000–₹50,000","Emergency Care":"₹500 consultation"}
};

const L = s => `<a href="${s}" style="color:#3b5fe2;font-weight:600;text-decoration:underline;">`;
const BOT_RULES = [
  {pattern:/hi|hello|hey|good\s*(morning|afternoon|evening)|namaste/i,
    reply:()=>`Hello! 👋 Welcome to **${CLINIC.name}**! I'm DentaBot. How can I help you today?`},
  {pattern:/hour|time|open|close|timing|schedule|working/i,
    reply:()=>`🕐 **Clinic Hours**\nWe are open **${CLINIC.hours}**.\nClosed on Sundays & public holidays.`},
  {pattern:/location|address|where|direction|map|place/i,
    reply:()=>`📍 **Our Location**\n${CLINIC.address}\nCall for directions: ${CLINIC.phone}`},
  {pattern:/phone|contact|call|number|reach|whatsapp/i,
    reply:()=>`📞 **Contact Us**\nPhone: **${CLINIC.phone}**\n${CLINIC.address}`},
  {pattern:/service|treatment|offer|provide|do you|procedure/i,
    reply:()=>`🦷 **Our Services**\n${CLINIC.services.map(s=>`• ${s}`).join('\n')}`},
  {pattern:/fee|price|cost|charge|rate|how much|₹|rupee/i,
    reply:()=>`💰 **Approximate Fees**\n${Object.entries(CLINIC.fees).map(([k,v])=>`• ${k}: ${v}`).join('\n')}`},
  {pattern:/book|appointment|appoint|slot|visit/i,
    reply:()=>`📅 **Book an Appointment**\n${L('book-appointment.php')}Click here to book online</a>\nOr call: **${CLINIC.phone}**`},
  {pattern:/token|status|queue|waiting|position/i,
    reply:()=>`🪪 **Token Status**\n${L('token-status.php')}Click here to check your token</a>`},
  {pattern:/login|sign in|signin/i,
    reply:()=>`🔐 **Login**\n${L('login.php')}Click here to login</a>`},
  {pattern:/signup|sign up|register|create account/i,
    reply:()=>`📝 **Create Account**\n${L('signup.php')}Click here to sign up</a>`},
  {pattern:/emergency|urgent|pain|bleeding|accident|broken|swollen/i,
    reply:()=>`🚨 **Emergency Care**\n24/7 services available!\nCall: **${CLINIC.phone}**`},
  {pattern:/clean|cleaning|polish|scaling/i,
    reply:()=>`🦷 **Dental Cleaning** — ${CLINIC.fees["Dental Cleaning"]}\nRecommended every 6 months.`},
  {pattern:/root canal|rct|nerve/i,
    reply:()=>`💉 **Root Canal** — ${CLINIC.fees["Root Canal"]}\nPainless treatments available.`},
  {pattern:/whiten|whitening|bright|white teeth/i,
    reply:()=>`✨ **Teeth Whitening** — ${CLINIC.fees["Teeth Whitening"]}\nResults in 1–2 sessions!`},
  {pattern:/brace|aligner|ortho|crooked|alignment/i,
    reply:()=>`🦴 **Orthodontics** — ${CLINIC.fees["Orthodontics"]}\nFree consultation for first-timers!`},
  {pattern:/implant|missing teeth|replace teeth/i,
    reply:()=>`🔩 **Dental Implants** — ${CLINIC.fees["Dental Implants"]}\nLasts a lifetime with care!`},
  {pattern:/doctor|dentist|staff|team|who|specialist/i,
    reply:()=>`👨‍⚕️ **Our Team**\n15+ years of combined expertise.\nAll specialists are certified.`},
  {pattern:/insurance|cashless|claim|mediclaim/i,
    reply:()=>`💳 We accept most dental insurance plans.\nCall to confirm: **${CLINIC.phone}**`},
  {pattern:/parking|park/i,
    reply:()=>`🅿️ Free parking available at ${CLINIC.address}.`},
  {pattern:/thank|thanks|great|awesome|helpful|ok/i,
    reply:()=>`😊 You're welcome! Anything else I can help with?`},
  {pattern:/bye|goodbye|see you|cya/i,
    reply:()=>`👋 Goodbye! Have a wonderful day! 😊`},
];

let chatOpen = false;

function toggleChat() {
  chatOpen = !chatOpen;
  document.getElementById('chat-window').classList.toggle('open', chatOpen);
  document.getElementById('fab-badge').style.display = 'none';
  if (chatOpen && document.getElementById('chat-messages').children.length === 0) {
    setTimeout(() => botSay("👋 Hi! I'm **DentaBot** at **Subhodaya Clinic**.\n\nAsk me about hours, services, fees, or use the quick buttons below!"), 400);
  }
  if (chatOpen) setTimeout(() => document.getElementById('chat-input').focus(), 350);
}

function getTime() { return new Date().toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'}); }

function appendMsg(text, type) {
  const box  = document.getElementById('chat-messages');
  const wrap = document.createElement('div');
  wrap.style.cssText = `display:flex;flex-direction:column;align-items:${type==='user'?'flex-end':'flex-start'}`;
  const msg  = document.createElement('div');
  msg.className = `msg ${type}`;
  msg.innerHTML = text.replace(/\*\*(.*?)\*\*/g,'<strong>$1</strong>').replace(/\n/g,'<br>');
  const time = document.createElement('div');
  time.className = 'msg-time';
  time.style.textAlign = type==='user'?'right':'left';
  time.textContent = getTime();
  wrap.appendChild(msg); wrap.appendChild(time);
  box.appendChild(wrap); box.scrollTop = box.scrollHeight;
}

function showTyping() {
  const box = document.getElementById('chat-messages');
  const el  = document.createElement('div');
  el.className='typing-indicator'; el.id='typing';
  el.innerHTML='<div class="typing-dot"></div><div class="typing-dot"></div><div class="typing-dot"></div>';
  box.appendChild(el); box.scrollTop = box.scrollHeight;
}
function hideTyping() { const el=document.getElementById('typing'); if(el) el.remove(); }
function botSay(text) {
  showTyping();
  setTimeout(()=>{ hideTyping(); appendMsg(text,'bot'); }, 700 + Math.random()*400);
}
function getBotReply(input) {
  const lower = input.toLowerCase().trim();
  for (const rule of BOT_RULES) { if(rule.pattern.test(lower)) return rule.reply(); }
  return `🤔 I can help with:\n• ${L('book-appointment.php')}Book Appointment</a>\n• ${L('token-status.php')}Check Token</a>\n• Clinic hours, fees & services\n\nOr call **${CLINIC.phone}**`;
}
function sendMessage() {
  const input = document.getElementById('chat-input');
  const text  = input.value.trim();
  if (!text) return;
  appendMsg(text,'user'); input.value='';
  setTimeout(()=>botSay(getBotReply(text)),100);
}
function sendChip(btn) {
  const text = btn.textContent.replace(/^[^\w]+/,'').trim();
  appendMsg(text,'user');
  setTimeout(()=>botSay(getBotReply(text)),100);
}
</script>
</body>
</html>
