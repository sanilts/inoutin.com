<?php
/**
 * New Year flyer for the home hero: an airliner in brand colours trailing a
 * "Happy New Year 2027!" banner, with confetti streaming from the engine.
 * Drawn here (no image files, no scripts). Faces left; the home page script
 * flies it in from the right.
 */
$year = (int) date('n') === 12 ? (int) date('Y') + 1 : (int) date('Y');
$windows = '';
for ($x = 96; $x <= 252; $x += 17) {
    $windows .= '<circle cx="' . $x . '" cy="48" r="3.1" fill="url(#ny-glass)"/>';
}
?>
<svg class="flyer" id="flyer" viewBox="0 -34 560 144" aria-hidden="true" focusable="false">
  <defs>
    <linearGradient id="ny-body" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FFFFFF"/><stop offset=".55" stop-color="#F3F4F9"/><stop offset="1" stop-color="#D5D8E4"/></linearGradient>
    <linearGradient id="ny-wing" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#E9EBF3"/><stop offset="1" stop-color="#BFC4D4"/></linearGradient>
    <linearGradient id="ny-far" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#D3D7E4"/><stop offset="1" stop-color="#A9AFC3"/></linearGradient>
    <linearGradient id="ny-pink" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FF5C92"/><stop offset=".5" stop-color="#F0306E"/><stop offset="1" stop-color="#B01049"/></linearGradient>
    <radialGradient id="ny-gold" cx=".35" cy=".35" r=".7"><stop offset="0" stop-color="#FFF4C2"/><stop offset=".5" stop-color="#F2C14E"/><stop offset="1" stop-color="#A8771A"/></radialGradient>
    <linearGradient id="ny-goldl" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FFE9A0"/><stop offset=".5" stop-color="#E5B23C"/><stop offset="1" stop-color="#9C6D14"/></linearGradient>
    <linearGradient id="ny-ribbon" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FFFDF8"/><stop offset="1" stop-color="#F3E6D3"/></linearGradient>
    <linearGradient id="ny-glass" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#4A5378"/><stop offset="1" stop-color="#232942"/></linearGradient>
  </defs>

  <!-- tow line and banner trailing behind -->
  <path d="M352 48 C 360 50, 365 53, 370 56" stroke="#C9A24A" stroke-width="1.4" fill="none"/>
  <g class="ban">
    <path d="M370 56 C 410 44, 440 70, 480 58 S 540 46, 556 56" stroke="url(#ny-goldl)" stroke-width="30" fill="none">
      <animate attributeName="d" dur="2.4s" repeatCount="indefinite" values="M370 56 C 410 44, 440 70, 480 58 S 540 46, 556 56;M370 56 C 410 68, 440 44, 480 56 S 540 68, 556 58;M370 56 C 410 44, 440 70, 480 58 S 540 46, 556 56"/>
    </path>
    <path id="ny-wave" d="M370 56 C 410 44, 440 70, 480 58 S 540 46, 556 56" stroke="url(#ny-ribbon)" stroke-width="26" fill="none">
      <animate attributeName="d" dur="2.4s" repeatCount="indefinite" values="M370 56 C 410 44, 440 70, 480 58 S 540 46, 556 56;M370 56 C 410 68, 440 44, 480 56 S 540 68, 556 58;M370 56 C 410 44, 440 70, 480 58 S 540 46, 556 56"/>
    </path>
    <text dy="4.8" font-size="14" font-weight="800" fill="#C81E57" letter-spacing=".1"><textPath href="#ny-wave" startOffset="50%" text-anchor="middle">Happy New Year <?= $year ?>!</textPath></text>
  </g>

  <!-- far wing, behind the fuselage -->
  <path d="M166 40 C 186 28, 212 17, 236 11 L 266 11 C 250 23, 232 33, 214 41 Z" fill="url(#ny-far)"/>
  <circle class="tw" cx="264" cy="12" r="2.2" fill="#8DE8C4"/>

  <!-- tail fin -->
  <path d="M266 36 C 276 16, 292 -6, 314 -18 L 336 -18 C 332 2, 322 24, 312 39 Z" fill="url(#ny-pink)"/>
  <path d="M314 -18 C 310 0, 302 20, 294 34" stroke="#FFFFFF" stroke-width="1.8" opacity=".3" fill="none"/>
  <path d="M296 -2 C 304 4, 309 13, 310 24" stroke="#FFFFFF" stroke-width="3.2" fill="none" stroke-linecap="round" opacity=".92"/>

  <!-- tailplane -->
  <path d="M296 50 C 313 46, 334 42, 352 41 L 354 50 C 336 54, 316 58, 300 59 Z" fill="url(#ny-wing)"/>

  <!-- fuselage -->
  <path d="M12 56 C 28 42, 64 35, 124 34 L 268 34 C 296 35, 314 42, 326 53 C 314 64, 296 71, 268 73 L 122 73 C 62 72, 28 69, 12 56 Z" fill="url(#ny-body)"/>
  <path d="M30 48 C 70 40, 130 37, 200 37 L 266 37" stroke="#FFFFFF" stroke-width="2.2" opacity=".85" fill="none"/>
  <path d="M38 57 C 64 50, 116 47, 174 46 L 292 46 C 300 46, 306 48, 310 51" stroke="url(#ny-pink)" stroke-width="4.5" fill="none" stroke-linecap="round"/>
  <path d="M22 64 C 60 70, 140 72, 230 71 L 268 70" stroke="#A9AFC3" stroke-width="2.4" opacity=".55" fill="none"/>
  <path d="M28 54 C 40 46, 54 42, 68 41 L 66 52 C 52 53, 38 54, 28 54 Z" fill="url(#ny-glass)"/>
  <path d="M31 51 C 41 46, 51 44, 61 43" stroke="#9FB0D8" stroke-width="1.2" opacity=".65" fill="none"/>
  <?= $windows ?>
  <rect x="80" y="40" width="9" height="19" rx="4.5" fill="none" stroke="#B9BECE" stroke-width="1.2"/>

  <!-- near wing and engine -->
  <path d="M152 63 C 172 80, 200 98, 226 107 L 258 107 C 242 88, 224 73, 208 64 Z" fill="url(#ny-far)"/>
  <path d="M166 70 C 188 86, 212 99, 234 106" stroke="#FFFFFF" stroke-width="1.6" opacity=".45" fill="none"/>
  <path d="M196 76 L 224 76 L 220 86 L 200 86 Z" fill="url(#ny-far)"/>
  <circle class="tw" cx="256" cy="106" r="2.4" fill="#FF8A8A"/>
  <g>
    <rect x="186" y="79" width="56" height="23" rx="11.5" fill="url(#ny-body)"/>
    <path d="M186 90.5 H 242" stroke="url(#ny-pink)" stroke-width="2.6" opacity=".7"/>
    <ellipse cx="188" cy="90.5" rx="5.5" ry="11.5" fill="#2A2D4A"/>
    <ellipse class="glow" cx="188" cy="90.5" rx="3" ry="7" fill="#FFE9A0" opacity=".3"/>
  </g>

  <!-- confetti streaming from the engine -->
  <g>
    <rect class="bit" style="animation-delay:-0s" x="246" y="86" width="4" height="2.6" rx="1" fill="#F0306E"/>
    <rect class="bit" style="animation-delay:-0.3s" x="252" y="94" width="3.4" height="2.4" rx="1" fill="#F2C14E"/>
    <circle class="bit" style="animation-delay:-0.6s" cx="248" cy="80" r="1.7" fill="#8DE8C4"/>
    <rect class="bit" style="animation-delay:-0.9s" x="258" y="88" width="4.2" height="2.4" rx="1" fill="#FFFFFF"/>
    <circle class="bit" style="animation-delay:-1.2s" cx="262" cy="98" r="1.5" fill="#F0306E"/>
    <rect class="bit" style="animation-delay:-1.5s" x="276" y="80" width="3.6" height="2.6" rx="1" fill="#7FC8FF"/>
    <circle class="bit" style="animation-delay:-1.8s" cx="266" cy="103" r="1.8" fill="#F2C14E"/>
    <rect class="bit" style="animation-delay:-2.1s" x="288" y="94" width="3.2" height="2.2" rx="1" fill="#FFE9A0"/>
    <circle class="bit" style="animation-delay:-2.4s" cx="296" cy="84" r="1.4" fill="#FF7FB0"/>
  </g>
</svg>
