<?php
session_start();
require_once 'config/database.php';
require_once 'classes/Auth.php';

// Redirect if already logged in — role-aware
if (Auth::isLoggedIn()) {
    Auth::redirectToDashboard();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password =      $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Both email and password are required.';
    } else {
        $result = Auth::login($email, $password);
        if ($result['success']) {
            Auth::redirectToDashboard(); // ← goes to correct dashboard per role
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>PESO Balayan — Secure Login</title>
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;600;700;800&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet"/>
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  :root {
    --navy:#0d1b3e; --navy-mid:#122254; --royal:#1a3a8f; --royal-light:#2350c0;
    --red:#c0392b; --gold:#e8b84b; --off-white:#f4f6fb; --white:#ffffff;
    --muted:#8594b8; --border:#d1d9ee; --radius:12px;
  }
  html,body{height:100%;font-family:'Barlow',sans-serif;background:var(--navy);}
  .wrapper{display:flex;min-height:100vh;}

  /* LEFT */
  .left{width:42%;background:linear-gradient(165deg,var(--navy) 0%,var(--navy-mid) 55%,#0e2060 100%);display:flex;flex-direction:column;align-items:center;justify-content:center;padding:3rem 2.5rem;position:relative;overflow:hidden;}
  .left::before{content:'';position:absolute;top:-120px;right:-80px;width:400px;height:400px;border-radius:50%;background:radial-gradient(circle,rgba(26,58,143,0.3) 0%,transparent 70%);pointer-events:none;}
  .dot-bg{position:absolute;inset:0;background-image:radial-gradient(rgba(255,255,255,0.055) 1px,transparent 1px);background-size:24px 24px;pointer-events:none;}
  .left-accent{position:absolute;bottom:0;left:0;width:100%;height:5px;background:linear-gradient(90deg,var(--red),var(--royal-light));}
  .lc{position:relative;z-index:2;text-align:center;animation:fadeUp .8s ease both;}
  .peso-logo{width:124px;height:124px;object-fit:contain;border-radius:50%;border:4px solid rgba(255,255,255,0.12);box-shadow:0 0 40px rgba(26,58,143,0.5),0 4px 20px rgba(0,0,0,0.4);margin-bottom:1.8rem;background:white;padding:4px;}
  .ltitle{font-family:'Barlow Condensed',sans-serif;font-size:5rem;font-weight:800;letter-spacing:.08em;color:var(--white);line-height:1;margin-bottom:.2rem;text-shadow:0 2px 20px rgba(0,0,0,.3);}
  .lsub{font-family:'Barlow Condensed',sans-serif;font-size:.95rem;font-weight:600;letter-spacing:.18em;text-transform:uppercase;color:var(--muted);margin-bottom:.1rem;}
  .lloc{font-family:'Barlow Condensed',sans-serif;font-size:1.5rem;font-weight:700;letter-spacing:.1em;color:var(--gold);text-transform:uppercase;margin-bottom:2rem;}
  .divider{width:50px;height:3px;margin:0 auto 1.8rem;background:linear-gradient(90deg,var(--royal-light),var(--gold));border-radius:2px;}
  .wblock{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);border-left:4px solid var(--gold);border-radius:8px;padding:.9rem 1.3rem;max-width:290px;text-align:left;margin:0 auto;}
  .wlabel{font-size:.65rem;font-weight:700;letter-spacing:.2em;text-transform:uppercase;color:var(--gold);margin-bottom:.25rem;}
  .wtext{font-size:.95rem;font-weight:500;color:var(--white);line-height:1.4;}
  .sinfo{margin-top:2rem;display:inline-flex;align-items:center;gap:.5rem;font-size:.68rem;font-weight:600;letter-spacing:.12em;text-transform:uppercase;color:var(--muted);border:1px solid rgba(255,255,255,.08);border-radius:20px;padding:.35rem .9rem;background:rgba(255,255,255,.03);}
  .pulse{width:6px;height:6px;background:var(--gold);border-radius:50%;animation:pulse 2s infinite;}

  /* Credential hint box */
  .cred-hint{margin-top:1.5rem;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:.8rem 1.1rem;max-width:290px;text-align:left;}
  .cred-hint p{font-size:.7rem;color:rgba(255,255,255,.5);margin-bottom:.4rem;font-weight:600;letter-spacing:.1em;text-transform:uppercase;}
  .cred-hint code{display:block;font-size:.72rem;color:var(--gold);background:rgba(0,0,0,.2);padding:.2rem .5rem;border-radius:4px;margin-bottom:.3rem;font-family:monospace;}

  /* RIGHT */
  .right{flex:1;background:var(--off-white);display:flex;align-items:center;justify-content:center;padding:3rem 2rem;position:relative;overflow:hidden;}
  .right::before{content:'';position:absolute;inset:0;background:radial-gradient(ellipse at 75% 10%,rgba(26,58,143,.05) 0%,transparent 50%),radial-gradient(ellipse at 25% 90%,rgba(192,57,43,.04) 0%,transparent 50%);pointer-events:none;}
  .card{position:relative;z-index:2;width:100%;max-width:420px;animation:fadeUp .9s .1s ease both;}
  .bb-wrap{text-align:center;margin-bottom:1.4rem;}
  .bb-logo{width:100px;height:auto;object-fit:contain;filter:drop-shadow(0 4px 12px rgba(13,27,62,.12));}
  .lhead{text-align:center;margin-bottom:2rem;}
  .lhead h2{font-family:'Barlow Condensed',sans-serif;font-size:2.3rem;font-weight:800;letter-spacing:.06em;color:var(--navy);line-height:1;margin-bottom:.35rem;}
  .lhead p{font-size:.84rem;color:var(--muted);}
  .lhead .bar{width:38px;height:3px;background:linear-gradient(90deg,var(--royal),var(--red));border-radius:2px;margin:.8rem auto 0;}
  .aerr{background:#fdf0ef;border:1px solid #f5c6c2;border-left:4px solid var(--red);color:#922b21;border-radius:8px;padding:.7rem 1rem;font-size:.84rem;margin-bottom:1.2rem;font-weight:500;}
  .fg{margin-bottom:1.2rem;}
  .fg label{display:block;font-size:.75rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--royal);margin-bottom:.45rem;}
  .iw{position:relative;}
  .ico{position:absolute;left:.9rem;top:50%;transform:translateY(-50%);color:var(--muted);pointer-events:none;}
  .fc{width:100%;padding:.8rem 1rem .8rem 2.6rem;border:1.5px solid var(--border);border-radius:var(--radius);background:var(--white);font-family:'Barlow',sans-serif;font-size:.9rem;color:var(--navy);outline:none;transition:border-color .2s,box-shadow .2s;}
  .fc:focus{border-color:var(--royal-light);box-shadow:0 0 0 3px rgba(35,80,192,.1);}
  .fc::placeholder{color:#bbc4d8;font-style:italic;}
  .forgot{display:block;text-align:right;font-size:.77rem;color:var(--muted);text-decoration:none;font-weight:500;margin-top:.35rem;transition:color .2s;}
  .forgot:hover{color:var(--royal);}
  .btn-login{width:100%;padding:.9rem;background:linear-gradient(135deg,var(--royal),var(--royal-light));color:white;border:none;border-radius:var(--radius);font-family:'Barlow Condensed',sans-serif;font-size:1.1rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;cursor:pointer;margin-top:1.4rem;position:relative;overflow:hidden;transition:transform .15s,box-shadow .2s;box-shadow:0 4px 18px rgba(26,58,143,.3);}
  .btn-login::after{content:'';position:absolute;top:0;left:-100%;width:60%;height:100%;background:rgba(255,255,255,.1);transform:skewX(-20deg);transition:left .4s;}
  .btn-login:hover::after{left:140%;}
  .btn-login:hover{transform:translateY(-1px);box-shadow:0 6px 24px rgba(26,58,143,.38);}
  .or-div{display:flex;align-items:center;gap:.8rem;margin:1.3rem 0 1.1rem;color:var(--muted);font-size:.75rem;font-weight:600;letter-spacing:.1em;text-transform:uppercase;}
  .or-div::before,.or-div::after{content:'';flex:1;height:1px;background:var(--border);}
  .btn-create{width:100%;padding:.82rem;background:transparent;color:var(--royal);border:2px solid var(--royal);border-radius:var(--radius);font-family:'Barlow Condensed',sans-serif;font-size:1rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;cursor:pointer;transition:background .2s,color .2s,transform .15s;}
  .btn-create:hover{background:var(--royal);color:white;transform:translateY(-1px);}
  .foot{text-align:center;margin-top:1.8rem;font-size:.7rem;color:var(--muted);line-height:1.7;}
  .foot strong{color:var(--navy);}
  @keyframes fadeUp{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:translateY(0)}}
  @keyframes pulse{0%,100%{opacity:1}50%{opacity:.4}}
  @media(max-width:780px){.wrapper{flex-direction:column}.left{width:100%;padding:2rem 1.5rem}.ltitle{font-size:3.5rem}.peso-logo{width:88px;height:88px}}
</style>
</head>
<body>
<div class="wrapper">

  <!-- LEFT -->
  <div class="left">
    <div class="dot-bg"></div>
    <div class="left-accent"></div>
    <div class="lc">
      <img src="assets/peso-logo.jpg" alt="PESO" class="peso-logo" onerror="this.style.opacity='.4'"/>
      <div class="ltitle">PESO</div>
      <div class="lsub">Public Employment Service Office</div>
      <div class="lloc">Balayan</div>
      <div class="divider"></div>
      <div class="wblock">
        <div class="wlabel">Authorization Required</div>
        <div class="wtext">Sign in with your assigned staff credentials to access the portal.</div>
      </div>

      <div class="sinfo"><span class="pulse"></span>Internal Management System</div>
    </div>
  </div>

  <!-- RIGHT -->
  <div class="right">
    <div class="card">
      <div class="bb-wrap">
        <img src="assets/bb-logo.jpg" alt="Bagong Balayan" class="bb-logo" onerror="this.style.opacity='.4'"/>
      </div>
      <div class="lhead">
        <h2>Sign-in</h2>
        <p>PESO Balayan — Internal Staff Portal</p>
        <div class="bar"></div>
      </div>

      <?php if ($error): ?>
        <div class="aerr">⚠ <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" autocomplete="off">
        <div class="fg">
          <label>Email Address</label>
          <div class="iw">
            <svg class="ico" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
            <input type="email" name="email" class="fc" placeholder="your@email.com" required
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"/>
          </div>
        </div>
        <div class="fg">
          <label>Password</label>
          <div class="iw">
            <svg class="ico" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <input type="password" name="password" class="fc" placeholder="••••••••••" required/>
          </div>
          <a href="mailto:superadmin@peso-balayan.gov.ph" class="forgot">Forgot password? Contact the Super Administrator</a>
        </div>
        <button type="submit" class="btn-login">🔐 &nbsp;Secure Login</button>
        <div class="or-div">or</div>
        <button type="button" class="btn-create" onclick="window.location.href='register.php'">+ &nbsp;Create Account</button>
      </form>

      <div class="foot">
        <strong>PESO-Balayan Internal Management and Information System</strong><br/>
        Automated Qualification Filtering &amp; Decision Support Analytics<br/>
        &copy; <?= date('Y') ?> Public Employment Service Office — Balayan
      </div>
    </div>
  </div>

</div>
</body>
</html>
