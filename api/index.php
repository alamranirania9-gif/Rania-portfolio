<?php
declare(strict_types=1);

/**
 * Portfolio de Rania Al Amrani – PHP (un seul fichier)
 * Thème : violet & argenté
 * Le site SCANNE automatiquement les dossiers à chaque visite :
 *   - tout dossier "module*" (module 1, module2, module 3 ...)
 *   - chaque sous-dossier = un atelier
 *   - public/images (galerie) et public/docs (documents)
 * => il suffit d'ajouter un fichier dans l'explorateur : il apparaît tout seul,
 *    avec un badge "Nouveau" pendant 24 h et dans "Dernières mises à jour".
 */

$ROOT = dirname(__DIR__);
date_default_timezone_set('Africa/Casablanca');

/* ------------------------------ CONFIG ------------------------------ */
$PROFIL = [
    'nom'     => 'Rania Al Amrani',
    'titre'   => 'Développeuse Web • Étudiante en Développement Digital (OFPPT)',
    'about'   => "Passionnée par le développement web, les bases de données et le design UI/UX. "
               . "Je transforme des maquettes Figma en applications web dynamiques.",
    'email'   => 'ton.email@exemple.com',          // ← à modifier
    'github'  => 'https://github.com/ton-compte',   // ← à modifier
    'linkedin'=> 'https://linkedin.com/in/ton-compte', // ← à modifier
    'skills'  => ['HTML/CSS','JavaScript','PHP','MySQL','Python','Bootstrap','Figma','UI/UX'],
];
$TYPES = [
    'img'   => ['jpg','jpeg','png','gif','webp','svg','avif'],
    'video' => ['mp4','webm','mov','ogg'],
    'pdf'   => ['pdf'],
    'doc'   => ['doc','docx','ppt','pptx','xls','xlsx','txt','md','mdj','zip','rar','sql','php','html','css','js'],
];
$MIMES = [
    'jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','gif'=>'image/gif','webp'=>'image/webp',
    'svg'=>'image/svg+xml','avif'=>'image/avif','mp4'=>'video/mp4','webm'=>'video/webm','mov'=>'video/quicktime',
    'ogg'=>'video/ogg','pdf'=>'application/pdf','txt'=>'text/plain; charset=utf-8','md'=>'text/plain; charset=utf-8',
];
$NEW_DELAY = 86400; // "Nouveau" pendant 24 h

/* ------------------------------ OUTILS ------------------------------ */
function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function fileUrl(string $rel, bool $dl = false): string { return '?f=' . rawurlencode($rel) . ($dl ? '&dl=1' : ''); }
function kindOf(string $name): string {
    global $TYPES;
    $e = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    foreach ($TYPES as $k => $list) if (in_array($e, $list, true)) return $k;
    return 'other';
}
function size(int $b): string {
    $u = ['o','Ko','Mo','Go']; $i = 0;
    while ($b >= 1024 && $i < 3) { $b /= 1024; $i++; }
    return round($b, $i ? 1 : 0) . ' ' . $u[$i];
}
function prettyName(string $n): string { return ucfirst(trim(preg_replace('/[_\-]+/', ' ', $n))); }
function listDirs(string $abs): array {
    $out = [];
    foreach (@scandir($abs) ?: [] as $d) {
        if ($d[0] === '.' ) continue;
        if (is_dir("$abs/$d")) $out[] = $d;
    }
    usort($out, 'strnatcasecmp');
    return $out;
}
function scanFiles(string $abs, string $rel): array {
    $files = [];
    if (!is_dir($abs)) return $files;
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($abs, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($it as $f) {
        if (!$f->isFile()) continue;
        $sub = ltrim(str_replace('\\', '/', substr($f->getPathname(), strlen($abs))), '/');
        $files[] = [
            'name' => $f->getFilename(),
            'rel'  => $rel . '/' . $sub,
            'kind' => kindOf($f->getFilename()),
            'size' => $f->getSize(),
            'time' => $f->getMTime(),
        ];
    }
    usort($files, fn($a, $b) => strnatcasecmp($a['rel'], $b['rel']));
    return $files;
}
function allowedRel(string $rel): bool {
    $first = explode('/', str_replace('\\', '/', $rel))[0] ?? '';
    return $first === 'public' || (bool)preg_match('/^module/i', $first);
}

/* --------------------------- SCAN AUTOMATIQUE --------------------------- */
function scanSite(string $ROOT): array {
    $modules = [];
    foreach (listDirs($ROOT) as $d) {
        if (!preg_match('/^module/i', $d)) continue;
        $ateliers = [];
        foreach (listDirs("$ROOT/$d") as $a) {
            $ateliers[] = ['name' => $a, 'files' => scanFiles("$ROOT/$d/$a", "$d/$a")];
        }
        $loose = [];
        foreach (@scandir("$ROOT/$d") ?: [] as $f) {
            if ($f[0] !== '.' && is_file("$ROOT/$d/$f")) {
                $loose[] = ['name'=>$f,'rel'=>"$d/$f",'kind'=>kindOf($f),'size'=>filesize("$ROOT/$d/$f"),'time'=>filemtime("$ROOT/$d/$f")];
            }
        }
        $modules[] = ['name' => $d, 'ateliers' => $ateliers, 'loose' => $loose];
    }
    return [
        'modules' => $modules,
        'images'  => scanFiles("$ROOT/public/images", 'public/images'),
        'docs'    => scanFiles("$ROOT/public/docs", 'public/docs'),
    ];
}
function flatten(array $site): array {
    $all = [];
    foreach ($site['modules'] as $m) {
        foreach ($m['ateliers'] as $a) foreach ($a['files'] as $f) $all[] = $f + ['ctx' => $m['name'] . ' › ' . $a['name']];
        foreach ($m['loose'] as $f) $all[] = $f + ['ctx' => $m['name']];
    }
    foreach ($site['images'] as $f) $all[] = $f + ['ctx' => 'Galerie'];
    foreach ($site['docs'] as $f)   $all[] = $f + ['ctx' => 'Documents'];
    return $all;
}

/* --------------------- ROUTE : SERVIR UN FICHIER (?f=) --------------------- */
if (isset($_GET['f'])) {
    $rel = str_replace('\\', '/', (string)$_GET['f']);
    $abs = realpath($ROOT . '/' . $rel);
    $base = realpath($ROOT);
    if (!$abs || !$base || strpos($abs, $base . DIRECTORY_SEPARATOR) !== 0 || !is_file($abs) || !allowedRel($rel)) {
        http_response_code(404); exit('Fichier introuvable');
    }
    $ext  = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
    $mime = $MIMES[$ext] ?? 'application/octet-stream';
    $size = filesize($abs);
    $start = 0; $end = $size - 1;
    header('Content-Type: ' . $mime);
    header('Accept-Ranges: bytes');
    header('Cache-Control: public, max-age=3600');
    $disp = isset($_GET['dl']) || $mime === 'application/octet-stream' ? 'attachment' : 'inline';
    header('Content-Disposition: ' . $disp . '; filename*=UTF-8\'\'' . rawurlencode(basename($abs)));
    if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) { // lecture vidéo
        if ($m[1] !== '') $start = (int)$m[1];
        if ($m[2] !== '') $end = min((int)$m[2], $size - 1);
        http_response_code(206);
        header("Content-Range: bytes $start-$end/$size");
    }
    header('Content-Length: ' . ($end - $start + 1));
    $fp = fopen($abs, 'rb'); fseek($fp, $start);
    $left = $end - $start + 1;
    while ($left > 0 && !feof($fp)) { $chunk = fread($fp, min(8192, $left)); echo $chunk; $left -= strlen($chunk); }
    fclose($fp); exit;
}

$site = scanSite($ROOT);
$all  = flatten($site);

/* ------------- ROUTE : SIGNATURE POUR LA MISE À JOUR AUTO (?sig) ------------- */
if (isset($_GET['sig'])) {
    header('Content-Type: application/json'); header('Cache-Control: no-store');
    $sig = md5(implode('|', array_map(fn($f) => $f['rel'] . $f['size'] . $f['time'], $all)));
    echo json_encode(['sig' => $sig, 'count' => count($all)]); exit;
}
$sig = md5(implode('|', array_map(fn($f) => $f['rel'] . $f['size'] . $f['time'], $all)));

usort($all, fn($a, $b) => $b['time'] <=> $a['time']);
$recent  = array_slice($all, 0, 6);
$nbAt    = array_sum(array_map(fn($m) => count($m['ateliers']), $site['modules']));
$isNew   = fn(array $f): bool => (time() - $f['time']) < $NEW_DELAY;
$lastUp  = $all ? date('d/m/Y à H:i', $all[0]['time']) : '—';

/* ------------------------------ COMPOSANTS ------------------------------ */
function icon(string $k): string {
    return ['img'=>'🖼️','video'=>'🎬','pdf'=>'📕','doc'=>'📄','other'=>'📎'][$k] ?? '📎';
}
function renderFile(array $f, callable $isNew): string {
    $u = fileUrl($f['rel']); $n = h($f['name']);
    $badge = $isNew($f) ? '<span class="badge">Nouveau</span>' : '';
    $meta = '<small>' . size($f['size']) . ' • ' . date('d/m/Y', $f['time']) . '</small>';
    switch ($f['kind']) {
        case 'img':
            return "<figure class='card media' data-name='$n'>$badge<a href='$u' class='zoom' data-cap='$n'><img loading='lazy' src='$u' alt='$n'></a><figcaption>$n $meta</figcaption></figure>";
        case 'video':
            return "<figure class='card media' data-name='$n'>$badge<video controls preload='metadata' src='$u'></video><figcaption>$n $meta</figcaption></figure>";
        default:
            return "<div class='card file' data-name='$n'>$badge<span class='ico'>" . icon($f['kind']) . "</span><div class='fi'><b>$n</b>$meta</div>"
                 . "<div class='act'><a href='$u' target='_blank' rel='noopener'>Ouvrir</a><a href='" . fileUrl($f['rel'], true) . "'>Télécharger</a></div></div>";
    }
}
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($PROFIL['nom']) ?> – Portfolio</title>
<meta name="description" content="<?= h($PROFIL['about']) ?>">
<style>
:root{
  --bg:#0b0714; --bg2:#140c26; --card:#1a1130; --line:#2f2150;
  --violet:#7c3aed; --violet2:#a855f7; --violet3:#c4b5fd;
  --silver:#c9ccd6; --silver2:#e8eaf0; --muted:#9a9db0;
  --grad:linear-gradient(135deg,#7c3aed,#a855f7 55%,#c9ccd6);
}
*{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth}
body{font-family:'Segoe UI',system-ui,sans-serif;background:radial-gradient(1200px 600px at 80% -10%,#2a1457 0%,transparent 60%),var(--bg);color:var(--silver2);line-height:1.6}
a{color:var(--violet3);text-decoration:none}
.silver{background:linear-gradient(90deg,#fff,#c9ccd6 50%,#8e92a6);-webkit-background-clip:text;background-clip:text;color:transparent}
.wrap{max-width:1150px;margin:auto;padding:0 22px}
/* nav */
nav{position:sticky;top:0;z-index:50;backdrop-filter:blur(14px);background:rgba(11,7,20,.75);border-bottom:1px solid var(--line)}
nav .wrap{display:flex;justify-content:space-between;align-items:center;height:62px}
.logo{font-weight:800;font-size:1.15rem;letter-spacing:.5px}
.logo b{color:var(--violet2)}
nav ul{display:flex;gap:22px;list-style:none;font-size:.95rem}
nav ul a{color:var(--silver)} nav ul a:hover{color:var(--violet2)}
/* hero */
.hero{padding:90px 0 70px;text-align:center}
.hero .tag{display:inline-block;border:1px solid var(--violet);color:var(--violet3);padding:5px 16px;border-radius:99px;font-size:.85rem;margin-bottom:22px;background:rgba(124,58,237,.12)}
.hero h1{font-size:clamp(2.2rem,6vw,4.2rem);line-height:1.1;margin-bottom:14px}
.hero p{color:var(--silver);max-width:640px;margin:0 auto 28px}
.btn{display:inline-block;padding:12px 26px;border-radius:12px;font-weight:600;border:1px solid var(--violet);margin:4px}
.btn.p{background:var(--grad);color:#0b0714;border:0}
.btn:hover{transform:translateY(-2px);box-shadow:0 10px 30px rgba(124,58,237,.4)}
.stats{display:flex;justify-content:center;gap:16px;flex-wrap:wrap;margin-top:44px}
.stat{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:16px 28px;min-width:130px}
.stat b{display:block;font-size:1.8rem;background:var(--grad);-webkit-background-clip:text;background-clip:text;color:transparent}
.stat span{color:var(--muted);font-size:.85rem}
/* sections */
section{padding:64px 0}
h2{font-size:2rem;margin-bottom:8px}
h2::after{content:"";display:block;width:70px;height:4px;border-radius:4px;background:var(--grad);margin-top:8px}
.sub{color:var(--muted);margin:10px 0 28px}
.skills{display:flex;flex-wrap:wrap;gap:10px;margin-top:18px}
.skills span{padding:8px 16px;border-radius:10px;background:var(--card);border:1px solid var(--line);color:var(--silver)}
.skills span:hover{border-color:var(--violet2);color:#fff}
/* modules */
.search{width:100%;padding:14px 18px;border-radius:14px;border:1px solid var(--line);background:var(--bg2);color:var(--silver2);font-size:1rem;margin-bottom:26px}
.search:focus{outline:2px solid var(--violet)}
details.mod{background:linear-gradient(180deg,var(--card),var(--bg2));border:1px solid var(--line);border-radius:20px;margin-bottom:18px;overflow:hidden}
details.mod>summary{cursor:pointer;list-style:none;padding:20px 24px;display:flex;justify-content:space-between;align-items:center;font-size:1.25rem;font-weight:700}
details.mod>summary::-webkit-details-marker{display:none}
details.mod>summary .cnt{font-size:.82rem;font-weight:500;color:var(--violet3);background:rgba(124,58,237,.18);padding:4px 12px;border-radius:99px}
.mod .body{padding:0 24px 24px}
.atelier{border-top:1px dashed var(--line);padding-top:18px;margin-top:18px}
.atelier h3{font-size:1.05rem;margin-bottom:12px;color:var(--silver2);display:flex;gap:10px;align-items:center}
.atelier h3::before{content:"";width:10px;height:10px;border-radius:50%;background:var(--grad)}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:14px}
.card{position:relative;background:var(--bg2);border:1px solid var(--line);border-radius:14px;overflow:hidden;transition:.25s}
.card:hover{border-color:var(--violet2);transform:translateY(-3px);box-shadow:0 12px 30px rgba(124,58,237,.25)}
.media img,.media video{width:100%;height:170px;object-fit:cover;display:block;background:#000}
figcaption{padding:10px 12px;font-size:.88rem;word-break:break-word}
small{display:block;color:var(--muted);font-size:.76rem}
.file{display:flex;gap:12px;align-items:center;padding:14px;flex-wrap:wrap}
.file .ico{font-size:1.9rem}.file .fi{flex:1;min-width:120px;word-break:break-word}
.act{display:flex;gap:8px;width:100%}
.act a{flex:1;text-align:center;padding:7px;border-radius:9px;font-size:.82rem;border:1px solid var(--line);color:var(--silver)}
.act a:first-child{background:var(--violet);border-color:var(--violet);color:#fff}
.act a:hover{border-color:var(--violet2)}
.badge{position:absolute;top:10px;right:10px;z-index:2;background:var(--grad);color:#0b0714;font-size:.7rem;font-weight:800;padding:3px 10px;border-radius:99px;animation:pulse 2s infinite}
@keyframes pulse{50%{box-shadow:0 0 0 6px rgba(168,85,247,.25)}}
.empty{color:var(--muted);font-style:italic}
/* recent */
.recent{display:grid;gap:12px}
.rec{display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap;padding:14px 18px;background:var(--card);border:1px solid var(--line);border-left:4px solid var(--violet2);border-radius:12px}
.rec span{color:var(--muted);font-size:.85rem}
/* footer */
footer{border-top:1px solid var(--line);padding:34px 0;text-align:center;color:var(--muted);font-size:.9rem}
.soc a{margin:0 10px}
/* lightbox */
#lb{position:fixed;inset:0;background:rgba(5,3,12,.92);display:none;align-items:center;justify-content:center;flex-direction:column;z-index:100;padding:20px}
#lb.on{display:flex}
#lb img{max-width:94vw;max-height:80vh;border-radius:14px;border:2px solid var(--violet)}
#lb p{margin-top:12px;color:var(--silver)}
#lb button{position:absolute;top:18px;right:24px;background:none;border:0;color:#fff;font-size:2.2rem;cursor:pointer}
#toast{position:fixed;bottom:22px;right:22px;background:var(--grad);color:#0b0714;padding:12px 20px;border-radius:12px;font-weight:700;display:none;z-index:120;cursor:pointer}
@media(max-width:700px){nav ul{display:none}}
</style>
</head>
<body>

<nav><div class="wrap">
  <div class="logo">RANIA<b>.</b>DEV</div>
  <ul>
    <li><a href="#apropos">À propos</a></li>
    <li><a href="#modules">Modules</a></li>
    <li><a href="#recent">Mises à jour</a></li>
    <li><a href="#galerie">Galerie</a></li>
    <li><a href="#docs">Documents</a></li>
    <li><a href="#contact">Contact</a></li>
  </ul>
</div></nav>

<header class="hero"><div class="wrap">
  <span class="tag">✨ Portfolio mis à jour automatiquement</span>
  <h1><span class="silver"><?= h($PROFIL['nom']) ?></span></h1>
  <p><?= h($PROFIL['titre']) ?></p>
  <a class="btn p" href="#modules">Voir mes modules</a>
  <a class="btn" href="#contact">Me contacter</a>
  <div class="stats">
    <div class="stat"><b><?= count($site['modules']) ?></b><span>Modules</span></div>
    <div class="stat"><b><?= $nbAt ?></b><span>Ateliers</span></div>
    <div class="stat"><b><?= count($all) ?></b><span>Fichiers</span></div>
    <div class="stat"><b style="font-size:1.05rem"><?= $lastUp ?></b><span>Dernière mise à jour</span></div>
  </div>
</div></header>

<section id="apropos"><div class="wrap">
  <h2>À propos</h2>
  <p class="sub"><?= h($PROFIL['about']) ?></p>
  <div class="skills"><?php foreach ($PROFIL['skills'] as $s): ?><span><?= h($s) ?></span><?php endforeach; ?></div>
</div></section>

<section id="modules"><div class="wrap">
  <h2>Mes modules</h2>
  <p class="sub">Chaque module contient ses ateliers, avec photos, vidéos, PDF et ressources.</p>
  <input class="search" id="q" type="search" placeholder="🔍 Rechercher un fichier ou un atelier...">

  <?php if (!$site['modules']): ?><p class="empty">Aucun dossier « module » trouvé.</p><?php endif; ?>
  <?php foreach ($site['modules'] as $i => $m):
      $count = count($m['loose']); foreach ($m['ateliers'] as $a) $count += count($a['files']); ?>
    <details class="mod" <?= $i === 0 ? 'open' : '' ?>>
      <summary><span>📂 <?= h(prettyName($m['name'])) ?></span><span class="cnt"><?= count($m['ateliers']) ?> ateliers • <?= $count ?> fichiers</span></summary>
      <div class="body">
        <?php foreach ($m['ateliers'] as $a): ?>
          <div class="atelier" id="<?= h(preg_replace('/\W+/', '-', strtolower($m['name'] . '-' . $a['name']))) ?>">
            <h3><?= h(prettyName($a['name'])) ?></h3>
            <?php if (!$a['files']): ?><p class="empty">Dossier vide pour le moment.</p><?php else: ?>
              <div class="grid"><?php foreach ($a['files'] as $f) echo renderFile($f, $isNew); ?></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
        <?php if ($m['loose']): ?>
          <div class="atelier"><h3>Autres ressources du module</h3>
            <div class="grid"><?php foreach ($m['loose'] as $f) echo renderFile($f, $isNew); ?></div>
          </div>
        <?php endif; ?>
      </div>
    </details>
  <?php endforeach; ?>
</div></section>

<section id="recent"><div class="wrap">
  <h2>Dernières mises à jour</h2>
  <p class="sub">Les fichiers ajoutés ou modifiés récemment apparaissent ici automatiquement.</p>
  <div class="recent">
    <?php foreach ($recent as $f): ?>
      <a class="rec" href="<?= fileUrl($f['rel']) ?>" target="_blank" rel="noopener">
        <div><?= icon($f['kind']) ?> <b><?= h($f['name']) ?></b> <?= $isNew($f) ? '<span class="badge" style="position:static;display:inline-block">Nouveau</span>' : '' ?><br><span><?= h($f['ctx']) ?></span></div>
        <span><?= date('d/m/Y H:i', $f['time']) ?> • <?= size($f['size']) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</div></section>

<section id="galerie"><div class="wrap">
  <h2>Galerie</h2>
  <p class="sub">Photos du dossier <code>public/images</code>.</p>
  <?php if (!$site['images']): ?><p class="empty">Aucune image.</p><?php else: ?>
  <div class="grid"><?php foreach ($site['images'] as $f) echo renderFile($f, $isNew); ?></div><?php endif; ?>
</div></section>

<section id="docs"><div class="wrap">
  <h2>Documents</h2>
  <p class="sub">Fichiers du dossier <code>public/docs</code> (conception de base de données, diagrammes UML...).</p>
  <?php if (!$site['docs']): ?><p class="empty">Aucun document.</p><?php else: ?>
  <div class="grid"><?php foreach ($site['docs'] as $f) echo renderFile($f, $isNew); ?></div><?php endif; ?>
</div></section>

<footer id="contact"><div class="wrap">
  <h2 style="display:inline-block">Contact</h2>
  <p class="soc" style="margin-top:18px">
    <a href="mailto:<?= h($PROFIL['email']) ?>">✉️ Email</a>
    <a href="<?= h($PROFIL['github']) ?>" target="_blank" rel="noopener">GitHub</a>
    <a href="<?= h($PROFIL['linkedin']) ?>" target="_blank" rel="noopener">LinkedIn</a>
  </p>
  <p style="margin-top:18px">© <?= date('Y') ?> <?= h($PROFIL['nom']) ?> — Fait avec PHP, en violet &amp; argenté 💜</p>
</div></footer>

<div id="lb"><button aria-label="Fermer">×</button><img alt=""><p></p></div>
<div id="toast">🔄 Nouveau contenu disponible — cliquer pour actualiser</div>

<script>
/* Lightbox photos */
const lb = document.getElementById('lb'), lbImg = lb.querySelector('img'), lbP = lb.querySelector('p');
document.addEventListener('click', e => {
  const a = e.target.closest('a.zoom');
  if (a) { e.preventDefault(); lbImg.src = a.href; lbP.textContent = a.dataset.cap; lb.classList.add('on'); }
  else if (e.target.closest('#lb')) lb.classList.remove('on');
});
document.addEventListener('keydown', e => { if (e.key === 'Escape') lb.classList.remove('on'); });

/* Recherche instantanée */
document.getElementById('q').addEventListener('input', e => {
  const v = e.target.value.toLowerCase().trim();
  document.querySelectorAll('.mod .card').forEach(c => {
    c.style.display = !v || c.dataset.name.toLowerCase().includes(v) ? '' : 'none';
  });
  if (v) document.querySelectorAll('details.mod').forEach(d => d.open = true);
});

/* Mise à jour automatique : vérifie toutes les 30 s si un fichier a été ajouté/modifié */
let current = <?= json_encode($sig) ?>;
setInterval(async () => {
  try {
    const r = await fetch('?sig=1', {cache: 'no-store'});
    const d = await r.json();
    if (d.sig !== current) {
      const t = document.getElementById('toast'); t.style.display = 'block';
      t.onclick = () => location.reload();
    }
  } catch (_) {}
}, 30000);
</script>
</body>
</html>