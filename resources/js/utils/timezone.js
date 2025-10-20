/**
 * Utilitários para manipulação de timezone
 * Garante que todos os horários sejam exibidos em horário de Brasília (America/Sao_Paulo)
 */

/**
 * Converte um Date para o timezone de Brasília usando Intl API
 * Retorna um objeto Date que representa o mesmo momento mas ajustado para exibir em horário de Brasília
 * 
 * @param {Date|string} date - Data a ser convertida
 * @returns {Date} Data ajustada para timezone de Brasília
 */
export function toBrasiliaTime(date) {
    const d = date instanceof Date ? date : new Date(date);
    
    // Usar Intl.DateTimeFormat para obter os componentes de data/hora em Brasília
    const formatter = new Intl.DateTimeFormat('pt-BR', {
        timeZone: 'America/Sao_Paulo',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false
    });
    
    const parts = formatter.formatToParts(d);
    const getValue = (type) => parts.find(p => p.type === type)?.value;
    
    // Construir nova data com os valores de Brasília
    // IMPORTANTE: Construir como data "local" do navegador mas com valores de Brasília
    return new Date(
        parseInt(getValue('year')),
        parseInt(getValue('month')) - 1, // mês é 0-indexed
        parseInt(getValue('day')),
        parseInt(getValue('hour')),
        parseInt(getValue('minute')),
        parseInt(getValue('second'))
    );
}

/**
 * Obtém a data/hora atual em Brasília
 * 
 * @returns {Date} Data atual no timezone de Brasília
 */
export function nowBrasilia() {
    return toBrasiliaTime(new Date());
}

/**
 * Formata tempo relativo (ex: "5m atrás", "2h atrás") usando timezone de Brasília
 * 
 * @param {Date|string} dateString - Data a ser formatada
 * @param {Object} options - Opções de formatação
 * @param {boolean} options.showFull - Se true, mostra data completa após 7 dias
 * @returns {string} Tempo formatado
 */
export function formatTimeAgoBrasilia(dateString, options = {}) {
    const { showFull = true } = options;
    
    const date = dateString instanceof Date ? dateString : new Date(dateString);
    const now = nowBrasilia();
    const dateBrasilia = toBrasiliaTime(date);
    
    const diffInMs = now - dateBrasilia;
    const diffInMinutes = Math.floor(diffInMs / (1000 * 60));
    
    if (diffInMinutes < 1) return 'Agora';
    if (diffInMinutes < 60) return `${diffInMinutes}m atrás`;
    
    const diffInHours = Math.floor(diffInMinutes / 60);
    if (diffInHours < 24) return `${diffInHours}h atrás`;
    
    const diffInDays = Math.floor(diffInHours / 24);
    if (diffInDays < 7) return `${diffInDays}d atrás`;
    
    // Formatar data completa
    if (showFull) {
        return dateBrasilia.toLocaleDateString('pt-BR', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        });
    }
    
    return `${diffInDays}d atrás`;
}

/**
 * Formata data/hora completa no formato brasileiro (timezone de Brasília)
 * 
 * @param {Date|string} dateString - Data a ser formatada
 * @param {Object} options - Opções de formatação
 * @returns {string} Data formatada
 */
export function formatDateTimeBrasilia(dateString, options = {}) {
    const date = dateString instanceof Date ? dateString : new Date(dateString);
    const dateBrasilia = toBrasiliaTime(date);
    
    const defaultOptions = {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        ...options
    };
    
    return dateBrasilia.toLocaleString('pt-BR', defaultOptions);
}
