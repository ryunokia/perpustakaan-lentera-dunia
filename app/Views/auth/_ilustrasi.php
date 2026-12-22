<svg viewBox="0 0 420 380" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Ilustrasi lentera di atas tumpukan buku dan rak perpustakaan">
  <!-- latar organik -->
  <ellipse cx="210" cy="196" rx="178" ry="150" fill="#e6f0e9"/>
  <ellipse cx="210" cy="206" rx="130" ry="108" fill="#d6e6db"/>

  <!-- cahaya lentera -->
  <circle class="ld-glow" cx="210" cy="140" r="96" fill="#f6c453"/>

  <!-- bintang kecil -->
  <g fill="#f6c453">
    <circle class="ld-twinkle" cx="100" cy="90" r="3"/>
    <circle class="ld-twinkle d2" cx="320" cy="76" r="2.6"/>
    <circle class="ld-twinkle d3" cx="338" cy="150" r="2.2"/>
    <circle class="ld-twinkle d2" cx="82" cy="170" r="2.2"/>
  </g>

  <!-- rak + buku berdiri -->
  <g class="ld-sway">
    <rect x="56" y="268" width="308" height="9" rx="4" fill="#264D3B"/>
    <rect x="68" y="214" width="20" height="54" rx="3" fill="#3d6b55"/>
    <rect x="90" y="200" width="18" height="68" rx="3" fill="#8fc7a8"/>
    <rect x="110" y="222" width="22" height="46" rx="3" fill="#264D3B"/>
    <rect x="134" y="208" width="16" height="60" rx="3" fill="#6fa58a"/>
    <path d="M72 226h12M94 214h10M114 234h14" stroke="#e6f0e9" stroke-width="2" stroke-linecap="round"/>
    <rect x="276" y="210" width="20" height="58" rx="3" fill="#6fa58a"/>
    <rect x="298" y="224" width="22" height="44" rx="3" fill="#264D3B"/>
    <rect x="322" y="204" width="18" height="64" rx="3" fill="#3d6b55"/>
    <rect x="342" y="228" width="14" height="40" rx="3" fill="#8fc7a8" transform="rotate(8 349 268)"/>
    <path d="M280 222h12M302 236h14M326 216h10" stroke="#e6f0e9" stroke-width="2" stroke-linecap="round"/>
  </g>

  <!-- tumpukan buku + lentera -->
  <g class="ld-float">
    <!-- tumpukan buku -->
    <rect x="146" y="226" width="128" height="20" rx="4" fill="#264D3B"/>
    <rect x="156" y="206" width="112" height="20" rx="4" fill="#7aa58d"/>
    <rect x="150" y="246" width="124" height="22" rx="4" fill="#3d6b55"/>
    <path d="M158 236h108M166 216h92M158 257h104" stroke="#f3ead2" stroke-width="2" stroke-linecap="round" opacity=".8"/>

    <!-- lentera (dibungkus agar bisa berayun dari cincin atas) -->
    <g class="ld-lantern">
      <path d="M186 96c0-30 48-30 48 0" fill="none" stroke="#264D3B" stroke-width="6" stroke-linecap="round"/>
      <circle cx="210" cy="64" r="5" fill="none" stroke="#264D3B" stroke-width="3"/>
      <path d="M192 92h36l6 10h-48z" fill="#264D3B"/>
      <rect x="190" y="102" width="40" height="76" rx="14" fill="#fff4cf" stroke="#264D3B" stroke-width="5"/>
      <path d="M190 128c14 10 26 10 40 0M190 152c14-10 26-10 40 0" fill="none" stroke="#264D3B" stroke-width="2.5" opacity=".6"/>
      <path class="ld-flame" d="M210 118c9 11 11 20 0 32c-11-12-9-21 0-32z" fill="#f6c453"/>
      <path class="ld-flame" d="M210 130c4 6 5 11 0 17c-5-6-4-11 0-17z" fill="#fff1a8"/>
      <rect x="186" y="176" width="48" height="12" rx="4" fill="#264D3B"/>
      <rect x="176" y="186" width="68" height="8" rx="4" fill="#3d6b55"/>
    </g>
  </g>
</svg>