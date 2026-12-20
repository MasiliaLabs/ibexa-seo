const path = require('path');

// The picker of the image metas (og:image, twitter:image) in the content edit form: the same two entries the field types of Ibexa use.
module.exports = (ibexaConfig, ibexaConfigManager) => {
    ibexaConfigManager.add({
        ibexaConfig,
        entryName: 'ibexa-admin-ui-content-edit-parts-js',
        newItems: [path.resolve(__dirname, '../public/admin/image-meta/index.ts')],
    });

    ibexaConfigManager.add({
        ibexaConfig,
        entryName: 'ibexa-admin-ui-content-edit-parts-css',
        newItems: [path.resolve(__dirname, '../public/admin/image-meta/image-meta.scss')],
    });
};
