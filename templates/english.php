<?php
$content = [
    'cloud_computing.html' => ['Run virtual machines and desktop workloads on AcroFlex.', [
        'Host Cloud' => 'Run virtual machines on the disaggregated AcroFlex platform with independently scalable compute and storage.',
        'Intelligent Desktop Cloud' => 'AcroIDV is an optional AcroServer feature for intelligent desktops. Virtual machines run on workstations and can operate offline.',
        'Desktop Cloud' => 'AcroVDI is an optional AcroServer feature for centralized virtual desktops.',
    ]],
    'cloud_storage.html' => ['Choose storage based on how your applications access and protect data.', [
        'iSCSI storage' => 'AcroISCSI provides iSCSI block storage with high availability (HA).',
        'NAS storage' => 'AcroNAS provides shared file storage and supports isolated backups.',
        'Isolated backup storage' => 'Plan separate backup storage for recovery workflows that need isolation.',
    ]],
    'edge_computing.html' => ['Place computing resources close to office, graphics and industrial workloads.', [
        'Office workstations' => 'Evaluate managed workstations for daily office applications and remote desktop workflows.',
        '3D graphics workstations' => 'Review compute and graphics requirements for 3D design applications.',
        'Industrial workstations' => 'Assess edge workstations for industrial control environments and local operation requirements.',
    ]],
    'client.html' => ['Connect users to virtual desktops with desktop software and thin clients.', [
        'Virtual desktop connection software' => 'Install AcroViewer thin client software on Windows to connect to cloud hosts and desktops. Linux and browser access are also supported.',
        'Office and graphics thin clients' => 'AcroTC hardware thin clients are available in x86 and ARM versions.',
        'Industrial thin clients' => 'Evaluate low-footprint endpoints suited to industrial desk and control station requirements.',
    ]],
    'backup.html' => ['Plan backup and recovery for virtual machines and their data.', [
        'Snapshots' => 'Capture point-in-time states and schedule snapshots for routine recovery needs.',
        'Virtual machine backup' => 'Review backup schedules, retention and options for restoring an entire machine or its data.',
        'Recovery planning' => 'Discuss backup isolation, immutability and recovery requirements with AcroRed.',
    ]],
];
$title = siteRoutes()[$page][1];
$isSpec = $page === 'get_spec.html';
$description = $isSpec ? 'Request technical specifications from AcroRed for virtualization, storage, endpoint devices and backup.' : $content[$page][0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= siteEscape($title) ?> | AcroRed</title>
  <meta name="description" content="<?= siteEscape($description) ?>">
  <meta name="keywords" content="AcroRed, AcroFlex, <?= siteEscape($title) ?>">
  <meta property="og:title" content="<?= siteEscape($title) ?> | AcroRed">
  <meta property="og:description" content="<?= siteEscape($description) ?>">
  <meta property="og:type" content="website">
  <script src="https://cdn.tailwindcss.com/"></script>
</head>
<body class="bg-slate-50 text-slate-900">
  <header></header>
  <main class="mx-auto max-w-5xl px-4 py-10 sm:py-16">
    <h1 class="text-3xl font-bold text-blue-950 sm:text-5xl"><?= siteEscape($title) ?></h1>
    <p class="mt-4 max-w-3xl text-lg text-slate-700"><?= siteEscape($description) ?></p>
    <?php if ($isSpec): ?>
    <p class="mt-3 text-slate-700">The form opens a draft in your email app. You can also email <a class="underline" href="mailto:sales@acrored.com">sales@acrored.com</a>.</p>
    <form id="specForm" data-subject-template="Technical specifications for {company}" data-choice-name="specs" data-requirements-label="Requested documentation" data-message-label="Message" class="mt-8 max-w-2xl space-y-5 rounded-xl border border-slate-200 bg-white p-5 sm:p-8">
      <div class="grid gap-4 sm:grid-cols-2">
        <div><label for="company">Company</label><input id="company" name="company" autocomplete="organization" required class="mt-1 block w-full rounded border border-slate-400 p-2"></div>
        <div><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" required class="mt-1 block w-full rounded border border-slate-400 p-2"></div>
        <div><label for="phone">Phone</label><input id="phone" name="phone" type="tel" autocomplete="tel" class="mt-1 block w-full rounded border border-slate-400 p-2"></div>
      </div>
      <fieldset aria-describedby="specs-error" class="grid gap-2">
        <legend class="mb-2 font-semibold">Requested documentation (select at least one)</legend>
        <?php foreach (['AcroFlex Host Cloud', 'AcroVDI Desktop Cloud', 'AcroIDV Intelligent Desktop Cloud', 'AcroISCSI', 'AcroNAS', 'Isolated backup storage', 'AcroTC Thin Clients', 'Data protection'] as $option): ?>
        <label><input type="checkbox" name="specs" value="<?= siteEscape($option) ?>"> <?= siteEscape($option) ?></label>
        <?php endforeach; ?>
        <p id="specs-error" data-choice-error role="alert" class="text-red-800" hidden>Select at least one document.</p>
      </fieldset>
      <div><label for="message">Message</label><textarea id="message" name="message" rows="4" class="mt-1 block w-full rounded border border-slate-400 p-2"></textarea></div>
      <button type="submit" class="rounded-lg bg-blue-900 px-5 py-3 font-semibold text-white">Open email draft</button>
    </form>
    <?php else: ?>
    <div class="mt-8 grid gap-4 sm:grid-cols-3">
      <?php foreach ($content[$page][1] as $heading => $detail): ?>
      <section class="rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="text-xl font-semibold text-blue-950"><?= siteEscape($heading) ?></h2>
        <p class="mt-3 text-slate-700"><?= siteEscape($detail) ?></p>
      </section>
      <?php endforeach; ?>
    </div>
    <div class="mt-8 flex flex-wrap items-center gap-4">
      <a href="get_spec.html" class="rounded-lg bg-blue-900 px-5 py-3 font-semibold text-white">Request technical specifications</a>
      <a href="../<?= siteEscape($page) ?>" hreflang="zh-Hant" class="font-semibold text-blue-950 underline">Full product details (Traditional Chinese)</a>
    </div>
    <?php endif; ?>
  </main>
  <footer></footer>
</body>
</html>
