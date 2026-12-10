<?php
/**
 * Shared renderer for the Mr. Donar radial social-links landing page.
 */

require_once __DIR__ . '/../database.php';

function renderLandingPage(string $assetPrefix, string $menuBase): void {
    $links = [];
    try {
        $db   = getDB();
        $rows = $db->query("SELECT id,label,url,icon_type,icon_value,color,sort_order FROM social_links WHERE is_active=1 ORDER BY sort_order,id")->fetchAll();
        foreach ($rows as $r) {
            $r['icon_url'] = ($r['icon_type'] === 'upload' && $r['icon_value']) ? 'assets/icons/' . $r['icon_value'] : '';
            $links[] = $r;
        }
    } catch (Throwable $e) {
        $links = [];
    }

    $count    = count($links);
    $angleDeg = $count > 0 ? 360.0 / $count : 72.0;
    $logoSrc  = htmlspecialchars($assetPrefix . 'logo.jpeg');
    $patSrc   = htmlspecialchars($assetPrefix . 'pattern.png');
    ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <link rel="icon" href="<?= $logoSrc ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mr. Donar | مستر دونر</title>
    <meta name="description" content="مستر دونر - مطعم الشاورما الأول.">
    <meta property="og:image" content="<?= $logoSrc ?>">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background-color: #000;
            background-image: url('<?= $patSrc ?>');
            background-repeat: repeat;
            background-size: 150px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow: hidden;
        }
        body::before { content: ''; position: fixed; inset: 0; background: rgba(0,0,0,0.70); z-index: 0; }
        .logo-container { margin-bottom: 50px; text-align: center; z-index: 10; position: relative; }
        .logo-container img { width: 250px; max-width: 80vw; border-radius: 50%; box-shadow: 0 0 40px rgba(212,175,55,0.15); transition: 0.3s ease-in-out; }
        .logo-container img:hover { box-shadow: 0 0 60px rgba(212,175,55,0.3); transform: scale(1.02); }
        .menu { position: relative; z-index: 10; width: 240px; height: 240px; display: flex; align-items: center; justify-content: center; }
        .toggle { position: relative; height: 65px; width: 65px; background: #d4af37; border-radius: 50%; box-shadow: 0 3px 15px rgba(212,175,55,0.4); display: flex; align-items: center; justify-content: center; color: #000; cursor: pointer; transition: 0.5s; z-index: 1000; }
        .click-text { position: absolute; color: #d4af37; font-size: 15px; font-weight: bold; bottom: 55px; pointer-events: none; transition: 0.3s; text-shadow: 0 2px 10px rgba(0,0,0,0.8); animation: pulse 2s infinite; }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }
        .menu.active .click-text { opacity: 0; }
        .menu.active .toggle { transform: rotate(315deg); background: #fff; color: #000; box-shadow: 0 0 20px rgba(255,255,255,0.5); }
        .menu li { position: absolute; left: 0; list-style: none; transition: 0.5s; transform: rotate(calc(var(--angle) * var(--i))); transform-origin: 120px; scale: 0; transition-delay: calc(0.05s * var(--i)); }
        .menu.active li { scale: 1; }
        .menu li a { position: relative; display: flex; align-items: center; justify-content: center; width: 52px; height: 52px; background: #1a1a1a; color: var(--clr); border: 1px solid #333; border-radius: 50%; font-size: 20px; transform: rotate(calc(var(--angle) * -1 * var(--i))); transition: 0.4s; text-decoration: none; overflow: hidden; }
        .menu li a:hover { background: var(--clr); color: #fff; border-color: var(--clr); box-shadow: 0 0 18px var(--clr); transform: rotate(calc(var(--angle) * -1 * var(--i))) scale(1.15); }
        .menu li a svg { width: 20px; height: 20px; flex-shrink: 0; }
        .menu li a img { width: 28px; height: 28px; border-radius: 50%; object-fit: contain; }
        .toggle svg { width: 26px; height: 26px; }
        @media (max-width: 480px) { .logo-container img { width: 190px; } .logo-container { margin-bottom: 30px; } }
    </style>
</head>
<body>
    <div class="logo-container">
        <img src="<?= $logoSrc ?>" alt="Mr. Donar Logo">
    </div>

    <ul class="menu" id="menu" style="--angle: <?= number_format($angleDeg, 4, '.', '') ?>deg;">
        <span class="click-text">اضغط هنا</span>
        <div class="toggle" id="toggleBtn" aria-label="عرض الروابط">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                <line x1="12" y1="5" x2="12" y2="19"/>
                <line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
        </div>

        <?php
        foreach ($links as $i => $link):
            $rawUrl = safeUrl((string)($link['url'] ?? ''));
            if ($rawUrl === '') continue;

            $isExternal  = !str_starts_with($rawUrl, 'tel:') && !str_starts_with($rawUrl, 'mailto:');
            $target      = $isExternal ? 'target="_blank" rel="noopener noreferrer"' : '';
            $color       = htmlspecialchars(safeColor((string)($link['color'] ?? '#ffffff')));
            $url         = htmlspecialchars($rawUrl);
            $rawLabel    = (string)($link['label'] ?? '');
            $label       = htmlspecialchars($rawLabel);
            $firstLetter = htmlspecialchars(mb_substr($rawLabel, 0, 1, 'UTF-8'));
            $safeSvg     = ($link['icon_type'] === 'svg' && !empty($link['icon_value']))
                ? sanitizeSvg((string)$link['icon_value'])
                : '';
        ?>
        <li style="--i:<?= (int)$i ?>;--clr:<?= $color ?>;">
            <a href="<?= $url ?>" <?= $target ?> title="<?= $label ?>">
                <?php if ($link['icon_type'] === 'upload' && !empty($link['icon_url'])): ?>
                    <img src="<?= htmlspecialchars($menuBase . $link['icon_url']) ?>" alt="<?= $label ?>">
                <?php elseif ($safeSvg !== ''): ?>
                    <?= $safeSvg ?>
                <?php else: ?>
                    <?= $firstLetter ?>
                <?php endif; ?>
            </a>
        </li>
        <?php endforeach; ?>
    </ul>

    <script>
        const toggleBtn = document.getElementById('toggleBtn');
        const menu = document.getElementById('menu');
        toggleBtn.addEventListener('click', () => { menu.classList.toggle('active'); });
        window.addEventListener('keydown', e => { if (e.key === 'Escape') menu.classList.remove('active'); });
    </script>
</body>
</html>
<?php
}
