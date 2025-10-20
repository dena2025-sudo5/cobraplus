import './bootstrap';
import '../css/app.css';

import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { Ziggy } from './ziggy.js';
import { VueReCaptcha } from 'vue-recaptcha-v3';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue, {
                ...Ziggy,
                // Define URL dinâmica conforme ambiente atual
                url: (() => {
                    const { protocol, host, pathname } = window.location;
                    const basePath = pathname.startsWith('/cobraplus/public') ? '/cobraplus/public' : '';
                    return `${protocol}//${host}${basePath}`;
                })()
            });
            
        // Configurar reCAPTCHA v3 se habilitado e versão for v3
        const recaptchaConfig = props.initialPage.props.recaptcha;
        if (recaptchaConfig?.enabled && recaptchaConfig?.site_key && recaptchaConfig?.version === 'v3') {
            try {
                app.use(VueReCaptcha, { 
                    siteKey: recaptchaConfig.site_key,
                    loaderOptions: {
                        useRecaptchaNet: false,
                        autoHideBadge: false,
                        render: 'explicit'
                    }
                });
            } catch (error) {
                console.error('Erro ao inicializar VueReCaptcha v3:', error);
            }
        }
        
        // Para reCAPTCHA v2, o componente ReCaptchaV2.vue carrega o script automaticamente
        
        return app.mount(el);
    },
    progress: {
        delay: 250,
        color: '#10b981',
        includeCSS: true,
        showSpinner: false,
    },
});

router.on('start', () => {
    const openDialogs = document.querySelectorAll('dialog[open]');
    openDialogs.forEach(dialog => {
        dialog.close();
    });
    document.body.style.overflow = null;
});
