<?php
/**
 * Christmas sleigh for the home hero: two galloping reindeer, Santa in a lacquered sleigh,
 * and a "Happy Christmas!" banner rippling behind. Drawn here (no image files, no scripts).
 * Faces left; the home page script flies it in from the right.
 */
$deer = static function (string $id): string {
    return '
      <g class="body">
        <path class="leg lf" d="M30 37 C 24 41, 17 43, 8 43" />
        <path class="leg far lf2" d="M35 39 C 29 45, 22 49, 13 51" />
        <path class="leg lb" d="M74 37 C 82 41, 90 43, 99 41" />
        <path class="leg far lb2" d="M70 39 C 78 45, 86 49, 95 50" />
        <path d="M27 30 C 30 21, 58 18, 73 22 C 84 25, 89 32, 85 38 C 79 44, 56 45, 39 43 C 30 42, 24 37, 27 30 Z" fill="url(#xs-fur' . $id . ')"/>
        <path d="M38 41 C 50 44, 66 44, 78 40 C 70 42, 52 42, 40 39 Z" fill="#EBD9BD" opacity=".85"/>
        <path d="M84 27 C 90 24, 94 27, 91 32 C 89 31, 87 30, 84 29 Z" fill="#F6EFE4"/>
        <path d="M31 30 C 25 24, 22 18, 21 12 L 29 9 C 31 15, 36 21, 41 25 Z" fill="url(#xs-fur' . $id . ')"/>
        <path d="M12 9 C 16 4, 27 3, 31 8 C 33 12, 30 15, 25 15 C 20 15, 15 17, 9 17 C 5 17, 4 13, 7 11 C 9 10, 10 9, 12 9 Z" fill="url(#xs-fur' . $id . ')"/>
        <path d="M6 11 C 9 13, 13 16, 18 15 C 14 17, 9 17.5, 7 16.5 C 4.5 15.5, 4.5 12.5, 6 11 Z" fill="#C9A27C" opacity=".75"/><path d="M7 12 C 5 13, 5 16, 8 16.5 C 10 16, 10 13, 7 12 Z" fill="#2B1A0E"/><path d="M33 24 C 30 28, 31 33, 35 36 C 32 31, 32 27, 33 24 Z" fill="#EBD9BD" opacity=".6"/>
        <circle cx="17" cy="9.5" r="1.3" fill="#0E1024"/><circle cx="17.4" cy="9.1" r=".4" fill="#fff"/>
        <path d="M26 5 L 34 1 L 30 8 Z" fill="#6E4524"/>
        <path class="ant" d="M22 6 C 20 0, 18 -5, 12 -9 M19 -1 L 13 -2 M18 -5 L 21 -11 M25 5 C 26 -1, 30 -6, 36 -9 M28 -1 L 33 0 M31 -5 L 31 -11"/>
        <path d="M27 27 C 33 34, 42 36, 51 34" stroke="#B3122F" stroke-width="3.2" fill="none" stroke-linecap="round"/>
        <circle cx="41" cy="34.6" r="5" fill="#FFE9A0" opacity=".25" class="glow"/><circle cx="34" cy="32.5" r="2.1" fill="url(#xs-gold)"/><circle cx="41" cy="34.6" r="2.1" fill="url(#xs-gold)"/><circle cx="48" cy="34.6" r="2.1" fill="url(#xs-gold)"/>
      </g>';
};
?>
<svg class="sleigh" id="sleigh" viewBox="0 -34 560 144" aria-hidden="true" focusable="false">
  <defs>
    <linearGradient id="xs-furA" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#A56B3D"/><stop offset=".6" stop-color="#7A4A26"/><stop offset="1" stop-color="#5C361A"/></linearGradient>
    <linearGradient id="xs-furB" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#98603A"/><stop offset=".6" stop-color="#6E4222"/><stop offset="1" stop-color="#523017"/></linearGradient>
    <radialGradient id="xs-gold" cx=".35" cy=".35" r=".7"><stop offset="0" stop-color="#FFF4C2"/><stop offset=".5" stop-color="#F2C14E"/><stop offset="1" stop-color="#A8771A"/></radialGradient>
    <linearGradient id="xs-goldl" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FFE9A0"/><stop offset=".5" stop-color="#E5B23C"/><stop offset="1" stop-color="#9C6D14"/></linearGradient>
    <linearGradient id="xs-red" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#E8344F"/><stop offset=".45" stop-color="#B8142F"/><stop offset="1" stop-color="#6E0A1C"/></linearGradient>
    <linearGradient id="xs-suit" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#EF3B50"/><stop offset="1" stop-color="#9E0F26"/></linearGradient>
    <radialGradient id="xs-skin" cx=".4" cy=".4" r=".7"><stop offset="0" stop-color="#FAD7BE"/><stop offset="1" stop-color="#E7A98A"/></radialGradient>
    <linearGradient id="xs-furw" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FFFFFF"/><stop offset="1" stop-color="#DCDDE6"/></linearGradient>
    <linearGradient id="xs-sack" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#B98A57"/><stop offset="1" stop-color="#7A5530"/></linearGradient>
    <linearGradient id="xs-ribbon" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FFFDF8"/><stop offset="1" stop-color="#F3E6D3"/></linearGradient>
  </defs>

  <!-- banner trailing behind -->
  <path d="M338 64 C 350 62, 360 58, 372 56" stroke="#C9A24A" stroke-width="1.4" fill="none"/>
  <g class="ban">
    <path id="xs-wave-e" d="M370 56 C 410 44, 440 70, 480 58 S 540 46, 556 56" stroke="url(#xs-goldl)" stroke-width="30" fill="none">
      <animate attributeName="d" dur="2.4s" repeatCount="indefinite" values="M370 56 C 410 44, 440 70, 480 58 S 540 46, 556 56;M370 56 C 410 68, 440 44, 480 56 S 540 68, 556 58;M370 56 C 410 44, 440 70, 480 58 S 540 46, 556 56"/>
    </path>
    <path id="xs-wave" d="M370 56 C 410 44, 440 70, 480 58 S 540 46, 556 56" stroke="url(#xs-ribbon)" stroke-width="26" fill="none">
      <animate attributeName="d" dur="2.4s" repeatCount="indefinite" values="M370 56 C 410 44, 440 70, 480 58 S 540 46, 556 56;M370 56 C 410 68, 440 44, 480 56 S 540 68, 556 58;M370 56 C 410 44, 440 70, 480 58 S 540 46, 556 56"/>
    </path>
    <text dy="5.2" font-size="15.5" font-weight="800" fill="#C81E57" letter-spacing=".2"><textPath href="#xs-wave" startOffset="50%" text-anchor="middle">Happy Christmas!</textPath></text>
  </g>

  <!-- reindeer team -->
  <path d="M60 45 C 110 50, 150 52, 210 56" stroke="#6B3B16" stroke-width="1.6" fill="none"/>
  <path d="M30 41 C 70 46, 120 48, 150 46" stroke="#6B3B16" stroke-width="1.6" fill="none"/>
  <g class="deer"><?= $deer('A') ?></g>
  <g transform="translate(96 6)"><g class="deer d2"><?= $deer('B') ?></g></g>

  <!-- sack and gifts -->
  <path d="M294 44 C 288 24, 302 8, 318 10 C 334 12, 342 28, 336 46 Z" fill="url(#xs-sack)"/>
  <path d="M306 13 C 312 8, 320 8, 324 13" stroke="#5A3A1C" stroke-width="2.4" fill="none"/>
  <rect x="318" y="22" width="16" height="16" rx="2" fill="#1F7A4D"/><path d="M326 22 v16 M318 30 h16" stroke="#E0245E" stroke-width="2.6"/>
  <rect x="298" y="28" width="13" height="13" rx="2" fill="#2F6BD9"/><path d="M304.5 28 v13 M298 34.5 h13" stroke="#F2C14E" stroke-width="2.2"/>

  <!-- Santa: sits on the rim (local 0,0), waves with one hand, holds the reins with the other -->
  <path d="M213 35 C 190 40, 160 44, 150 46" stroke="#6B3B16" stroke-width="1.4" fill="none"/>
  <g transform="translate(262 46)">
    <path d="M-22 0 C -25 -18, -19 -35, -2 -37 C 15 -37, 23 -22, 22 0 Z" fill="url(#xs-suit)"/>
    <path d="M6 -36 C 14 -32, 19 -22, 19 -6" stroke="#fff" stroke-width="2" opacity=".14" fill="none"/>
    <path d="M-6 -35 C -8 -24, -9 -12, -10 0" stroke="url(#xs-furw)" stroke-width="6.5" stroke-linecap="round" fill="none"/>
    <rect x="-24" y="-11" width="47" height="6.5" rx="1.5" fill="#17171D"/>
    <rect x="-16" y="-12.4" width="9" height="9" rx="1.6" fill="none" stroke="url(#xs-goldl)" stroke-width="2.2"/>
    <path d="M-14 -29 C -22 -26, -30 -22, -40 -15" stroke="url(#xs-suit)" stroke-width="8" stroke-linecap="round" fill="none"/>
    <path d="M-36 -19.5 L -38 -12.5" stroke="url(#xs-furw)" stroke-width="5" stroke-linecap="round"/>
    <circle cx="-44" cy="-13.5" r="4.6" fill="#1B1B22"/>
    <path d="M-44 -12 C -60 -8, -80 -6, -100 -4" stroke="#6B3B16" stroke-width="1.4" fill="none"/>
    <circle cx="4.5" cy="-48" r="2.8" fill="url(#xs-skin)"/>
    <circle cx="-4" cy="-48" r="10" fill="url(#xs-skin)"/>
    <path d="M-17 -45 C -21 -36, -18 -23, -9 -19 C -3 -16, 3 -19, 6 -25 C 9 -31, 8 -40, 5 -45 C 0 -41, -11 -41, -17 -45 Z" fill="url(#xs-furw)"/>
    <path d="M-14 -35 q3 3 6 0 M-9 -29 q3 3 6 0 M-3 -35 q3 3 6 0 M-6 -24 q2.4 2.4 5 0" stroke="#C9CCD8" stroke-width="1" fill="none" stroke-linecap="round"/>
    <circle cx="-7" cy="-44.5" r="3" fill="#F08A8A" opacity=".5"/>
    <path d="M-19 -41.5 C -15 -46, -11 -44.5, -9 -42.5 C -7 -45, -2 -45.5, 1.5 -41.5 C -2 -40, -6 -40, -9 -41 C -12 -39.5, -16 -39, -19 -41.5 Z" fill="#fff"/>
    <circle cx="-12" cy="-44.5" r="2.8" fill="#E9967A"/><circle cx="-12.8" cy="-45.4" r=".9" fill="#fff" opacity=".6"/>
    <circle cx="-10.5" cy="-49.5" r="1.25" fill="#2A1E16"/><circle cx="-3.5" cy="-50" r="1.25" fill="#2A1E16"/>
    <circle cx="-10.2" cy="-49.9" r=".4" fill="#fff"/><circle cx="-3.2" cy="-50.4" r=".4" fill="#fff"/>
    <g fill="none" stroke="#C9A24A" stroke-width=".9"><circle cx="-10.5" cy="-49.5" r="2.8"/><circle cx="-3.5" cy="-50" r="2.8"/><path d="M-7.7 -49.8 h1.4 M-0.7 -50 L 4 -50.5"/></g>
    <path d="M-14 -53.5 q3 -2.4 6 -.6 M-6 -54.2 q3 -2.2 5.6 -.2" stroke="#fff" stroke-width="2" stroke-linecap="round" fill="none"/>
    <path d="M-15 -55 C -14 -68, 0 -74, 12 -68 C 20 -64, 27 -57, 31 -48 L 27 -46 C 21 -54, 12 -59, 6 -56 Z" fill="url(#xs-suit)"/>
    <path d="M-6 -65 C 2 -70, 10 -69, 16 -64" stroke="#fff" stroke-width="1.6" opacity=".22" fill="none"/>
    <path d="M-16 -55.5 C -6 -60, 2 -61, 9 -59" stroke="url(#xs-furw)" stroke-width="7" stroke-linecap="round" fill="none"/>
    <circle cx="30" cy="-46" r="4.8" fill="url(#xs-furw)"/>
    <g class="wave"><animateTransform attributeName="transform" type="rotate" values="-12 12 -30;16 12 -30;-12 12 -30" dur="1.3s" repeatCount="indefinite"/><path d="M12 -30 C 21 -38, 27 -48, 30 -60" stroke="url(#xs-suit)" stroke-width="8.5" stroke-linecap="round" fill="none"/><path d="M25 -56 L 35 -58" stroke="url(#xs-furw)" stroke-width="5" stroke-linecap="round"/><path d="M27 -61 C 26 -69, 33 -71, 35 -66 C 36 -63, 35 -60, 31 -60 Z" fill="#1B1B22"/><path d="M34 -67 C 36 -71, 39 -70, 38 -66" stroke="#1B1B22" stroke-width="2.6" stroke-linecap="round" fill="none"/></g>
  </g>

  <!-- sleigh -->
  <path d="M232 46 H 326 C 338 46, 344 54, 342 66 L 340 74 C 338 81, 333 85, 324 85 H 252 C 238 85, 228 77, 224 66 C 221 58, 214 55, 209 58 C 204 61, 206 68, 212 67 C 216 66, 216 61, 212 61" fill="url(#xs-red)" stroke="url(#xs-goldl)" stroke-width="2.6" stroke-linejoin="round"/>
  <path d="M234 47.5 H 326" stroke="#FFE9A0" stroke-width="1.2" opacity=".8"/>
  <path d="M256 62 C 264 54, 276 54, 282 62 C 288 70, 300 70, 306 62 C 310 57, 318 57, 322 62" stroke="url(#xs-goldl)" stroke-width="2" fill="none"/>
  <circle cx="282" cy="62" r="2.4" fill="url(#xs-gold)"/>
  <path d="M248 52 C 266 50, 300 50, 330 52" stroke="#fff" stroke-width="2" opacity=".16" fill="none"/><ellipse cx="312" cy="58" rx="16" ry="4" fill="#fff" opacity=".18"/><path d="M228 80 C 250 84, 300 84, 336 78" stroke="#000" stroke-width="3" opacity=".18" fill="none"/>
  <path d="M262 85 v10 M318 85 v10" stroke="url(#xs-goldl)" stroke-width="3"/>
  <path d="M344 92 C 344 96, 340 98, 334 98 H 228 C 216 98, 208 92, 208 84 C 208 78, 214 76, 218 79 C 221 81, 220 85, 216 85" stroke="url(#xs-goldl)" stroke-width="3.4" fill="none" stroke-linecap="round"/>

  <!-- magic dust falling from the runners -->
  <g fill="#FFE9A0"><circle class="spk" style="animation-delay:-0s" cx="338" cy="96" r="2.2"/><circle class="spk" style="animation-delay:-0.3s" cx="350" cy="92" r="1.6"/><circle class="spk" style="animation-delay:-0.6s" cx="330" cy="100" r="1.4"/><circle class="spk" style="animation-delay:-0.9s" cx="362" cy="98" r="1.8"/><circle class="spk" style="animation-delay:-1.2s" cx="344" cy="104" r="1.2"/><circle class="spk" style="animation-delay:-1.5s" cx="356" cy="88" r="1.3"/><circle class="spk" style="animation-delay:-1.8s" cx="326" cy="94" r="1.7"/><circle class="spk" style="animation-delay:-2.1s" cx="368" cy="94" r="1.1"/></g>
</svg>
