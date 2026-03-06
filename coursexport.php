<?php
/**
 * Module Exporteur de cours pour ZwiiCampus.
 *
 * Exporte les pages d'un espace et les articles de blog en Markdown, EPUB
 * et en vue imprimable PDF.
 *
 * @version 5.1
 * @license GNU General Public License v3.0
 */
class coursexport extends common
{
    const VERSION       = '5.1';
    const REALNAME      = 'Exporteur de cours';
    const DELETE        = true;
    const UPDATE        = '0.0';
    const DATADIRECTORY = '';

    public static $actions = [
        'index'      => self::ROLE_VISITOR,
        'exportpdf'  => self::ROLE_VISITOR,
        'exportmd'   => self::ROLE_VISITOR,
        'exportepub' => self::ROLE_VISITOR,
        'config'     => self::ROLE_EDITOR,
    ];

    public static $defaultConfig = [
        'allowPDF'        => true,
        'allowMD'         => true,
        'allowEPUB'       => true,
        'includeBlog'     => true,
        'includeMetadata' => true,
        'customFooter'    => '',
    ];

    public static $coursePages = [];
    public static $blogs       = [];

    public function index()
    {
        $this->initConfig();
        self::$coursePages = $this->getCoursePages();
        self::$blogs       = $this->getBlogs();

        $this->addOutput([
            'title'             => helper::translate('Exporter le cours'),
            'view'              => 'index',
            'showBarEditButton' => true,
            'showPageContent'   => true,
        ]);
    }

    public function exportpdf()
    {
        $config = $this->getModuleConfig();
        if (!$config['allowPDF']) {
            $this->addOutput(['access' => false]);
            return;
        }

        [$pages, $posts] = $this->collectSelection();
        if (empty($pages) && empty($posts)) {
            $this->addOutput([
                'redirect'     => helper::baseUrl() . $this->getUrl(0),
                'notification' => helper::translate('Aucun contenu sélectionné pour l’export.'),
                'state'        => false,
            ]);
            return;
        }

        $courseId    = self::$siteContent;
        $courseTitle = $this->normalizeText($this->getData(['course', $courseId, 'title']) ?? $courseId);
        $baseUrl     = rtrim(helper::baseUrl(false, true), '/');

        $html = $this->buildPrintableHtml($courseTitle, $pages, $posts, $courseId, $config, $baseUrl);

        $this->addOutput([
            'display' => self::DISPLAY_RAW,
            'content' => $html,
        ]);
    }

    public function exportmd()
    {
        $config = $this->getModuleConfig();
        if (!$config['allowMD']) {
            $this->addOutput(['access' => false]);
            return;
        }

        [$pages, $posts] = $this->collectSelection();
        if (empty($pages) && empty($posts)) {
            $this->addOutput([
                'redirect'     => helper::baseUrl() . $this->getUrl(0),
                'notification' => helper::translate('Aucun contenu sélectionné pour l’export.'),
                'state'        => false,
            ]);
            return;
        }

        $courseId    = self::$siteContent;
        $courseTitle = $this->normalizeText($this->getData(['course', $courseId, 'title']) ?? $courseId);
        $baseUrl     = rtrim(helper::baseUrl(false, true), '/');
        $filename    = $this->safeFilename($courseTitle) . '.md';

        $md  = '# ' . $courseTitle . "\n\n";
        if ($config['includeMetadata']) {
            $md .= '> Exporté le ' . date('d/m/Y à H:i') . "  \n";
            $md .= '> ' . count($pages) . ' page(s) · ' . count($posts) . " article(s)\n\n";
        }
        $md .= "---\n\n";

        foreach ($pages as $page) {
            $content = $this->makeHtmlUrlsAbsolute($this->getPage($page['id'], $courseId), $baseUrl);
            $md .= '## ' . $page['title'] . "\n\n";
            if (!empty($page['path']) && $page['path'] !== $page['title']) {
                $md .= '*' . $page['path'] . "*\n\n";
            }
            $md .= $this->htmlToMarkdown($content) . "\n\n---\n\n";
        }

        if (!empty($posts)) {
            $currentBlog = null;
            foreach ($posts as $post) {
                if ($currentBlog !== $post['blogId']) {
                    $currentBlog = $post['blogId'];
                    $md .= '## Blog — ' . $post['blogTitle'] . "\n\n";
                }
                $md .= '### ' . $post['title'] . "\n\n";
                if (!empty($post['publishedOn'])) {
                    $md .= '*' . date('d/m/Y', $post['publishedOn']) . "*\n\n";
                }
                $content = $this->makeHtmlUrlsAbsolute($post['content'], $baseUrl);
                $md .= $this->htmlToMarkdown($content) . "\n\n---\n\n";
            }
        }

        if (!empty($config['customFooter'])) {
            $md .= trim($config['customFooter']) . "\n";
        }

        header('Content-Type: text/markdown; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache, must-revalidate');
        echo $md;
        exit;
    }

    public function exportepub()
    {
        $config = $this->getModuleConfig();
        if (!$config['allowEPUB']) {
            $this->addOutput(['access' => false]);
            return;
        }

        if (!class_exists('ZipArchive')) {
            $this->addOutput([
                'redirect'     => helper::baseUrl() . $this->getUrl(0),
                'notification' => helper::translate("L'extension PHP ZipArchive est requise pour l’export EPUB."),
                'state'        => false,
            ]);
            return;
        }

        [$pages, $posts] = $this->collectSelection();
        if (empty($pages) && empty($posts)) {
            $this->addOutput([
                'redirect'     => helper::baseUrl() . $this->getUrl(0),
                'notification' => helper::translate('Aucun contenu sélectionné pour l’export.'),
                'state'        => false,
            ]);
            return;
        }

        $courseId    = self::$siteContent;
        $courseTitle = $this->normalizeText($this->getData(['course', $courseId, 'title']) ?? $courseId);
        $filename    = $this->safeFilename($courseTitle) . '.epub';
        $data        = $this->buildEpub($courseTitle, $pages, $posts, $courseId, $config);

        header('Content-Type: application/epub+zip');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache, must-revalidate');
        echo $data;
        exit;
    }

    public function config()
    {
        if ($this->getUser('permission', __CLASS__, __FUNCTION__) === true && $this->isPost()) {
            $this->setData([
                'module', $this->getUrl(0), 'config',
                [
                    'allowPDF'        => $this->getInput('coursexportConfigAllowPDF', helper::FILTER_BOOLEAN),
                    'allowMD'         => $this->getInput('coursexportConfigAllowMD', helper::FILTER_BOOLEAN),
                    'allowEPUB'       => $this->getInput('coursexportConfigAllowEPUB', helper::FILTER_BOOLEAN),
                    'includeBlog'     => $this->getInput('coursexportConfigIncludeBlog', helper::FILTER_BOOLEAN),
                    'includeMetadata' => $this->getInput('coursexportConfigIncludeMetadata', helper::FILTER_BOOLEAN),
                    'customFooter'    => $this->getInput('coursexportConfigCustomFooter', helper::FILTER_STRING_LONG),
                    'versionData'     => self::VERSION,
                ],
            ]);
            $this->addOutput([
                'redirect'     => helper::baseUrl() . $this->getUrl(0) . '/config',
                'notification' => helper::translate('Configuration enregistrée'),
                'state'        => true,
            ]);
            return;
        }

        $this->addOutput([
            'title'             => helper::translate('Configuration – Exporteur de cours'),
            'view'              => 'config',
            'showBarEditButton' => true,
            'showPageContent'   => true,
        ]);
    }

    private function initConfig(): void
    {
        if (is_null($this->getData(['module', $this->getUrl(0), 'config', 'versionData']))) {
            $data = self::$defaultConfig;
            $data['versionData'] = self::VERSION;
            $this->setData(['module', $this->getUrl(0), 'config', $data]);
        }
    }

    private function getModuleConfig(): array
    {
        return array_merge(
            self::$defaultConfig,
            $this->getData(['module', $this->getUrl(0), 'config']) ?? []
        );
    }

    private function collectSelection(): array
    {
        $pages  = $this->filterPages($this->getCoursePages(), $this->getSelectedIds('cxPages'));
        $posts  = $this->filterPosts($this->flattenBlogPosts($this->getBlogs()), $this->getSelectedIds('cxPosts'));
        return [array_values($pages), array_values($posts)];
    }

    private function getSelectedIds(string $key): ?array
    {
        if (!isset($_POST[$key]) || !is_array($_POST[$key])) {
            return null;
        }
        return array_values(array_unique(array_map('strval', $_POST[$key])));
    }

    private function filterPages(array $pages, ?array $selection): array
    {
        if ($selection === null) {
            return $pages;
        }
        return array_filter($pages, function ($page) use ($selection) {
            return in_array((string) $page['id'], $selection, true);
        });
    }

    private function filterPosts(array $posts, ?array $selection): array
    {
        if ($selection === null) {
            return $posts;
        }
        return array_filter($posts, function ($post) use ($selection) {
            return in_array((string) $post['id'], $selection, true);
        });
    }

    private function getCoursePages(): array
    {
        $ordered = $this->getOrderedPageRecords();
        $pages   = [];
        foreach ($ordered as $page) {
            if (($page['moduleId'] ?? '') === 'blog') {
                continue;
            }
            if (($page['id'] ?? '') === $this->getUrl(0)) {
                continue;
            }
            if (($page['block'] ?? '') === 'bar') {
                continue;
            }
            if (!empty($page['disable'])) {
                continue;
            }
            if (empty($page['title'])) {
                continue;
            }
            $pages[] = $page;
        }
        return $pages;
    }

    private function getBlogs(): array
    {
        $config = $this->getModuleConfig();
        if (!$config['includeBlog']) {
            return [];
        }

        $ordered = $this->getOrderedPageRecords();
        $blogs   = [];
        foreach ($ordered as $page) {
            if (($page['moduleId'] ?? '') !== 'blog') {
                continue;
            }
            if (empty($page['title'])) {
                continue;
            }
            $blogId = $page['id'];
            $posts  = [];
            foreach (($this->getData(['module', $blogId, 'posts']) ?? []) as $postId => $post) {
                if (($post['state'] ?? false) !== true) {
                    continue;
                }
                $posts[] = [
                    'id'          => $blogId . ':' . $postId,
                    'postId'      => (string) $postId,
                    'blogId'      => (string) $blogId,
                    'blogTitle'   => $this->normalizeText($page['title']),
                    'title'       => $this->normalizeText($post['title'] ?? $postId),
                    'content'     => (string) ($post['content'] ?? ''),
                    'publishedOn' => (int) ($post['publishedOn'] ?? 0),
                    'position'    => (int) ($post['position'] ?? 9999),
                ];
            }

            usort($posts, function ($a, $b) {
                $dateCmp = ($b['publishedOn'] ?? 0) <=> ($a['publishedOn'] ?? 0);
                if ($dateCmp !== 0) {
                    return $dateCmp;
                }
                return strnatcasecmp($a['title'], $b['title']);
            });

            $page['posts'] = $posts;
            $blogs[] = $page;
        }

        return $blogs;
    }

    private function flattenBlogPosts(array $blogs): array
    {
        $posts = [];
        foreach ($blogs as $blog) {
            foreach (($blog['posts'] ?? []) as $post) {
                $posts[] = $post;
            }
        }
        return $posts;
    }

    private function getOrderedPageRecords(): array
    {
        $allPages = $this->getData(['page']) ?? [];
        $index    = [];

        foreach ($allPages as $pageId => $page) {
            $index[(string) $pageId] = [
                'id'           => (string) $pageId,
                'title'        => $this->normalizeText($page['title'] ?? $pageId),
                'moduleId'     => (string) ($page['moduleId'] ?? ''),
                'parentPageId' => (string) ($page['parentPageId'] ?? ''),
                'position'     => (int) ($page['position'] ?? 9999),
                'block'        => (string) ($page['block'] ?? ''),
                'disable'      => (bool) ($page['disable'] ?? false),
            ];
        }

        $children = [];
        foreach ($index as $pageId => $page) {
            $parent = $page['parentPageId'];
            if ($parent !== '' && isset($index[$parent])) {
                $children[$parent][] = $pageId;
            } else {
                $children[''][] = $pageId;
            }
        }

        foreach ($children as &$ids) {
            usort($ids, function ($a, $b) use ($index) {
                $cmp = ($index[$a]['position'] ?? 9999) <=> ($index[$b]['position'] ?? 9999);
                if ($cmp !== 0) {
                    return $cmp;
                }
                return strnatcasecmp($index[$a]['title'] ?? $a, $index[$b]['title'] ?? $b);
            });
        }
        unset($ids);

        $ordered = [];
        $walk = function ($parentId, $depth, $trail) use (&$walk, &$ordered, $children, $index) {
            foreach ($children[$parentId] ?? [] as $pageId) {
                $page   = $index[$pageId];
                $path   = array_merge($trail, [$page['title']]);
                $page['depth'] = $depth;
                $page['path']  = implode(' › ', array_filter($path, 'strlen'));
                $ordered[] = $page;
                $walk($pageId, $depth + 1, $path);
            }
        };
        $walk('', 0, []);

        return $ordered;
    }

    private function buildPrintableHtml(string $courseTitle, array $pages, array $posts, string $courseId, array $config, string $baseUrl): string
    {
        $e = function (string $value): string {
            return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        };

        $summary = count($pages) . ' page(s)';
        if (!empty($posts)) {
            $summary .= ' · ' . count($posts) . ' article(s)';
        }

        $doc = '';
        $doc .= '<section class="cx-cover">';
        $doc .= '<div class="cx-cover-inner">';
        $doc .= '<p class="cx-kicker">Export pédagogique</p>';
        $doc .= '<h1>' . $e($courseTitle) . '</h1>';
        if ($config['includeMetadata']) {
            $doc .= '<p class="cx-meta">' . $e($summary) . '</p>';
            $doc .= '<p class="cx-meta">Exporté le ' . $e(date('d/m/Y à H:i')) . '</p>';
        }
        $doc .= '</div>';
        $doc .= '</section>';

        if (count($pages) + count($posts) > 1) {
            $doc .= '<section class="cx-toc cx-page-break-before">';
            $doc .= '<h2>Sommaire</h2><ol>';
            foreach ($pages as $page) {
                $doc .= '<li><span>' . $e($page['path'] ?: $page['title']) . '</span></li>';
            }
            $currentBlog = null;
            foreach ($posts as $post) {
                if ($currentBlog !== $post['blogId']) {
                    $currentBlog = $post['blogId'];
                    $doc .= '<li class="cx-toc-group"><span>Blog — ' . $e($post['blogTitle']) . '</span></li>';
                }
                $label = $post['title'];
                if (!empty($post['publishedOn'])) {
                    $label .= ' — ' . date('d/m/Y', $post['publishedOn']);
                }
                $doc .= '<li class="cx-toc-child"><span>' . $e($label) . '</span></li>';
            }
            $doc .= '</ol></section>';
        }

        foreach ($pages as $page) {
            $content = $this->makeHtmlUrlsAbsolute($this->getPage($page['id'], $courseId), $baseUrl);
            $doc .= '<section class="cx-chapter cx-page-break-before">';
            $doc .= '<header class="cx-head">';
            $doc .= '<p class="cx-section-label">Page</p>';
            $doc .= '<h2>' . $e($page['title']) . '</h2>';
            if ($config['includeMetadata'] && !empty($page['path']) && $page['path'] !== $page['title']) {
                $doc .= '<p class="cx-path">' . $e($page['path']) . '</p>';
            }
            $doc .= '</header>';
            $doc .= '<div class="cx-body">' . $content . '</div>';
            $doc .= '</section>';
        }

        $currentBlog = null;
        foreach ($posts as $post) {
            if ($currentBlog !== $post['blogId']) {
                $currentBlog = $post['blogId'];
                $doc .= '<section class="cx-blog-title cx-page-break-before">';
                $doc .= '<p class="cx-section-label">Blog</p>';
                $doc .= '<h2>' . $e($post['blogTitle']) . '</h2>';
                $doc .= '</section>';
            }
            $content = $this->makeHtmlUrlsAbsolute($post['content'], $baseUrl);
            $doc .= '<section class="cx-chapter cx-page-break-before">';
            $doc .= '<header class="cx-head">';
            $doc .= '<p class="cx-section-label">Article</p>';
            $doc .= '<h2>' . $e($post['title']) . '</h2>';
            if ($config['includeMetadata']) {
                $meta = $post['blogTitle'];
                if (!empty($post['publishedOn'])) {
                    $meta = date('d/m/Y', $post['publishedOn']) . ' — ' . $meta;
                }
                $doc .= '<p class="cx-path">' . $e($meta) . '</p>';
            }
            $doc .= '</header>';
            $doc .= '<div class="cx-body">' . $content . '</div>';
            $doc .= '</section>';
        }

        if (!empty($config['customFooter'])) {
            $doc .= '<div class="cx-custom-footer">' . nl2br($e(trim($config['customFooter']))) . '</div>';
        }

        return '<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>' . $e($courseTitle) . '</title>
<style>
*{box-sizing:border-box}
html,body{margin:0;padding:0;background:#eceff3;color:#1f2937}
body{font-family:Georgia,"Times New Roman",serif;line-height:1.7}
.cx-toolbar{position:sticky;top:0;z-index:30;display:flex;justify-content:space-between;align-items:center;gap:12px;padding:14px 18px;background:#111827;color:#fff;font-family:Arial,sans-serif}
.cx-toolbar-left{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.cx-toolbar strong{font-size:.95rem}
.cx-toolbar small{color:#cbd5e1}
.cx-toolbar-right{display:flex;gap:8px;flex-wrap:wrap}
.cx-btn{display:inline-flex;align-items:center;justify-content:center;border:1px solid rgba(255,255,255,.15);background:#fff;color:#111827;text-decoration:none;border-radius:999px;padding:9px 14px;font-size:.85rem;font-weight:700;cursor:pointer}
.cx-btn-secondary{background:transparent;color:#fff}
.cx-layout{max-width:920px;margin:26px auto;padding:0 18px 40px}
.cx-sheet{background:#fff;box-shadow:0 18px 45px rgba(15,23,42,.08);border-radius:18px;overflow:hidden}
.cx-cover{min-height:68vh;display:flex;align-items:center;justify-content:center;padding:60px 58px;border-bottom:1px solid #e5e7eb;background:linear-gradient(180deg,#ffffff 0%,#f8fafc 100%)}
.cx-cover-inner{max-width:640px;text-align:center}
.cx-kicker,.cx-section-label{font:700 .74rem/1.2 Arial,sans-serif;letter-spacing:.16em;text-transform:uppercase;color:#64748b;margin:0 0 14px}
.cx-cover h1{font-size:2.35rem;line-height:1.15;margin:0;color:#0f172a}
.cx-meta{margin:10px 0 0;font:400 .95rem/1.5 Arial,sans-serif;color:#64748b}
.cx-toc,.cx-chapter,.cx-blog-title{padding:46px 58px}
.cx-toc h2,.cx-blog-title h2,.cx-head h2{margin:0 0 10px;color:#0f172a}
.cx-toc ol{margin:18px 0 0;padding:0;list-style:none;counter-reset:item}
.cx-toc li{display:flex;gap:10px;padding:7px 0;border-bottom:1px solid #eef2f7;font:400 .96rem/1.5 Arial,sans-serif;color:#334155}
.cx-toc li::before{counter-increment:item;content:counter(item) ".";width:28px;color:#94a3b8;flex:0 0 auto}
.cx-toc-group{font-weight:700;color:#0f172a;padding-top:16px}
.cx-toc-group::before,.cx-toc-child::before{content:"";width:28px}
.cx-toc-child{padding-left:16px}
.cx-head{margin-bottom:26px;padding-bottom:16px;border-bottom:1px solid #e5e7eb}
.cx-path{margin:0;font:400 .92rem/1.5 Arial,sans-serif;color:#64748b}
.cx-body{font-size:1rem;color:#1f2937}
.cx-body h1,.cx-body h2,.cx-body h3,.cx-body h4{color:#0f172a;line-height:1.25;margin:1.25em 0 .45em}
.cx-body p{margin:0 0 1em}
.cx-body ul,.cx-body ol{margin:.2em 0 1em 1.4em}
.cx-body li{margin-bottom:.25em}
.cx-body blockquote{margin:1.2em 0;padding:.9em 1.15em;border-left:4px solid #94a3b8;background:#f8fafc;color:#334155}
.cx-body table{width:100%;border-collapse:collapse;margin:1em 0;font-size:.95rem}
.cx-body th,.cx-body td{border:1px solid #dbe3ea;padding:.55em .7em;text-align:left;vertical-align:top}
.cx-body th{background:#f8fafc}
.cx-body img{max-width:100%;height:auto;display:block;margin:1em auto;border-radius:8px}
.cx-body code{font-family:"Courier New",monospace;background:#f3f4f6;padding:.08em .35em;border-radius:4px;font-size:.92em}
.cx-body pre{background:#0f172a;color:#e5e7eb;padding:14px 16px;border-radius:10px;overflow:auto;font-size:.9rem}
.cx-body pre code{background:none;padding:0;color:inherit}
.cx-body hr{border:none;border-top:1px solid #e5e7eb;margin:1.4em 0}
.cx-body a{color:#1d4ed8}
.cx-custom-footer{padding:0 58px 44px;font:400 .88rem/1.6 Arial,sans-serif;color:#64748b;text-align:center}
@media print{
  html,body{background:#fff}
  .cx-toolbar{display:none!important}
  .cx-layout{max-width:none;margin:0;padding:0}
  .cx-sheet{box-shadow:none;border-radius:0}
  .cx-page-break-before{page-break-before:always;break-before:page}
  .cx-cover{min-height:auto;padding-top:4cm;padding-bottom:4cm}
  @page{size:A4 portrait;margin:18mm 16mm 18mm 16mm}
}
@media screen and (max-width:720px){
  .cx-cover,.cx-toc,.cx-chapter,.cx-blog-title,.cx-custom-footer{padding-left:22px;padding-right:22px}
  .cx-cover h1{font-size:1.8rem}
}
</style>
</head>
<body>
<div class="cx-toolbar">
  <div class="cx-toolbar-left">
    <strong>' . $e($courseTitle) . '</strong>
    <small>Utilise la boîte d’impression du navigateur pour enregistrer en PDF.</small>
  </div>
  <div class="cx-toolbar-right">
    <button type="button" class="cx-btn" onclick="window.print()">Imprimer / PDF</button>
    <a class="cx-btn cx-btn-secondary" href="javascript:history.back()">Retour</a>
  </div>
</div>
<div class="cx-layout">
  <div class="cx-sheet">' . $doc . '</div>
</div>
<script>
window.addEventListener("load", function(){
    setTimeout(function(){ try{ window.print(); } catch(e){} }, 350);
});
</script>
</body>
</html>';
    }

    private function buildEpub(string $title, array $pages, array $posts, string $courseId, array $config): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'zwii_epub_');
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::OVERWRITE);

        $zip->addFromString('mimetype', 'application/epub+zip');
        $zip->setCompressionName('mimetype', ZipArchive::CM_STORE);
        $zip->addFromString(
            'META-INF/container.xml',
            '<?xml version="1.0" encoding="UTF-8"?>'
            . '<container version="1.0" xmlns="urn:oasis:names:tc:opendocument:xmlns:container">'
            . '<rootfiles><rootfile full-path="OEBPS/content.opf" media-type="application/oebps-package+xml"/></rootfiles>'
            . '</container>'
        );

        $chapters = [];
        $assetRegistry = [];
        $chapterId = 0;

        $chapterId++;
        $coverBody = '<h1>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h1>';
        if ($config['includeMetadata']) {
            $coverBody .= '<p class="meta">Exporté le ' . date('d/m/Y à H:i') . '</p>';
            $coverBody .= '<p class="meta">' . count($pages) . ' page(s) · ' . count($posts) . ' article(s)</p>';
        }
        $zip->addFromString('OEBPS/ch' . $chapterId . '.xhtml', $this->epubXhtml('Couverture', $coverBody));
        $chapters[] = ['id' => 'ch' . $chapterId, 'title' => 'Couverture', 'file' => 'ch' . $chapterId . '.xhtml'];

        foreach ($pages as $page) {
            $chapterId++;
            $body = '<h1>' . htmlspecialchars($page['title'], ENT_QUOTES, 'UTF-8') . '</h1>';
            if ($config['includeMetadata'] && !empty($page['path']) && $page['path'] !== $page['title']) {
                $body .= '<p class="meta">' . htmlspecialchars($page['path'], ENT_QUOTES, 'UTF-8') . '</p>';
            }
            $body .= $this->prepareHtmlForEpub($this->getPage($page['id'], $courseId), $zip, $assetRegistry);
            $filename = 'ch' . $chapterId . '.xhtml';
            $zip->addFromString('OEBPS/' . $filename, $this->epubXhtml($page['title'], $body));
            $chapters[] = ['id' => 'ch' . $chapterId, 'title' => $page['path'] ?: $page['title'], 'file' => $filename];
        }

        $currentBlog = null;
        foreach ($posts as $post) {
            if ($currentBlog !== $post['blogId']) {
                $currentBlog = $post['blogId'];
                $chapterId++;
                $filename = 'ch' . $chapterId . '.xhtml';
                $body = '<h1>Blog — ' . htmlspecialchars($post['blogTitle'], ENT_QUOTES, 'UTF-8') . '</h1>';
                $zip->addFromString('OEBPS/' . $filename, $this->epubXhtml('Blog — ' . $post['blogTitle'], $body));
                $chapters[] = ['id' => 'ch' . $chapterId, 'title' => 'Blog — ' . $post['blogTitle'], 'file' => $filename];
            }

            $chapterId++;
            $body = '<h1>' . htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') . '</h1>';
            if ($config['includeMetadata']) {
                $meta = $post['blogTitle'];
                if (!empty($post['publishedOn'])) {
                    $meta = date('d/m/Y', $post['publishedOn']) . ' — ' . $meta;
                }
                $body .= '<p class="meta">' . htmlspecialchars($meta, ENT_QUOTES, 'UTF-8') . '</p>';
            }
            $body .= $this->prepareHtmlForEpub($post['content'], $zip, $assetRegistry);
            $filename = 'ch' . $chapterId . '.xhtml';
            $zip->addFromString('OEBPS/' . $filename, $this->epubXhtml($post['title'], $body));
            $chapters[] = ['id' => 'ch' . $chapterId, 'title' => $post['title'], 'file' => $filename];
        }

        $uuid = sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000, mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );

        $zip->addFromString('OEBPS/style.css', $this->epubCss());
        $zip->addFromString('OEBPS/content.opf', $this->epubOpf($title, $uuid, $chapters, $assetRegistry));
        $zip->addFromString('OEBPS/toc.ncx', $this->epubNcx($title, $uuid, $chapters));
        $zip->close();

        $data = file_get_contents($tmp);
        @unlink($tmp);
        return $data === false ? '' : $data;
    }

    private function epubXhtml(string $title, string $body): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.1//EN" "http://www.w3.org/TR/xhtml11/DTD/xhtml11.dtd">'
            . '<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="fr">'
            . '<head>'
            . '<meta http-equiv="Content-Type" content="application/xhtml+xml; charset=utf-8"/>'
            . '<title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</title>'
            . '<link rel="stylesheet" type="text/css" href="style.css"/>'
            . '</head>'
            . '<body>' . $body . '</body>'
            . '</html>';
    }

    private function epubOpf(string $title, string $uuid, array $chapters, array $assets): string
    {
        $items = '<item id="ncx" href="toc.ncx" media-type="application/x-dtbncx+xml"/>'
               . '<item id="css" href="style.css" media-type="text/css"/>';
        $spine = '';

        foreach ($chapters as $chapter) {
            $items .= '<item id="' . $chapter['id'] . '" href="' . $chapter['file'] . '" media-type="application/xhtml+xml"/>';
            $spine .= '<itemref idref="' . $chapter['id'] . '"/>';
        }
        foreach ($assets as $asset) {
            $items .= '<item id="' . $asset['id'] . '" href="' . $asset['href'] . '" media-type="' . $asset['mediaType'] . '"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<package xmlns="http://www.idpf.org/2007/opf" version="2.0" unique-identifier="bookid">'
            . '<metadata xmlns:dc="http://purl.org/dc/elements/1.1/">'
            . '<dc:identifier id="bookid">urn:uuid:' . $uuid . '</dc:identifier>'
            . '<dc:title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</dc:title>'
            . '<dc:language>fr</dc:language>'
            . '<dc:date>' . date('Y-m-d') . '</dc:date>'
            . '</metadata>'
            . '<manifest>' . $items . '</manifest>'
            . '<spine toc="ncx">' . $spine . '</spine>'
            . '</package>';
    }

    private function epubNcx(string $title, string $uuid, array $chapters): string
    {
        $nav = '';
        foreach ($chapters as $i => $chapter) {
            $nav .= '<navPoint id="' . $chapter['id'] . '" playOrder="' . ($i + 1) . '">'
                 . '<navLabel><text>' . htmlspecialchars($chapter['title'], ENT_QUOTES, 'UTF-8') . '</text></navLabel>'
                 . '<content src="' . $chapter['file'] . '"/>'
                 . '</navPoint>';
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<!DOCTYPE ncx PUBLIC "-//NISO//DTD ncx 2005-1//EN" "http://www.daisy.org/z3986/2005/ncx-2005-1.dtd">'
            . '<ncx xmlns="http://www.daisy.org/z3986/2005/ncx/" version="2005-1">'
            . '<head><meta name="dtb:uid" content="urn:uuid:' . $uuid . '"/></head>'
            . '<docTitle><text>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</text></docTitle>'
            . '<navMap>' . $nav . '</navMap>'
            . '</ncx>';
    }

    private function epubCss(): string
    {
        return 'body{font-family:Georgia,serif;font-size:1em;line-height:1.7;color:#222;margin:1.4em 1.8em;}'
            . 'h1{font-size:1.8em;line-height:1.25;color:#111827;margin:0 0 .7em;padding-bottom:.25em;border-bottom:1px solid #dbe3ea;}'
            . 'h2{font-size:1.35em;line-height:1.3;color:#111827;margin:1.2em 0 .5em;}'
            . 'h3{font-size:1.15em;line-height:1.35;color:#1f2937;margin:1em 0 .45em;}'
            . 'p{margin:0 0 .9em;}'
            . '.meta{font-style:italic;color:#64748b;font-size:.92em;}'
            . 'blockquote{margin:1em 0;padding:.8em 1em;border-left:4px solid #94a3b8;background:#f8fafc;color:#334155;}'
            . 'ul,ol{margin:.2em 0 1em 1.3em;}'
            . 'table{width:100%;border-collapse:collapse;margin:1em 0;font-size:.95em;}'
            . 'th,td{border:1px solid #d1d5db;padding:.4em .55em;text-align:left;vertical-align:top;}'
            . 'th{background:#f8fafc;}'
            . 'pre{background:#f3f4f6;border:1px solid #e5e7eb;padding:.8em;white-space:pre-wrap;}'
            . 'code{font-family:"Courier New",monospace;background:#f3f4f6;padding:.06em .25em;}'
            . 'pre code{background:none;padding:0;}'
            . 'img{max-width:100%;height:auto;display:block;margin:1em auto;}'
            . 'a{color:#1d4ed8;text-decoration:underline;}';
    }

    private function prepareHtmlForEpub(string $html, ZipArchive $zip, array &$assetRegistry): string
    {
        $html = $this->sanitizeHtmlFragment($html);
        $html = preg_replace_callback(
            '/<img([^>]*?)\ssrc=["\']([^"\']+)["\']([^>]*?)\/?>(?!<\/img>)/i',
            function ($matches) use ($zip, &$assetRegistry) {
                $resolved = $this->registerEpubAsset($matches[2], $zip, $assetRegistry);
                $src = $resolved !== null ? $resolved : htmlspecialchars($matches[2], ENT_QUOTES, 'UTF-8');
                return '<img' . $matches[1] . ' src="' . $src . '"' . $matches[3] . '/>';
            },
            $html
        );
        $html = preg_replace('/<(br|hr|img|meta|link)([^>]*?)(?<!\/)\s*>/i', '<$1$2/>', $html);
        $html = preg_replace('/&(?![a-zA-Z]{2,8};|#\d+;|#x[0-9a-fA-F]+;)/', '&amp;', $html);
        return $html;
    }

    private function registerEpubAsset(string $src, ZipArchive $zip, array &$assetRegistry): ?string
    {
        $filePath = $this->resolveLocalAssetPath($src);
        if ($filePath === null || !is_file($filePath)) {
            return null;
        }

        $hash = md5($filePath);
        if (isset($assetRegistry[$hash])) {
            return $assetRegistry[$hash]['href'];
        }

        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mediaMap = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'gif'  => 'image/gif',
            'webp' => 'image/webp',
            'svg'  => 'image/svg+xml',
        ];
        if (!isset($mediaMap[$extension])) {
            return null;
        }

        $assetName = 'assets/' . $hash . '.' . $extension;
        $zip->addFile($filePath, 'OEBPS/' . $assetName);
        $assetRegistry[$hash] = [
            'id'        => 'asset_' . $hash,
            'href'      => $assetName,
            'mediaType' => $mediaMap[$extension],
        ];
        return $assetName;
    }

    private function resolveLocalAssetPath(string $src): ?string
    {
        $src = trim($src);
        if ($src === '' || stripos($src, 'data:') === 0) {
            return null;
        }

        $urlPath = parse_url($src, PHP_URL_PATH);
        if ($urlPath === null || $urlPath === false) {
            $urlPath = $src;
        }

        if (preg_match('#^https?://#i', $src)) {
            $host = parse_url($src, PHP_URL_HOST);
            if (!empty($_SERVER['HTTP_HOST']) && $host !== $_SERVER['HTTP_HOST']) {
                return null;
            }
        }

        $root = rtrim($this->siteRootPath(), DIRECTORY_SEPARATOR);
        $path = ltrim((string) $urlPath, '/');
        $candidate = $root . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        if (is_file($candidate)) {
            return $candidate;
        }

        return null;
    }

    private function siteRootPath(): string
    {
        return dirname(dirname(__DIR__));
    }

    private function makeHtmlUrlsAbsolute(string $html, string $baseUrl): string
    {
        return preg_replace_callback('/\b(src|href)=(["\'])([^"\']+)\2/i', function ($matches) use ($baseUrl) {
            $attr  = $matches[1];
            $quote = $matches[2];
            $url   = $matches[3];
            if (preg_match('#^(https?:)?//#i', $url) || stripos($url, 'data:') === 0 || stripos($url, 'mailto:') === 0 || stripos($url, 'tel:') === 0 || strpos($url, '#') === 0) {
                return $matches[0];
            }
            $absolute = $baseUrl . '/' . ltrim($url, '/');
            return $attr . '=' . $quote . htmlspecialchars($absolute, ENT_QUOTES, 'UTF-8') . $quote;
        }, $html);
    }

    private function normalizeText($value): string
    {
        $value = (string) $value;
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = preg_replace('/\x{00A0}/u', ' ', $value) ?? $value;
        return trim($value);
    }

    private function sanitizeHtmlFragment(string $html): string
    {
        $html = preg_replace('/<(script|style|iframe|object|embed)[^>]*>.*?<\/\1>/is', '', $html);
        $html = preg_replace('/\s(on\w+)=("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
        return $html;
    }

    private function htmlToMarkdown(string $html): string
    {
        $html = preg_replace('/<(script|style|iframe)[^>]*>.*?<\/\1>/is', '', $html);
        $md   = $html;
        for ($i = 6; $i >= 1; $i--) {
            $hashes = str_repeat('#', $i);
            $md = preg_replace('/<h' . $i . '[^>]*>(.*?)<\/h' . $i . '>/is', "\n\n" . $hashes . ' $1' . "\n\n", $md);
        }
        $md = preg_replace('/<(strong|b)[^>]*>(.*?)<\/\1>/is', '**$2**', $md);
        $md = preg_replace('/<(em|i)[^>]*>(.*?)<\/\1>/is', '*$2*', $md);
        $md = preg_replace('/<a[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/is', '[$2]($1)', $md);
        $md = preg_replace('/<img[^>]*alt=["\']([^"\']*)["\'][^>]*src=["\']([^"\']+)["\'][^>]*\/?>(?!<\/img>)/is', '![$1]($2)', $md);
        $md = preg_replace('/<img[^>]*src=["\']([^"\']+)["\'][^>]*\/?>(?!<\/img>)/is', '![]($1)', $md);
        $md = preg_replace_callback('/<blockquote[^>]*>(.*?)<\/blockquote>/is', function ($matches) {
            return "\n\n" . preg_replace('/^/m', '> ', trim(strip_tags($matches[1]))) . "\n\n";
        }, $md);
        $md = preg_replace('/<pre[^>]*><code[^>]*>(.*?)<\/code><\/pre>/is', "\n\n```\n$1\n```\n\n", $md);
        $md = preg_replace('/<code[^>]*>(.*?)<\/code>/is', '`$1`', $md);
        $md = preg_replace('/<li[^>]*>(.*?)<\/li>/is', "\n- $1", $md);
        $md = preg_replace('/<\/?(ul|ol)[^>]*>/is', "\n", $md);
        $md = preg_replace('/<p[^>]*>(.*?)<\/p>/is', "$1\n\n", $md);
        $md = preg_replace('/<br\s*\/?>/i', "\n", $md);
        $md = preg_replace('/<hr\s*\/?>/i', "\n\n---\n\n", $md);
        $md = preg_replace('/<[^>]+>/', '', $md);
        $md = html_entity_decode($md, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $md = preg_replace("/\n{3,}/", "\n\n", $md);
        return trim($md);
    }

    private function safeFilename(string $name): string
    {
        if (function_exists('transliterator_transliterate')) {
            $name = transliterator_transliterate('Any-Latin; Latin-ASCII', $name) ?? $name;
        }
        $name = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $name);
        $name = preg_replace('/_+/', '_', trim((string) $name, '_'));
        return $name ?: 'export';
    }
}
