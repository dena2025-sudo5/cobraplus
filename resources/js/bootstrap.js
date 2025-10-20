import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// Configurar axios para Sanctum - enviar cookies automaticamente
window.axios.defaults.withCredentials = true;

// Configurar Axios para ler o token CSRF diretamente do cookie XSRF-TOKEN
// Isso resolve o problema de token desatualizado após login/regeneração de sessão
window.axios.defaults.xsrfCookieName = 'XSRF-TOKEN';
window.axios.defaults.xsrfHeaderName = 'X-XSRF-TOKEN';

// Definir baseURL dinâmico conforme ambiente atual
(() => {
    const { protocol, host, pathname } = window.location;
    const isReplit = host.includes('.replit.dev');
    const isHttps = protocol === 'https:';
    const basePath = pathname.startsWith('/cobraplus/public') ? '/cobraplus/public' : '';
    if (isReplit || isHttps) {
        window.axios.defaults.baseURL = `${protocol}//${host}${basePath}`.replace('http://', 'https://');
    } else {
        window.axios.defaults.baseURL = `${protocol}//${host}${basePath}`;
    }
})();

// Corrigir URL do Ziggy para evitar problemas de CORS e basePath incorreto
if (typeof window !== 'undefined' && typeof window.Ziggy !== 'undefined') {
    // Alinhar com a baseURL calculada acima (inclui basePath quando necessário)
    window.Ziggy.url = window.axios.defaults.baseURL;
}

// Função para obter cookie CSRF do Sanctum
async function refreshCSRFCookie() {
    try {
        await window.axios.get('/sanctum/csrf-cookie', {
            timeout: 10000,
            _skipAuthRetry: true // Flag para evitar loops
        });
        return true;
    } catch (error) {
        console.error('Erro ao renovar CSRF cookie:', error);
        return false;
    }
}

// Interceptor de resposta otimizado
window.axios.interceptors.response.use(
    (response) => response,
    async (error) => {
        const originalRequest = error.config;
        
        // Tratamento para erro 401 (Não autorizado)
        if (error.response?.status === 401 && 
            !originalRequest._authRetryAttempted &&
            !originalRequest._skipAuthRetry &&
            !originalRequest.url?.includes('/sanctum/csrf-cookie')) {
            
            originalRequest._authRetryAttempted = true;
            
            const refreshSuccess = await refreshCSRFCookie();
            
            if (refreshSuccess) {
                // Pequena pausa para garantir que o cookie seja processado
                await new Promise(resolve => setTimeout(resolve, 100));
                
                // Tentar novamente a requisição original
                // O Axios agora lerá o token atualizado automaticamente do cookie
                return window.axios(originalRequest);
            }
        }
        
        // Tratamento para erro 419 (CSRF token expirado/inválido)
        if (error.response?.status === 419 && 
            !originalRequest._csrfRetryAttempted &&
            !originalRequest._skipAuthRetry &&
            !originalRequest.url?.includes('/sanctum/csrf-cookie')) {
            
            originalRequest._csrfRetryAttempted = true;
            
            const refreshSuccess = await refreshCSRFCookie();
            
            if (refreshSuccess) {
                // Pequena pausa para garantir que o cookie seja processado
                await new Promise(resolve => setTimeout(resolve, 100));
                
                // Tentar novamente a requisição original
                // O Axios agora lerá o token atualizado automaticamente do cookie
                return window.axios(originalRequest);
            } else {
                // Se falhar ao renovar o token, recarregar a página
                console.warn('Falha ao renovar CSRF token. Recarregando página...');
                window.location.reload();
            }
        }
        
        return Promise.reject(error);
    }
);

// Headers adicionais para melhor controle de cache e CORS
window.axios.defaults.headers.common['Accept'] = 'application/json';
// Removido Content-Type fixo para permitir uploads de arquivo (multipart/form-data)

// Configurar timeout padrão
window.axios.defaults.timeout = 30000; // 30 segundos
