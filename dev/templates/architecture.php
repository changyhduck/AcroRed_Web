<?php
$copy = $english ? [
    'title' => 'AcroFlex Interactive Architecture',
    'package' => 'AcroFlex combines AcroServer (Hypervisor), AcroSAN (SDN) and AcroCube hyperconverged servers with AcroBK for virtual machine backups and AcroPFP for power failure protection with a UPS.',
    'workloads' => 'Virtual machines',
    'storage' => 'Storage hosts',
    'hybrid' => 'Hybrid hosts',
    'compute' => 'Compute hosts',
    'add_compute' => 'Add compute host',
    'add_storage' => 'Add storage hosts',
    'rule' => 'Add compute one host at a time, up to two. Add storage as a pair of hosts.',
    'counts' => 'Hybrid: 2 · Compute: {compute} · Storage: {storage}',
    'reset' => 'Return to initial state',
    'video' => 'Watch the original architecture video',
    'initial' => 'Two hybrid hosts provide both compute and storage in the starting configuration.',
    'compute_state' => 'Compute hosts added. AcroServer expands to support more virtual machines. AcroSAN capacity stays the same.',
    'storage_state' => 'Storage hosts added. AcroSAN expands to provide more disk capacity for virtual machines. AcroServer stays the same.',
    'both' => 'Both resources have expanded independently. AcroServer can support more virtual machines, and AcroSAN provides more disk capacity.',
] : [
    'title' => 'AcroFlex互動架構圖',
    'package' => 'AcroFlex 是軟硬體套裝產品，整合 AcroServer（Hypervisor）、AcroSAN（SDN）與 AcroCube 超融合主機，並包含負責虛擬機器備份的 AcroBK，以及配合 UPS 提供停電防護的 AcroPFP。',
    'workloads' => '虛擬機器',
    'storage' => '儲存主機',
    'hybrid' => '混合主機',
    'compute' => '計算主機',
    'add_compute' => '增加計算主機',
    'add_storage' => '增加儲存主機',
    'rule' => '計算主機每次加入 1 台，最多 2 台。儲存主機一次加入 2 台。',
    'counts' => '混合主機 2 台 · 計算主機 {compute} 台 · 儲存主機 {storage} 台',
    'reset' => '回初始狀態',
    'video' => 'AcroFlex架構圖影片',
    'initial' => '初始配置由兩台混合主機共同提供運算與儲存。',
    'compute_state' => '已加入計算主機。AcroServer 擴充後可支援更多虛擬機器，AcroSAN 儲存容量維持原狀。',
    'storage_state' => '已加入儲存主機。AcroSAN 擴充後可提供更多虛擬機器磁碟容量，AcroServer 運算資源維持原狀。',
    'both' => '運算與儲存已分別擴充。AcroServer 可支援更多虛擬機器，AcroSAN 可提供更多磁碟容量。',
];
$video = ($english ? '../' : '') . 'pic/expansion.mp4';
$vmDisk = '<svg class="architecture-disk" viewBox="0 0 48 54"><use href="#af-platter" y="24"/><use href="#af-platter" y="24"/><use href="#af-platter" y="24"/></svg>';
?>
        <section class="architecture-card" data-architecture data-compute-hosts="0" data-storage-hosts="0" aria-labelledby="architecture-title"
          data-counts="<?= siteEscape($copy['counts']) ?>"
          data-initial="<?= siteEscape($copy['initial']) ?>" data-compute-state="<?= siteEscape($copy['compute_state']) ?>"
          data-storage-state="<?= siteEscape($copy['storage_state']) ?>" data-both="<?= siteEscape($copy['both']) ?>">
          <h3 id="architecture-title"><?= $copy['title'] ?></h3>

          <p class="text-balance"><?= siteEscape($copy['package']) ?></p>
          <div class="architecture-diagram" aria-hidden="true">
            <svg width="0" height="0" style="position:absolute" focusable="false">
              <defs>
                <linearGradient id="af-metal">
                  <stop stop-color="#30465f"/><stop offset=".08" stop-color="#90a6bf"/>
                  <stop offset=".19" stop-color="#445973"/><stop offset=".8" stop-color="#172537"/>
                  <stop offset=".85" stop-color="#546984"/><stop offset="1" stop-color="#091323"/>
                </linearGradient>
                <linearGradient id="af-lid" x2=".3" y2="1">
                  <stop stop-color="#a7c3de"/><stop offset=".3" stop-color="#435c77"/>
                  <stop offset=".7" stop-color="#192e46"/><stop offset="1" stop-color="#66829c"/>
                </linearGradient>
                <linearGradient id="af-glass" x2=".2" y2="1">
                  <stop stop-color="#d6fcff"/><stop offset=".33" stop-color="#4cacfa"/>
                  <stop offset=".65" stop-color="#097dd6"/><stop offset="1" stop-color="#47faff"/>
                </linearGradient>
                <linearGradient id="af-drive">
                  <stop stop-color="#a2ffeb"/><stop offset=".24" stop-color="#38d3ac"/>
                  <stop offset=".7" stop-color="#08665e"/><stop offset="1" stop-color="#48f9bf"/>
                </linearGradient>
                <g id="af-bay">
                  <rect width="68" height="15" rx="4" fill="#061322" stroke="#8498ab"/>
                  <rect x="2" y="2" width="64" height="11" rx="3" fill="url(#af-lid)"/>
                  <path d="M9 7.5h16" stroke="currentColor" stroke-linecap="round" stroke-width="3"/>
                  <circle cx="51" cy="7.5" r="2" fill="currentColor"/>
                  <circle cx="59" cy="7.5" r="2" fill="currentColor"/>
                </g>
                <g id="af-server">
                  <path d="M7 48L22 36H99Q106 36 106 44V78Q106 82 102 85L89 94H12Q5 94 5 87V55Z" fill="url(#af-metal)" stroke="#69849e"/>
                  <path d="M6 52L21 37Q23 35 29 35H99Q106 35 103 40L91 52Z" fill="url(#af-lid)" stroke="#c0dbed"/>
                  <path d="M13 50L25 38H99L88 50Z" fill="#102535" stroke="currentColor" stroke-width="1.6"/>
                  <rect x="5" y="51" width="86" height="43" rx="7" fill="url(#af-metal)" stroke="#94abc4"/>
                  <use href="#af-bay" x="13" y="56"/><use href="#af-bay" x="13" y="74"/>
                  <path d="M95 61l8-7m-8 15 8-7m-8 15 8-7" stroke="#061222" stroke-width="3"/>
                </g>
                <g id="af-cpu">
                  <path d="M10 0v44M17 0v44M24 0v44M31 0v44M-2 11h45M-2 18h45M-2 25h45M-2 32h45"
                    stroke="#b6f8ff" stroke-width="3.5" stroke-linecap="round"/>
                  <rect x="3" y="7" width="35" height="33" rx="4" fill="#094980" stroke="#36dfff"/>
                  <rect x="3" y="4" width="35" height="33" rx="4" fill="url(#af-glass)" stroke="#c8feff"/>
                  <rect x="7" y="8" width="27" height="25" rx="3" fill="#082d56" stroke="#81faff"/>
                  <text x="20.5" y="25" text-anchor="middle" font-family="Arial, sans-serif" font-weight="bold" font-size="12" fill="#e7ffff">CPU</text>
                </g>
                <g id="af-platter" stroke="#9bffde" stroke-width="1.5">
                  <path d="M1 8V22a23 7 0 0 0 46 0V8" fill="url(#af-drive)"/>
                  <ellipse cx="24" cy="8" rx="23" ry="7" fill="url(#af-lid)"/>
                </g>
                <g id="af-stack" stroke="#8dffdb">
                  <path d="M0 8V36a23 7 0 0 0 46 0V8" fill="url(#af-drive)"/>
                  <path d="M0 17a23 7 0 0 0 46 0M0 26a23 7 0 0 0 46 0" fill="none" stroke-width="2"/>
                  <ellipse cx="23" cy="8" rx="23" ry="7" fill="url(#af-lid)" stroke="#caffef"/>
                </g>
                <g id="af-compute" color="#32edff">
                  <use href="#af-server"/><use href="#af-cpu" x="36" y="3"/>
                </g>
                <g id="af-storage" color="#47ffbf">
                  <use href="#af-server"/><use href="#af-stack" x="33" y="3"/>
                </g>
                <g id="af-hybrid" color="#65faff">
                  <use href="#af-server"/>
                  <use href="#af-cpu" transform="translate(18 9) scale(.84)"/>
                  <use href="#af-stack" transform="translate(57 9) scale(.84)"/>
                </g>
              </defs>
            </svg>
            <div class="architecture-workloads">
              <span class="architecture-layer-title"><?= $copy['workloads'] ?></span>
              <div class="architecture-vms architecture-vms-base">
                <span class="architecture-vm">VM<?= $vmDisk ?></span>
                <span class="architecture-vm">VM<?= $vmDisk ?></span>
              </div>
              <div class="architecture-vms architecture-vms-extra">
                <span class="architecture-vm architecture-compute-first">VM<?= $vmDisk ?></span>
                <span class="architecture-vm architecture-compute-second">VM<?= $vmDisk ?></span>
              </div>
            </div>
            <div class="architecture-layer architecture-layer-compute"><span>AcroServer</span></div>
            <div class="architecture-layer architecture-layer-storage"><span>AcroSAN</span></div>
            <div class="architecture-hosts">
              <div class="architecture-host-group architecture-host-storage">
                <div class="architecture-host">
                  <strong><?= $copy['storage'] ?></strong>
                  <div class="architecture-host-units">
                    <svg class="architecture-host-icon architecture-storage-unit" viewBox="0 0 112 100"><use href="#af-storage"/></svg>
                    <svg class="architecture-host-icon architecture-storage-unit" viewBox="0 0 112 100"><use href="#af-storage"/></svg>
                  </div>
                </div>
              </div>
              <div class="architecture-host-group architecture-host-hybrid">
                <div class="architecture-host">
                  <strong><?= $copy['hybrid'] ?></strong>
                  <div class="architecture-host-units">
                    <svg class="architecture-host-icon" viewBox="0 0 112 100"><use href="#af-hybrid"/></svg>
                    <svg class="architecture-host-icon" viewBox="0 0 112 100"><use href="#af-hybrid"/></svg>
                  </div>
                </div>
              </div>
              <div class="architecture-host-group architecture-host-compute">
                <div class="architecture-host">
                  <strong><?= $copy['compute'] ?></strong>
                  <div class="architecture-host-units">
                    <svg class="architecture-host-icon architecture-compute-first" viewBox="0 0 112 100"><use href="#af-compute"/></svg>
                    <svg class="architecture-host-icon architecture-compute-second" viewBox="0 0 112 100"><use href="#af-compute"/></svg>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="architecture-feedback" role="status" aria-atomic="true">
            <p class="architecture-counts" data-architecture-counts><?= strtr($copy['counts'], ['{compute}' => '0', '{storage}' => '0']) ?></p>
            <p class="architecture-status" data-architecture-status><?= $copy['initial'] ?></p>
          </div>
          <div class="architecture-controls" data-architecture-controls hidden>
            <p class="architecture-rule"><?= $copy['rule'] ?></p>
            <button type="button" data-architecture-action="compute" class="architecture-primary"><?= $copy['add_compute'] ?></button>
            <button type="button" data-architecture-action="storage" class="architecture-primary"><?= $copy['add_storage'] ?></button>
            <button type="button" data-architecture-action="reset"><?= $copy['reset'] ?></button>
          </div>
          <a href="<?= $video ?>" <?= $page === 'index.html' ? 'id="open-video" aria-haspopup="dialog" aria-controls="videoModal" ' : '' ?>class="architecture-video"><?= $copy['video'] ?></a>
        </section>
