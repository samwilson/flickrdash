import Encore from '@symfony/webpack-encore';
import CopyWebpackPlugin from 'copy-webpack-plugin';

Encore

    // Directory where compiled assets will be stored.
    .setOutputPath( './public/assets/' )

    // Public URL path used by the web server to access the output path.
    // This is the prefix used in manifest.json.
    .setPublicPath( '/assets' )
    .setManifestKeyPrefix( 'assets/' )

    // Set up global variables.
    .autoProvideVariables( {
        OO: 'oojs',
        jQuery: 'jquery',
        $: 'jquery'
    } )

    // Copy i18n files for use by jquery.i18n.
    .addPlugin( new CopyWebpackPlugin( {
        patterns: [
            { from: './node_modules/jquery.uls/i18n/', to: 'i18n/jquery.uls/' },
            { from: './i18n/', to: 'i18n/app/' }
        ]
    } ) )

    // OOUI's *.cur cursor image files.
    .addRule( {
        test: /\.cur$/,
        type: 'asset/resource',
        generator: { filename: 'images/[name].[hash:8][ext]' }
    } )

    /*
     * ENTRY CONFIG
     *
     */
    .addEntry( 'app', [
        // JQuery.
        './node_modules/jquery/dist/jquery.js',

        // OOJS.
        './node_modules/oojs/dist/oojs.js',

        // OOJS-UI.
        './node_modules/oojs-ui/dist/oojs-ui.js',
        './node_modules/oojs-ui/dist/oojs-ui-wikimediaui.js',
        './node_modules/oojs-ui/dist/oojs-ui-widgets-wikimediaui.css',
        './node_modules/oojs-ui/dist/oojs-ui-core-wikimediaui.css',
        './node_modules/oojs-ui/dist/oojs-ui-wikimediaui-icons-interactions.css',
        './node_modules/oojs-ui/dist/oojs-ui-wikimediaui-icons-movement.css',
        './node_modules/oojs-ui/dist/oojs-ui-wikimediaui-icons-wikimedia.css',

        // jQuery i18n.
        './node_modules/@wikimedia/jquery.i18n/src/jquery.i18n.js',
        './node_modules/@wikimedia/jquery.i18n/src/jquery.i18n.messagestore.js',
        './node_modules/@wikimedia/jquery.i18n/src/jquery.i18n.fallbacks.js',
        './node_modules/@wikimedia/jquery.i18n/src/jquery.i18n.parser.js',
        './node_modules/@wikimedia/jquery.i18n/src/jquery.i18n.emitter.js',
        './node_modules/@wikimedia/jquery.i18n/src/jquery.i18n.language.js',
        './node_modules/@wikimedia/jquery.i18n/src/languages/he.js',
        './node_modules/@wikimedia/jquery.i18n/src/languages/fi.js',
        './node_modules/@wikimedia/jquery.i18n/src/languages/ml.js',

        // Universal Language Selector.
        './node_modules/jquery.uls/src/jquery.uls.data.js',
        './node_modules/jquery.uls/src/jquery.uls.data.utils.js',
        './node_modules/jquery.uls/src/jquery.uls.lcd.js',
        './node_modules/jquery.uls/src/jquery.uls.languagefilter.js',
        './node_modules/jquery.uls/src/jquery.uls.core.js',
        './node_modules/jquery.uls/css/jquery.uls.css',
        './node_modules/jquery.uls/css/jquery.uls.grid.css',
        './node_modules/jquery.uls/css/jquery.uls.lcd.css',

        // Leaflet.
        './node_modules/leaflet/dist/leaflet.js',
        './node_modules/leaflet/dist/leaflet.css',

        // This app.
        './assets/app.js',
        './assets/app.less'
    ] )

    // Other options.
    .enableLessLoader()
    .cleanupOutputBeforeBuild()
    .disableSingleRuntimeChunk()
    .enableSourceMaps( !Encore.isProduction() )
    .enableVersioning( Encore.isProduction() );

export default await Encore.getWebpackConfig();
