<?php
$savedConfig     = $this->getData(['module', $this->getUrl(0), 'config']);
$savedConfig     = is_array($savedConfig) ? $savedConfig : [];
$config          = array_merge(coursexport::$defaultConfig, $savedConfig);
$allowPDF        = (bool) ($config['allowPDF'] ?? true);
$allowMD         = (bool) ($config['allowMD'] ?? true);
$allowEPUB       = (bool) ($config['allowEPUB'] ?? true);
$includeBlog     = (bool) ($config['includeBlog'] ?? true);
$includeMetadata = (bool) ($config['includeMetadata'] ?? true);
$customFooter    = (string) ($config['customFooter'] ?? '');
?>

<?php echo template::formOpen('coursexportConfig'); ?>
<div class="row">
    <div class="col1">
        <?php echo template::button('coursexportConfigBack', [
            'class' => 'buttonGrey',
            'href'  => helper::baseUrl() . 'page/edit/' . $this->getUrl(0) . '/' . self::$siteContent,
            'value' => template::ico('left'),
        ]); ?>
    </div>
    <div class="col2 offset9">
        <?php echo template::submit('coursexportConfigSave'); ?>
    </div>
</div>

<div class="row">
    <div class="col12">
        <div class="block">
            <h4><?php echo helper::translate('Formats activés'); ?></h4>
            <div class="row">
                <div class="col4">
                    <?php echo template::checkbox('coursexportConfigAllowPDF', true, helper::translate('PDF'), [
                        'checked' => $allowPDF,
                        'help'    => helper::translate('Génère une vue imprimable optimisée. L’utilisateur enregistre ensuite en PDF via son navigateur.'),
                    ]); ?>
                </div>
                <div class="col4">
                    <?php echo template::checkbox('coursexportConfigAllowMD', true, helper::translate('Markdown (.md)'), [
                        'checked' => $allowMD,
                        'help'    => helper::translate('Idéal pour reprendre le contenu dans Obsidian, VS Code ou un autre éditeur.'),
                    ]); ?>
                </div>
                <div class="col4">
                    <?php echo template::checkbox('coursexportConfigAllowEPUB', true, helper::translate('EPUB (.epub)'), [
                        'checked' => $allowEPUB,
                        'help'    => helper::translate('Livre numérique avec table des matières et images locales embarquées quand elles sont disponibles.'),
                    ]); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col12">
        <div class="block">
            <h4><?php echo helper::translate('Contenu exporté'); ?></h4>
            <div class="row">
                <div class="col4">
                    <?php echo template::checkbox('coursexportConfigIncludeBlog', true, helper::translate('Inclure les blogs'), [
                        'checked' => $includeBlog,
                        'help'    => helper::translate('Affiche les blogs de l’espace avec export complet ou partiel, article par article.'),
                    ]); ?>
                </div>
                <div class="col4">
                    <?php echo template::checkbox('coursexportConfigIncludeMetadata', true, helper::translate('Inclure les métadonnées'), [
                        'checked' => $includeMetadata,
                        'help'    => helper::translate('Ajoute la date d’export, les chemins de pages et les informations de blog.'),
                    ]); ?>
                </div>
            </div>
            <div class="row">
                <div class="col8">
                    <?php echo template::textarea('coursexportConfigCustomFooter', [
                        'label' => helper::translate('Note finale'),
                        'value' => $customFooter,
                        'help'  => helper::translate('Texte libre ajouté à la fin des exports. Pratique pour une mention pédagogique, une licence ou un rappel.'),
                    ]); ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php echo template::formClose(); ?>

<div class="moduleVersion">
    <?php echo helper::translate('Version'); ?> <?php echo coursexport::VERSION; ?>
</div>
