const path = require('path');

module.exports = (Encore) => {
    Encore.addEntry('ibexa-admin-ui-masilia-seo-react-js', [
        path.resolve(__dirname, '../public/admin/seo/index.tsx'),
    ]);

    Encore.addEntry('ibexa-admin-ui-masilia-seo-react-css', [
        path.resolve(__dirname, '../public/admin/seo/seo.scss'),
    ]);
};
