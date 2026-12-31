// The preview is independent of the development database and has no test administrator.
const config = require('./playwright.config.cjs');
module.exports = {
    ...config,
    use: { ...config.use, baseURL: 'http://localhost:8098' },
    timeout: 90000,
    outputDir: '.local/browser-preview',
    testMatch: /\/(brand|checkout-layout|cookie-defaults|faq-copy|final-copy|gifts|harvest-seo|header|imprint-footer|keyboard-text|languages|notices|seo-languages|site|ui-refinements|visits)\.spec\.cjs$/,
    grepInvert: /Native content remains valid|Future Sammeltag is visible|Initial wallet selection/,
};
