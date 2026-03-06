<?php
$config   = array_merge(coursexport::$defaultConfig, $this->getData(['module', $this->getUrl(0), 'config']) ?? []);
$pages    = coursexport::$coursePages;
$blogs    = coursexport::$blogs;
$formUrl  = helper::baseUrl() . $this->getUrl(0);
$pageCount = count($pages);
$postCount = 0;
foreach ($blogs as $blog) {
    $postCount += count($blog['posts'] ?? []);
}
$hasAny = $pageCount > 0 || $postCount > 0;
?>

<div class="cxWrap">
<?php if (!$hasAny): ?>
    <p class="cxEmpty"><?php echo helper::translate('Cet espace ne contient pas encore de contenu exportable.'); ?></p>
<?php else: ?>
<form id="cxForm" method="post">
    <div class="cxHero">
        <div>
            <p class="cxEyebrow"><?php echo helper::translate('Export pédagogique'); ?></p>
            <h3><?php echo helper::translate('Composez votre export'); ?></h3>
            <p class="cxLead"><?php echo helper::translate('Sélectionnez les pages du cours, un blog complet ou seulement certains articles, puis choisissez le format final.'); ?></p>
        </div>
        <div class="cxStats">
            <span><strong><?php echo $pageCount; ?></strong> <?php echo helper::translate('page(s)'); ?></span>
            <span><strong><?php echo $postCount; ?></strong> <?php echo helper::translate('article(s)'); ?></span>
        </div>
    </div>

    <div class="cxTopBar">
        <div class="cxTopLeft">
            <button type="button" class="cxSelBtn" id="cxSelAll"><?php echo helper::translate('Tout sélectionner'); ?></button>
            <button type="button" class="cxSelBtn" id="cxSelNone"><?php echo helper::translate('Tout désélectionner'); ?></button>
            <span class="cxCount" id="cxCount"></span>
        </div>
        <div class="cxTopRight">
            <?php if (!empty($config['allowPDF'])): ?>
            <button type="submit" formaction="<?php echo $formUrl; ?>/exportpdf" class="cxBtn cxBtnPdf" id="cxBtnPdf" disabled>
                <?php echo template::ico('download'); ?> PDF
            </button>
            <?php endif; ?>
            <?php if (!empty($config['allowMD'])): ?>
            <button type="submit" formaction="<?php echo $formUrl; ?>/exportmd" class="cxBtn cxBtnMd" id="cxBtnMd" disabled>
                <?php echo template::ico('download'); ?> Markdown
            </button>
            <?php endif; ?>
            <?php if (!empty($config['allowEPUB'])): ?>
            <button type="submit" formaction="<?php echo $formUrl; ?>/exportepub" class="cxBtn cxBtnEpub" id="cxBtnEpub" disabled>
                <?php echo template::ico('download'); ?> EPUB
            </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($pages)): ?>
    <section class="cxSection">
        <div class="cxSectionHead">
            <span class="cxSectionLabel"><?php echo helper::translate('Pages du cours'); ?> <em class="cxBadge"><?php echo count($pages); ?></em></span>
            <button type="button" class="cxGroupBtn" data-target="pages"><?php echo helper::translate('Inverser'); ?></button>
        </div>
        <div class="cxRows" data-group="pages">
            <?php foreach ($pages as $page): ?>
            <label class="cxRow" for="cxP<?php echo htmlspecialchars($page['id']); ?>">
                <input type="checkbox" class="cxCb" id="cxP<?php echo htmlspecialchars($page['id']); ?>" name="cxPages[]" value="<?php echo htmlspecialchars($page['id']); ?>" checked>
                <span class="cxCheck"></span>
                <span class="cxRowMain">
                    <span class="cxRowTitle"><?php echo htmlspecialchars($page['title']); ?></span>
                    <?php if (!empty($page['path']) && $page['path'] !== $page['title']): ?>
                    <span class="cxRowMeta"><?php echo htmlspecialchars($page['path']); ?></span>
                    <?php endif; ?>
                </span>
            </label>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if (!empty($blogs)): ?>
    <section class="cxSection">
        <div class="cxSectionHead">
            <span class="cxSectionLabel"><?php echo helper::translate('Blogs de l’espace'); ?> <em class="cxBadge"><?php echo $postCount; ?></em></span>
        </div>
        <div class="cxBlogList">
            <?php foreach ($blogs as $blog): $blogPosts = $blog['posts'] ?? []; ?>
            <article class="cxBlogCard">
                <div class="cxBlogHead">
                    <label class="cxBlogToggle">
                        <input type="checkbox" class="cxBlogMaster" data-blog="<?php echo htmlspecialchars($blog['id']); ?>" <?php echo !empty($blogPosts) ? 'checked' : ''; ?>>
                        <span class="cxCheck"></span>
                        <span>
                            <strong><?php echo htmlspecialchars($blog['title']); ?></strong>
                            <small><?php echo count($blogPosts); ?> <?php echo helper::translate('article(s)'); ?></small>
                        </span>
                    </label>
                    <button type="button" class="cxGroupBtn" data-target="blog-<?php echo htmlspecialchars($blog['id']); ?>"><?php echo helper::translate('Inverser'); ?></button>
                </div>
                <?php if (!empty($blogPosts)): ?>
                <div class="cxRows" data-group="blog-<?php echo htmlspecialchars($blog['id']); ?>">
                    <?php foreach ($blogPosts as $post):
                        $safeId = htmlspecialchars(str_replace([':', '.'], '_', $post['id']));
                    ?>
                    <label class="cxRow" for="cxB<?php echo $safeId; ?>">
                        <input type="checkbox" class="cxCb cxPostCb" data-blog="<?php echo htmlspecialchars($blog['id']); ?>" id="cxB<?php echo $safeId; ?>" name="cxPosts[]" value="<?php echo htmlspecialchars($post['id']); ?>" checked>
                        <span class="cxCheck"></span>
                        <span class="cxRowMain">
                            <span class="cxRowTitle"><?php echo htmlspecialchars($post['title']); ?></span>
                            <span class="cxRowMeta">
                                <?php if (!empty($post['publishedOn'])): ?><?php echo date('d/m/Y', $post['publishedOn']); ?> — <?php endif; ?><?php echo htmlspecialchars($post['blogTitle']); ?>
                            </span>
                        </span>
                    </label>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="cxBlogEmpty"><?php echo helper::translate('Aucun article publié dans ce blog.'); ?></p>
                <?php endif; ?>
            </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <div class="cxHelp">
        <?php if (!empty($config['allowPDF'])): ?>
        <div class="cxHelpItem"><span class="cxHelpDot cxPdf"></span><span><b>PDF</b> — <?php echo helper::translate('ouvre une vue prête à imprimer ou à enregistrer en PDF.'); ?></span></div>
        <?php endif; ?>
        <?php if (!empty($config['allowMD'])): ?>
        <div class="cxHelpItem"><span class="cxHelpDot cxMd"></span><span><b>Markdown</b> — <?php echo helper::translate('récupère le texte dans un format léger et facilement rééditable.'); ?></span></div>
        <?php endif; ?>
        <?php if (!empty($config['allowEPUB'])): ?>
        <div class="cxHelpItem"><span class="cxHelpDot cxEpub"></span><span><b>EPUB</b> — <?php echo helper::translate('fabrique un livre numérique avec table des matières.'); ?></span></div>
        <?php endif; ?>
    </div>
</form>
<?php endif; ?>
</div>

<div class="moduleVersion"><?php echo helper::translate('Version'); ?> <?php echo coursexport::VERSION; ?></div>

<script>
(function(){
    var form = document.getElementById('cxForm');
    if (!form) return;
    var count = document.getElementById('cxCount');

    function refreshRows() {
        form.querySelectorAll('.cxRow').forEach(function(row){
            var cb = row.querySelector('.cxCb');
            if (!cb) return;
            row.classList.toggle('cxChecked', cb.checked);
        });
    }

    function syncBlogMasters() {
        form.querySelectorAll('.cxBlogMaster').forEach(function(master){
            var blogId = master.getAttribute('data-blog');
            var children = form.querySelectorAll('.cxPostCb[data-blog="' + blogId + '"]');
            if (!children.length) {
                master.checked = false;
                master.indeterminate = false;
                return;
            }
            var checked = Array.prototype.filter.call(children, function(cb){ return cb.checked; }).length;
            master.checked = checked === children.length;
            master.indeterminate = checked > 0 && checked < children.length;
        });
    }

    function refreshButtons() {
        var checked = form.querySelectorAll('.cxCb:checked').length;
        ['cxBtnPdf','cxBtnMd','cxBtnEpub'].forEach(function(id){
            var btn = document.getElementById(id);
            if (btn) btn.disabled = checked === 0;
        });
        count.textContent = checked ? checked + ' élément' + (checked > 1 ? 's' : '') + ' sélectionné' + (checked > 1 ? 's' : '') : '';
    }

    function refreshAll() {
        refreshRows();
        syncBlogMasters();
        refreshButtons();
    }

    document.getElementById('cxSelAll')?.addEventListener('click', function(){
        form.querySelectorAll('.cxCb').forEach(function(cb){ cb.checked = true; });
        refreshAll();
    });

    document.getElementById('cxSelNone')?.addEventListener('click', function(){
        form.querySelectorAll('.cxCb').forEach(function(cb){ cb.checked = false; });
        refreshAll();
    });

    form.querySelectorAll('.cxGroupBtn').forEach(function(btn){
        btn.addEventListener('click', function(){
            var group = form.querySelector('[data-group="' + this.getAttribute('data-target') + '"]');
            if (!group) return;
            group.querySelectorAll('.cxCb').forEach(function(cb){ cb.checked = !cb.checked; });
            refreshAll();
        });
    });

    form.querySelectorAll('.cxBlogMaster').forEach(function(master){
        master.addEventListener('change', function(){
            var blogId = this.getAttribute('data-blog');
            form.querySelectorAll('.cxPostCb[data-blog="' + blogId + '"]').forEach(function(cb){ cb.checked = master.checked; });
            refreshAll();
        });
    });

    form.addEventListener('change', refreshAll);
    refreshAll();
})();
</script>
