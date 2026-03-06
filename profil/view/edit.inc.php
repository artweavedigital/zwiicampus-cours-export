<div class="row">
    <div class="col12">
        <div class="block">
            <h4><?php echo sprintf('%s %s', helper::translate('Permissions'), helper::translate('Exporteur de cours')); ?></h4>
            <div class="row">
                <div class="col4">
                    <?php echo template::checkbox('profilEditCoursexportConfig', true, helper::translate('Configurer le module'), [
                        'checked' => $this->getData(['profil', $this->getUrl(2), $this->getUrl(3), 'coursexport', 'config'])
                    ]); ?>
                </div>
            </div>
        </div>
    </div>
</div>
