<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Vedit: an AI that edits your videos</title>
<meta name="description" content="Vedit is a Windows app that removes silences, adds captions, crops for Reels and TikTok, and learns how you like your videos cut. Try it with free credits.">
<link rel="icon" href="/icons/icon-192.png">
@include('partials.pwa-head')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,600;12..96,800&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#eef1f6; --panel:#ffffff; --ink:#14172b; --muted:#555b73;
  --violet:#5b3df5; --violet-dark:#4528d6; --amber:#ffb020; --track:#d5dae6; --line:#c9cfdd;
  --wave:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='28' height='40'%3E%3Cg fill='%23fff' fill-opacity='.8'%3E%3Crect x='1' y='14' width='3' height='12' rx='1.5'/%3E%3Crect x='5' y='8' width='3' height='24' rx='1.5'/%3E%3Crect x='9' y='12' width='3' height='16' rx='1.5'/%3E%3Crect x='13' y='4' width='3' height='32' rx='1.5'/%3E%3Crect x='17' y='10' width='3' height='20' rx='1.5'/%3E%3Crect x='21' y='15' width='3' height='10' rx='1.5'/%3E%3Crect x='25' y='6' width='3' height='28' rx='1.5'/%3E%3C/g%3E%3C/svg%3E");
}
@media (prefers-color-scheme:dark){
  :root{--bg:#0f1220;--panel:#181c30;--ink:#eceefb;--muted:#a3a9c4;--track:#262b45;--line:#2d3354;--violet:#7c63ff;--violet-dark:#9a86ff}
}
*{box-sizing:border-box}
html{scroll-behavior:smooth}
body{margin:0;background:var(--bg);color:var(--ink);font:400 1.0625rem/1.6 "Bricolage Grotesque",system-ui,-apple-system,"Segoe UI",sans-serif}
a{color:inherit}
:focus-visible{outline:3px solid var(--violet);outline-offset:3px;border-radius:4px}
.wrap{max-width:1080px;margin:0 auto;padding:0 1.25rem}
h1,h2,h3{line-height:1.1;margin:0;letter-spacing:-.02em}
h2{font-size:clamp(1.7rem,4vw,2.4rem);font-weight:800}
h3{font-size:1.15rem;font-weight:600;letter-spacing:-.01em}
p{margin:0}
.lead{color:var(--muted);max-width:34rem}

nav{display:flex;justify-content:space-between;align-items:center;padding:1.25rem 0}
.logo{font-weight:800;font-size:1.35rem;text-decoration:none;letter-spacing:-.03em}
.logo b{color:var(--violet)}
nav ul{display:flex;gap:1.5rem;list-style:none;margin:0;padding:0}
nav a{text-decoration:none;color:var(--muted)}
nav a:hover{color:var(--ink)}

.btn{display:inline-block;background:var(--violet);color:#fff;font-weight:600;text-decoration:none;padding:.85rem 1.4rem;border-radius:10px;border:2px solid var(--violet)}
.btn:hover{background:var(--violet-dark);border-color:var(--violet-dark)}
.btn.ghost{background:transparent;color:var(--ink);border-color:var(--line)}
.btn.ghost:hover{border-color:var(--ink);background:transparent}

/* hero */
.hero{padding:3.5rem 0 4rem}
.hero h1{font-size:clamp(2.5rem,7.5vw,5rem);font-weight:800;max-width:15ch}
.hero .lead{margin-top:1.4rem;font-size:1.2rem}
.cta{display:flex;flex-wrap:wrap;gap:.8rem;margin-top:2rem}
.fine{margin-top:.9rem;font-size:.95rem;color:var(--muted)}

/* the timeline: the one memorable thing */
.timeline{margin-top:3.5rem;background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:1.1rem 1.1rem .9rem}
.track{display:flex;height:68px;background:var(--track);border-radius:9px;padding:7px;overflow:hidden}
.s{flex:none;width:var(--w);margin-right:3px;border-radius:6px;background:var(--violet) var(--wave) repeat-x center/auto 68%}
.g{flex:none;width:var(--w);margin-right:3px;border-radius:4px;background:repeating-linear-gradient(135deg,var(--amber) 0 4px,transparent 4px 9px);animation:close 1.1s 1.2s ease-in-out forwards}
@keyframes close{to{width:0;margin-right:0;opacity:0}}
.legend{display:flex;flex-wrap:wrap;gap:.4rem 1.5rem;margin-top:.8rem;font-size:.95rem;color:var(--muted)}
.legend span::before{content:"";display:inline-block;width:.95rem;height:.95rem;border-radius:3px;margin-right:.45rem;vertical-align:-.15rem;background:var(--violet)}
.legend .cut::before{background:repeating-linear-gradient(135deg,var(--amber) 0 3px,transparent 3px 6px)}

section{padding:4rem 0}
section>.wrap>h2{max-width:20ch}

/* steps: a real sequence, so numbered */
.steps{display:grid;grid-template-columns:repeat(3,1fr);gap:2rem;margin:2.5rem 0 0;padding:0;list-style:none;counter-reset:s}
.steps li{counter-increment:s;border-top:3px solid var(--ink);padding-top:1rem}
.steps li::before{content:counter(s);display:block;font-size:2.6rem;font-weight:800;color:var(--violet);line-height:1;margin-bottom:.7rem}
.steps p{color:var(--muted);margin-top:.4rem}
.say{display:inline-block;margin-top:.7rem;padding:.5rem .8rem;background:var(--panel);border:1px solid var(--line);border-radius:8px;font-size:.95rem}

/* features as plain rows, not a card grid */
dl.features{margin:2.5rem 0 0;border-top:1px solid var(--line)}
.features div{display:grid;grid-template-columns:minmax(0,15rem) 1fr;gap:1.5rem;padding:1.1rem 0;border-bottom:1px solid var(--line)}
.features dt{font-weight:600}
.features dd{margin:0;color:var(--muted);max-width:44rem}

/* pricing */
.plans{display:grid;grid-template-columns:repeat(3,1fr);gap:1.25rem;margin-top:2.5rem;align-items:stretch}
.plan{background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:1.5rem;display:flex;flex-direction:column}
.plan.best{border:2px solid var(--violet)}
.tag{align-self:flex-start;background:var(--violet);color:#fff;font-size:.85rem;font-weight:600;padding:.15rem .6rem;border-radius:99px;margin-bottom:.6rem}
.price{font-size:2.4rem;font-weight:800;letter-spacing:-.03em;margin-top:.6rem;line-height:1}
.price small{font-size:1rem;font-weight:400;color:var(--muted);letter-spacing:0}
.per{color:var(--muted);margin-top:.4rem}
.plan ul{margin:1.1rem 0 1.5rem;padding-left:1.1rem;color:var(--muted);flex:1}
.plan .btn{text-align:center}
.note{margin-top:1.2rem;color:var(--muted);font-size:.95rem}

details{border-bottom:1px solid var(--line);padding:1rem 0}
details:first-of-type{border-top:1px solid var(--line)}
summary{cursor:pointer;font-weight:600;font-size:1.1rem}
details p{color:var(--muted);margin-top:.6rem;max-width:44rem}
.faq{margin-top:2rem}

.final{background:var(--ink);color:var(--bg);border-radius:18px;padding:3rem 2rem;margin:2rem 0 3rem}
.final h2{max-width:18ch;color:inherit}
.final p{margin-top:.8rem;opacity:.8;max-width:32rem}
.final .btn{margin-top:1.6rem}
footer{border-top:1px solid var(--line);padding:1.8rem 0 2.5rem;color:var(--muted);font-size:.95rem}
footer .wrap{display:flex;flex-wrap:wrap;justify-content:space-between;gap:1rem}
footer a{margin-left:1.2rem}

@media (max-width:820px){
  nav ul{display:none}
  .steps,.plans{grid-template-columns:1fr}
  .features div{grid-template-columns:1fr;gap:.3rem}
  .hero{padding-top:1.5rem}
}
@media (prefers-reduced-motion:reduce){
  .g{animation:none;width:0;margin-right:0;opacity:0}
  html{scroll-behavior:auto}
}
</style>
</head>
<body>
<div class="wrap">
  <nav aria-label="Main">
    <a class="logo" href="#top"><b>Ve</b>dit</a>
    <ul>
      <li><a href="#how">How it works</a></li>
      <li><a href="#features">What it does</a></li>
      <li><a href="#pricing">Pricing</a></li>
      <li><a href="#faq">Questions</a></li>
    </ul>
    <!-- CHANGE: point to your real download file -->
    <a class="btn" href="/studio">Open Studio</a>
  </nav>

  <header class="hero" id="top">
    <h1>Describe the edit. Vedit cuts it.</h1>
    <p class="lead">Vedit is a Windows app that removes silences, adds captions, crops for Reels and TikTok, and mixes in music. Tell it what you want in plain words, and it learns how you like your videos cut.</p>
    <div class="cta">
      <a class="btn" href="/studio">Open Web Studio (Free)</a>
      <button type="button" class="btn ghost" data-vedit-install-btn onclick="veditTriggerInstall()">📲 Install App</button>
      <a class="btn ghost" href="#pricing">See pricing</a>
    </div>
    <p class="fine">Free trial credits when you sign up. No card needed.</p>

    <div class="timeline" role="img" aria-label="A video timeline where the silent gaps between speech close up automatically">
      <div class="track">
        <div class="s" style="--w:18%"></div><div class="g" style="--w:8%"></div>
        <div class="s" style="--w:22%"></div><div class="g" style="--w:6%"></div>
        <div class="s" style="--w:14%"></div><div class="g" style="--w:10%"></div>
        <div class="s" style="--w:19%"></div>
      </div>
      <div class="legend"><span>Speech, kept</span><span class="cut">Silence, removed</span></div>
    </div>
  </header>
</div>

<section id="how">
  <div class="wrap">
    <h2>From raw footage to finished video in three steps</h2>
    <ol class="steps">
      <li>
        <h3>Open Studio and sign up</h3>
        <p>Install Vedit on your Windows PC, create an account, and your free credits are ready.</p>
      </li>
      <li>
        <h3>Drop in a video and say what you want</h3>
        <p>Write it the way you’d brief a human editor.</p>
        <span class="say">“Cut the silences, add captions, make it vertical.”</span>
      </li>
      <li>
        <h3>Watch it, then give feedback</h3>
        <p>Open Studio the result. Tell Vedit what to change, and it remembers your taste next time.</p>
      </li>
    </ol>
  </div>
</section>

<section id="features">
  <div class="wrap">
    <h2>What Vedit can do for you</h2>
    <dl class="features">
      <div><dt>Remove silences</dt><dd>Finds the dead air and cuts it out, so your pacing stays tight.</dd></div>
      <div><dt>Add captions</dt><dd>Transcribes the speech and burns clean, bold captions into the video.</dd></div>
      <div><dt>Vertical, square or wide</dt><dd>Crops one video to 9:16, 1:1 or 16:9 for each platform.</dd></div>
      <div><dt>Auto zoom</dt><dd>Adds punch-in zooms on alternating lines of speech so talking videos feel less static.</dd></div>
      <div><dt>Background music</dt><dd>Mixes in your own music track and lowers it automatically while someone is talking.</dd></div>
      <div><dt>Learns your style</dt><dd>Write your editing rules once, and send feedback after each edit. Vedit uses both on the next job.</dd></div>
      <div><dt>Your files stay with you</dt><dd>Editing runs on your own computer. Your video files are never uploaded. Only the transcript and your instructions go to the AI.</dd></div>
    </dl>
  </div>
</section>

<section id="demo-showcase" style="padding:4.5rem 1.25rem;max-width:980px;margin:0 auto;text-align:center;">
  <div style="display:inline-block;padding:0.35rem 0.9rem;border-radius:999px;background:rgba(147,51,234,0.16);border:1px solid rgba(168,85,247,0.35);color:#c4b5fd;font-size:0.8rem;font-weight:700;letter-spacing:0.06em;margin-bottom:0.85rem;">
    SEE VEDIT AI IN ACTION
  </div>
  <h2 style="font-size:clamp(1.65rem,3.4vw,2.35rem);font-weight:800;margin:0 0 0.65rem;color:#f8fafc;">
    From Raw Clips to Finished Video in Minutes
  </h2>
  <p style="color:#94a3b8;max-width:620px;margin:0 auto 2rem;font-size:1rem;line-height:1.55;">
    Watch how Vedit AI analyses your footage, removes dead air, adds captions, and builds a ready-to-edit timeline automatically.
  </p>
  <div style="position:relative;border-radius:18px;overflow:hidden;border:1px solid rgba(168,85,247,0.35);background:#05050a;box-shadow:0 20px 55px rgba(0,0,0,0.55),0 0 0 1px rgba(255,255,255,0.04);">
    <video
      src="/demo-video"
      controls
      playsinline
      preload="metadata"
      style="width:100%;max-height:540px;display:block;background:#000;object-fit:contain;"
    >
      Your browser does not support HTML5 video playback.
    </video>
  </div>
</section>

<section id="pricing">
  <div class="wrap">
    <h2>Pay once, or subscribe and save</h2>
    <p class="lead" style="margin-top:1rem">Each AI video edit job costs 3 credits. You buy inside the app after you sign up.</p>
    <!-- Dynamically rendered from database plans table (Editable via Developer Control Centre) -->
    <div class="plans">
      @if(isset($plans) && $plans->count() > 0)
        @foreach($plans as $plan)
          @php
            $sym = match(strtoupper($plan->currency ?? 'NGN')) {
              'NGN' => '₦',
              'USD' => '$',
              'GBP' => '£',
              'EUR' => '€',
              'GHS' => '₵',
              default => strtoupper($plan->currency) . ' ',
            };
            $creditsPerEdit = max(1, (int) config('vedit.credits_per_edit', 3));
            $editsCount = max(1, (int) floor($plan->credits / $creditsPerEdit));
          @endphp
          <article class="plan {{ $plan->type === 'yearly' ? 'best' : '' }}">
            @if($plan->type === 'yearly')
              <span class="tag">Best value</span>
            @endif
            <h3>{{ $plan->name }}</h3>
            <p class="price">
              {{ $sym }}{{ number_format($plan->price_minor / 100) }} @if($plan->type === 'monthly')<small>/ month</small>@elseif($plan->type === 'yearly')<small>/ year</small>@endif
            </p>
            <p class="per">
              {{ $sym }}{{ number_format(($plan->price_minor / 100) / $editsCount) }} per edit{{ $plan->type === 'yearly' ? '. Two months free.' : '' }}
            </p>
            <ul>
              <li>{{ $plan->credits }} credits ({{ $editsCount }} {{ $editsCount === 1 ? 'edit' : 'edits' }}) {{ $plan->type === 'yearly' ? 'for the year' : ($plan->type === 'monthly' ? 'every month' : '') }}</li>
              @if($plan->type === 'onetime')
                <li>Pay once, no subscription</li>
                <li>Use them whenever you like</li>
              @elseif($plan->type === 'monthly')
                <li>Cancel when you want</li>
                <li>Rollover unused credits</li>
              @else
                <li>Lowest price per edit</li>
                <li>Priority rendering speed</li>
              @endif
            </ul>
            <a class="btn {{ $plan->type === 'yearly' ? '' : 'ghost' }}" href="/studio">Start free</a>
          </article>
        @endforeach
      @else
        <article class="plan">
          <h3>One-time pack</h3>
          <p class="price">₦5,000</p>
          <p class="per">₦1,000 per edit</p>
          <ul><li>5 edits</li><li>Pay once, no subscription</li><li>Use them whenever you like</li></ul>
          <a class="btn ghost" href="/studio">Start free</a>
        </article>
        <article class="plan">
          <h3>Monthly</h3>
          <p class="price">₦15,000<small> / month</small></p>
          <p class="per">₦750 per edit</p>
          <ul><li>20 edits every month</li><li>Cancel when you want</li></ul>
          <a class="btn ghost" href="/studio">Start free</a>
        </article>
        <article class="plan best">
          <span class="tag">Best value</span>
          <h3>Yearly</h3>
          <p class="price">₦150,000<small> / year</small></p>
          <p class="per">₦625 per edit. Two months free.</p>
          <ul><li>240 edits for the year</li><li>Lowest price per edit</li></ul>
          <a class="btn" href="/studio">Start free</a>
        </article>
      @endif
    </div>
    <p class="note">Payments are handled securely by Paystack.</p>
  </div>
</section>

<section id="faq">
  <div class="wrap">
    <h2>Questions people ask</h2>
    <div class="faq">
      <details><summary>What is a credit?</summary><p>One credit covers one edit job: you describe what you want, and Vedit delivers the finished video.</p></details>
      <details><summary>What if an edit fails?</summary><p>If Vedit can’t finish an edit, the credit is returned to your account automatically.</p></details>
      <details><summary>Do credits expire?</summary><p>No. Unused credits stay in your account.</p></details> <!-- CHANGE if you add expiry later -->
      <details><summary>Do my videos get uploaded?</summary><p>No. Cutting, captions and cropping all happen on your computer. Only the text transcript and your instructions are sent to the AI.</p></details>
      <details><summary>Do I need internet?</summary><p>Yes, so Vedit can reach the AI and check your credits. Your first edit also downloads a speech model, which takes a few minutes.</p></details>
      <details><summary>Which computers does it run on?</summary><p>Windows 10 and 11. A Mac version is not available yet.</p></details>
    </div>
  </div>
</section>

<div class="wrap">
  <div class="final">
    <h2>Try your first edit today</h2>
    <p>Sign up, use your free credits on a real video, and see if Vedit fits how you work.</p>
    <a class="btn" href="/studio">Open Web Studio (Free)</a>
  </div>
</div>

<footer>
  <div class="wrap">
    <span>© 2026 Vedit</span>
    <span>
      <!-- CHANGE: real links and email -->
      <a href="mailto:hello@yourdomain.com">hello@yourdomain.com</a>
      <a href="terms.html">Terms</a>
      <a href="privacy.html">Privacy</a>
    </span>
  </div>
</footer>
@include('partials.pwa-runtime')
</body>
</html>
