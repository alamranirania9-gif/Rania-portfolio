<?php
/**
 * Portfolio de Rania Al Amrani — affichage uniquement (lecture seule)
 * ---------------------------------------------------------------
 * Structure attendue (à la racine du projet) :
 *   api/index.php                  (ce fichier)
 *   module 1/atelier 1/at1.jpeg
 *   module 1/atelier2/xxx.pdf
 *   module2/AT5/AT5.docx
 *   meta.json  (optionnel — noms complets des modules)
 *
 * Tout dossier dont le nom commence par "module" est détecté
 * automatiquement comme un module. Ses sous-dossiers (ateliers)
 * sont affichés comme des sections séparées.
 */

date_default_timezone_set('Africa/Casablanca');

// Racine du projet (le dossier qui contient api/, module 1/, module2/ ...)
define('ROOT_DIR', realpath(__DIR__ . '/..'));

// Seuls les dossiers dont le nom correspond à ce motif sont des modules
define('MODULE_PATTERN', '/^module/i');

// ----------------------------------------------------------------
// Helpers
// ----------------------------------------------------------------
function loadMeta(): array {
    $file = ROOT_DIR . '/meta.json';
    if (is_file($file)) {
        $data = json_decode(file_get_contents($file), true);
        if (is_array($data)) return $data;
    }
    return [];
}

/** Compte récursivement tous les fichiers d'un dossier (tous niveaux). */
function countFilesRecursive(string $dir): int {
    $count = 0;
    foreach (scandir($dir) as $entry) {
        if ($entry === '.' || $entry === '..') continue;
        $full = $dir . '/' . $entry;
        if (is_dir($full)) {
            $count += countFilesRecursive($full);
        } elseif (is_file($full)) {
            $count++;
        }
    }
    return $count;
}

function isModuleName(string $name): bool {
    return preg_match(MODULE_PATTERN, $name) === 1;
}

function listMatieres(): array {
    if (ROOT_DIR === false || !is_dir(ROOT_DIR)) return [];
    $items = [];
    foreach (scandir(ROOT_DIR) as $entry) {
        if ($entry === '.' || $entry === '..') continue;
        if (!isModuleName($entry)) continue;
        $full = ROOT_DIR . '/' . $entry;
        if (is_dir($full)) {
            $items[] = ['code' => $entry, 'count' => countFilesRecursive($full)];
        }
    }
    // tri naturel : "module 1" < "module2" < "module10"
    usort($items, fn($a, $b) => strnatcasecmp($a['code'], $b['code']));
    return $items;
}

/** Empêche toute tentative de sortir du dossier (path traversal) */
function safeSegment(string $s): string {
    return basename($s);
}

/** Résout un module en toute sécurité (uniquement les dossiers "module*"). */
function matiereDir(string $code): ?string {
    $code = safeSegment($code);
    if ($code === '' || !isModuleName($code)) return null;   // bloque api/, public/, vercel.json...
    $realRoot = ROOT_DIR;
    if ($realRoot === false) return null;
    $real = realpath($realRoot . '/' . $code);
    if ($real === false) return null;
    if (strpos($real, $realRoot) !== 0) return null;
    if (!is_dir($real)) return null;
    return $real;
}

/** Résout un sous-dossier (ex: "atelier 1") à l'intérieur d'un module, en toute sécurité. */
function subfolderDir(string $matiereRealDir, string $sub): ?string {
    $sub = safeSegment($sub);
    $real = realpath($matiereRealDir . '/' . $sub);
    if ($real === false) return null;
    if (strpos($real, $matiereRealDir) !== 0) return null;
    if (!is_dir($real)) return null;
    return $real;
}

function humanSize(int $bytes): string {
    if ($bytes < 1024) return $bytes . ' o';
    if ($bytes < 1024 * 1024) return round($bytes / 1024, 1) . ' Ko';
    return round($bytes / (1024 * 1024), 1) . ' Mo';
}

/** Liste les fichiers (pas les dossiers) directement dans $dir. */
function filesIn(string $dir): array {
    $files = [];
    foreach (scandir($dir) as $f) {
        if ($f === '.' || $f === '..') continue;
        $full = $dir . '/' . $f;
        if (is_file($full)) {
            $files[] = [
                'name' => $f,
                'size' => humanSize(filesize($full)),
                'ext'  => strtolower(pathinfo($f, PATHINFO_EXTENSION)) ?: 'fichier',
            ];
        }
    }
    usort($files, fn($a, $b) => strnatcasecmp($a['name'], $b['name']));
    return $files;
}

/** Liste les sous-dossiers (ateliers) d'un module, en ordre naturel. */
function subDirNames(string $dir): array {
    $names = [];
    foreach (scandir($dir) as $entry) {
        if ($entry === '.' || $entry === '..') continue;
        if (is_dir($dir . '/' . $entry)) $names[] = $entry;
    }
    usort($names, 'strnatcasecmp');
    return $names;
}

// ----------------------------------------------------------------
// Action: téléchargement d'un fichier (lecture seule)
// ----------------------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] === 'download') {
    $matiereDirReal = matiereDir($_GET['matiere'] ?? '');
    if ($matiereDirReal === null) {
        http_response_code(404);
        exit('Fichier introuvable.');
    }

    $dir = $matiereDirReal;
    if (!empty($_GET['dossier'])) {
        $dir = subfolderDir($matiereDirReal, $_GET['dossier']);
        if ($dir === null) {
            http_response_code(404);
            exit('Fichier introuvable.');
        }
    }

    $filename = safeSegment($_GET['file'] ?? '');
    if ($filename === '') {
        http_response_code(404);
        exit('Fichier introuvable.');
    }
    $path = $dir . '/' . $filename;
    if (!is_file($path)) {
        http_response_code(404);
        exit('Fichier introuvable.');
    }
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

// ----------------------------------------------------------------
// Détermine la vue actuelle
// ----------------------------------------------------------------
$meta = loadMeta();
$currentCode = isset($_GET['matiere']) ? safeSegment($_GET['matiere']) : null;
$currentDir = $currentCode ? matiereDir($currentCode) : null;

$rootExercices = [];
$subfolders = [];
$totalCount = 0;

if ($currentDir !== null) {
    $rootExercices = filesIn($currentDir);
    $totalCount += count($rootExercices);

    foreach (subDirNames($currentDir) as $subName) {
        $subDirReal = $currentDir . '/' . $subName;
        $subFiles = filesIn($subDirReal);
        $subfolders[] = ['name' => $subName, 'files' => $subFiles];
        $totalCount += count($subFiles);
    }
}

$matieres = listMatieres();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $currentDir !== null ? htmlspecialchars($currentCode) . ' — ' : '' ?>Portfolio de Rania Al Amrani</title>
<style>
  :root{
    --ink:#1C2333;
    --paper:#F7F5F0;
    --paper-alt:#EFEAE0;
    --accent:#8B5E34;
    --accent-2:#4B6355;
    --line:#D8D3C7;
  }
  *{box-sizing:border-box;}
  body{margin:0;background:var(--paper);color:var(--ink);font-family:-apple-system,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;line-height:1.5;}
  h1{font-family:"Iowan Old Style","Palatino Linotype",Palatino,Georgia,serif;font-weight:600;margin:0;}
  a{color:inherit;text-decoration:none;}

  /* ---------- Barre de navigation ---------- */
  nav.topbar{
    position:sticky; top:0; z-index:10;
    background:var(--paper);
    border-bottom:1px solid var(--line);
  }
  nav.topbar .bar{
    max-width:960px;margin:0 auto;padding:18px 24px;
    display:flex;align-items:center;justify-content:space-between;
    gap:16px;flex-wrap:wrap;
  }
  nav.topbar .brand{
    font-family:"Iowan Old Style","Palatino Linotype",Palatino,Georgia,serif;
    font-size:1.15rem;
  }
  nav.topbar .links{display:flex;gap:26px;}
  nav.topbar .links a{font-size:0.92rem;color:#4b4536;}
  nav.topbar .links a:hover{color:var(--accent);}

  header.site{padding:48px 24px 40px;max-width:960px;margin:0 auto;border-bottom:1px solid var(--line);
    display:flex;align-items:center;gap:32px;flex-wrap:wrap;}
  header.site .avatar{
    flex:0 0 auto;
    width:112px;height:112px;
    border-radius:50%;
    object-fit:cover;
    border:1px solid var(--line);
  }
  header.site .intro{flex:1 1 260px;min-width:0;}
  header.site .kicker{font-size:0.85rem;color:var(--accent-2);margin-bottom:10px;}
  header.site h1{font-size:2.6rem;letter-spacing:-0.01em;}
  header.site p{max-width:52ch;color:#4b4536;margin-top:12px;}

  main{max-width:960px;margin:0 auto;padding:40px 24px 80px;}

  .section-block{padding-top:52px;}
  .section-block:first-child{padding-top:0;}
  .section-block h2{
    font-family:"Iowan Old Style","Palatino Linotype",Palatino,Georgia,serif;
    font-size:1.7rem;margin-bottom:20px;
  }

  /* ---------- Projets ---------- */
  .projects-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:18px;}
  .project-card{background:var(--paper-alt);border:1px solid var(--line);padding:22px 20px;}
  .project-card h3{font-size:1.05rem;margin:0 0 8px;font-weight:600;}
  .project-card p{margin:0;color:#4b4536;font-size:0.9rem;}

  /* ---------- Contact ---------- */
  .contact-list{list-style:none;margin:0;padding:0;}
  .contact-list li{padding:10px 0;border-top:1px solid var(--line);display:flex;gap:10px;font-size:0.95rem;}
  .contact-list li:last-child{border-bottom:1px solid var(--line);}
  .contact-list .label{color:#8a8272;min-width:90px;}
  .contact-list a{border-bottom:1px solid var(--accent-2);color:var(--accent-2);}

  .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:18px;}
  .card{position:relative;display:block;background:var(--paper-alt);border:1px solid var(--line);padding:22px 20px 20px;min-height:130px;}
  .card::before{content:"";position:absolute;top:0;left:20px;width:38px;height:8px;background:var(--accent);}
  .card .code{font-family:"Iowan Old Style","Palatino Linotype",Palatino,Georgia,serif;font-size:1.6rem;margin-top:14px;}
  .card .name{color:#4b4536;font-size:0.92rem;margin-top:6px;}
  .card .count{position:absolute;bottom:16px;left:20px;font-size:0.8rem;color:var(--accent-2);}
  .card:hover{border-color:var(--accent);}

  .empty{color:#6b6455;padding:40px 0;}

  .back{display:inline-block;margin-bottom:24px;font-size:0.9rem;color:var(--accent-2);border-bottom:1px solid var(--accent-2);}
  .subject-title{display:flex;align-items:baseline;gap:14px;flex-wrap:wrap;margin-bottom:6px;}
  .subject-title h1{font-size:2.2rem;}
  .subject-title .full-name{color:#6b6455;font-size:1rem;}
  .subject-sub{color:#6b6455;margin-bottom:28px;font-size:0.92rem;}

  /* ---------- Sous-dossiers (ateliers) ---------- */
  .subfolder-block{margin-top:36px;}
  .subfolder-block h3{
    font-family:"Iowan Old Style","Palatino Linotype",Palatino,Georgia,serif;
    font-size:1.3rem;
    letter-spacing:0.02em;
    text-transform:uppercase;
    color:var(--ink);
    margin:0 0 4px;
    padding-bottom:10px;
    border-bottom:2px solid var(--accent);
    display:inline-block;
  }
  .subfolder-count{color:#8a8272;font-size:0.82rem;margin-bottom:4px;}

  ul.exercices{list-style:none;margin:0;padding:0;border-top:1px solid var(--line);}
  ul.exercices li{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:16px 4px;border-bottom:1px solid var(--line);}
  .file-info{display:flex;align-items:baseline;gap:12px;min-width:0;}
  .file-info .ext{flex:0 0 auto;background:var(--ink);color:var(--paper);font-size:0.72rem;padding:3px 7px;}
  .file-info .fname{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
  .file-info .fsize{flex:0 0 auto;color:#8a8272;font-size:0.85rem;}
  .dl-btn{flex:0 0 auto;border:1px solid var(--ink);padding:8px 16px;font-size:0.88rem;white-space:nowrap;}
  .dl-btn:hover{background:var(--ink);color:var(--paper);}

  footer{max-width:960px;margin:0 auto;padding:24px;color:#9a927e;font-size:0.8rem;text-align:center;}

  @media (max-width:480px){
    nav.topbar .bar{padding:14px 18px;}
    nav.topbar .links{gap:16px;}
    header.site{padding:32px 18px 24px;gap:20px;}
    header.site .avatar{width:84px;height:84px;}
    header.site h1{font-size:2rem;}
    main{padding:28px 18px 60px;}
  }
</style>
</head>
<body>

<nav class="topbar">
  <div class="bar">
    <div class="brand">Rania Al Amrani</div>
    <div class="links">
      <a href="index.php#accueil">Accueil</a>
      <a href="index.php#projets">Projets</a>
      <a href="index.php#modules">Modules</a>
      <a href="index.php#contact">Contact</a>
    </div>
  </div>
</nav>

<?php if ($currentDir === null): ?>
<header class="site" id="accueil">
  <!-- LIGNE À MODIFIER : remplacez ce src par le lien (ou chemin) de votre vraie photo -->
  <img class="avatar" src="/images/profile.png" alt="Photo de Rania Al Amrani">
  <div class="intro">
    <div class="kicker">Étudiante en développement web</div>
    <h1>Rania Al Amrani</h1>
    <p>J’apprends, je pratique, et je note chaque étape de mon parcours.</p>
  </div>
</header>
<?php else: ?>
<header class="site">
  <div class="intro">
    <div class="kicker">Portfolio de Rania Al Amrani</div>
    <h1>Ateliers</h1>
  </div>
</header>
<?php endif; ?>

<main>
<?php if ($currentDir !== null): ?>

  <a class="back" href="index.php">← Tous les modules</a>

  <div class="subject-title">
    <h1><?= htmlspecialchars($currentCode) ?></h1>
    <?php if (!empty($meta[$currentCode])): ?>
      <span class="full-name"><?= htmlspecialchars($meta[$currentCode]) ?></span>
    <?php endif; ?>
  </div>
  <div class="subject-sub"><?= $totalCount ?> fichier<?= $totalCount > 1 ? 's' : '' ?> disponible<?= $totalCount > 1 ? 's' : '' ?></div>

  <?php if ($totalCount === 0): ?>
    <p class="empty">Aucun fichier n'a encore été ajouté pour ce module.</p>
  <?php endif; ?>

  <?php if (!empty($rootExercices)): ?>
    <ul class="exercices">
      <?php foreach ($rootExercices as $ex): ?>
        <li>
          <div class="file-info">
            <span class="ext"><?= htmlspecialchars($ex['ext']) ?></span>
            <span class="fname"><?= htmlspecialchars($ex['name']) ?></span>
            <span class="fsize"><?= $ex['size'] ?></span>
          </div>
          <a class="dl-btn" href="index.php?action=download&matiere=<?= urlencode($currentCode) ?>&file=<?= urlencode($ex['name']) ?>">
            Télécharger
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <?php foreach ($subfolders as $sf): ?>
    <div class="subfolder-block">
      <h3><?= htmlspecialchars(strtoupper($sf['name'])) ?></h3>
      <div class="subfolder-count"><?= count($sf['files']) ?> fichier<?= count($sf['files']) > 1 ? 's' : '' ?></div>
      <?php if (empty($sf['files'])): ?>
        <p class="empty">Aucun fichier dans ce dossier.</p>
      <?php else: ?>
        <ul class="exercices">
          <?php foreach ($sf['files'] as $ex): ?>
            <li>
              <div class="file-info">
                <span class="ext"><?= htmlspecialchars($ex['ext']) ?></span>
                <span class="fname"><?= htmlspecialchars($ex['name']) ?></span>
                <span class="fsize"><?= $ex['size'] ?></span>
              </div>
              <a class="dl-btn" href="index.php?action=download&matiere=<?= urlencode($currentCode) ?>&dossier=<?= urlencode($sf['name']) ?>&file=<?= urlencode($ex['name']) ?>">
                Télécharger
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>

<?php else: ?>

  <section class="section-block" id="projets">
    <h2>Projets</h2>
    <div class="projects-grid">
      <div class="project-card">
        <h3>Nom du projet</h3>
        <p>Courte description du projet — technologies utilisées et rôle joué.</p>
      </div>
      <div class="project-card">
        <h3>Nom du projet</h3>
        <p>Courte description du projet — technologies utilisées et rôle joué.</p>
      </div>
    </div>
  </section>

  <section class="section-block" id="modules">
    <h2>Modules</h2>
    <?php if (empty($matieres)): ?>
      <p class="empty">Aucun module n'a encore été ajouté. Ajoutez un dossier « module… » à la racine du projet puis faites un push.</p>
    <?php else: ?>
      <div class="grid">
        <?php foreach ($matieres as $m): ?>
          <a class="card" href="index.php?matiere=<?= urlencode($m['code']) ?>">
            <div class="code"><?= htmlspecialchars($m['code']) ?></div>
            <div class="name"><?= htmlspecialchars($meta[$m['code']] ?? '') ?></div>
            <div class="count"><?= $m['count'] ?> fichier<?= $m['count'] > 1 ? 's' : '' ?></div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="section-block" id="contact">
    <h2>Contact</h2>
    <ul class="contact-list">
      <li><span class="label">Email</span><a href="mailto:rania@example.com">rania@example.com</a></li>
      <li><span class="label">GitHub</span><a href="https://github.com/" target="_blank" rel="noopener">votre GitHub</a></li>
      <li><span class="label">LinkedIn</span><a href="https://www.linkedin.com/" target="_blank" rel="noopener">Rania Al Amrani</a></li>
    </ul>
  </section>

<?php endif; ?>
</main>

<footer>© <?= date('Y') ?> Rania Al Amrani</footer>
</body>
</html>