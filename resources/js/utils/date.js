/**
 * Utilitários para manipulação de datas
 * 
 * IMPORTANTE: Nunca use new Date('YYYY-MM-DD') diretamente!
 * Isso causa conversão de timezone e datas aparecem com dia anterior.
 * 
 * Use sempre as funções deste arquivo para trabalhar com datas.
 */

/**
 * Formata uma data no formato 'YYYY-MM-DD' para 'DD/MM/YYYY' (pt-BR)
 * Não faz conversão de timezone - mantém a data exata
 * 
 * @param {string} dateString - Data no formato 'YYYY-MM-DD'
 * @returns {string} Data formatada 'DD/MM/YYYY' ou 'Não informado'
 * 
 * @example
 * formatDateOnlyBR('2025-09-30') // '30/09/2025'
 * formatDateOnlyBR('1992-05-01') // '01/05/1992'
 * formatDateOnlyBR(null) // 'Não informado'
 */
export function formatDateOnlyBR(dateString) {
  if (!dateString) return 'Não informado';
  
  const [year, month, day] = dateString.split('-');
  // Zero-padding defensivo para garantir DD/MM/YYYY
  const paddedDay = String(day).padStart(2, '0');
  const paddedMonth = String(month).padStart(2, '0');
  return `${paddedDay}/${paddedMonth}/${year}`;
}

/**
 * Converte uma string 'YYYY-MM-DD' em um objeto Date LOCAL (não UTC)
 * Use apenas para cálculos matemáticos com datas
 * 
 * @param {string} dateString - Data no formato 'YYYY-MM-DD'
 * @returns {Date} Objeto Date no timezone local
 * 
 * @example
 * parseDateOnlyLocal('2025-09-30') // Date object no timezone local
 */
export function parseDateOnlyLocal(dateString) {
  if (!dateString) return null;
  
  const [year, month, day] = dateString.split('-').map(Number);
  return new Date(year, month - 1, day);
}

/**
 * Converte um objeto Date em string 'YYYY-MM-DD' no timezone local
 * Use para popular campos <input type="date">
 * 
 * @param {Date} date - Objeto Date
 * @returns {string} Data no formato 'YYYY-MM-DD'
 * 
 * @example
 * const date = new Date(2025, 8, 30); // 30 de setembro de 2025
 * formatAsYYYYMMDD(date) // '2025-09-30'
 */
export function formatAsYYYYMMDD(date) {
  if (!date) return '';
  
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');
  
  return `${year}-${month}-${day}`;
}

/**
 * Faz parsing determinístico de strings de data/hora com timezone explícito
 * Evita ambiguidade de strings naïve (sem timezone)
 * 
 * @param {string} dateTimeString - String de data/hora
 * @param {string} fallbackTimeZone - Timezone a usar se string for naïve (padrão: America/Sao_Paulo)
 * @returns {Date} Objeto Date parseado corretamente
 * @throws {Error} Se a string for inválida
 * 
 * @example
 * parseDateTimeStrict('2025-09-30T10:30:00Z') // UTC explícito
 * parseDateTimeStrict('2025-09-30T10:30:00-03:00') // Offset explícito
 * parseDateTimeStrict('2025-09-30 10:30:00') // Interpretado em America/Sao_Paulo
 * parseDateTimeStrict('2025-09-30T10:30:00') // Interpretado em America/Sao_Paulo
 */
export function parseDateTimeStrict(dateTimeString, fallbackTimeZone = 'America/Sao_Paulo') {
  if (!dateTimeString) {
    throw new Error('String de data/hora não pode ser vazia');
  }

  // Se tem Z ou offset (+/-HH:MM), usar diretamente
  if (dateTimeString.includes('Z') || /[+-]\d{2}:\d{2}$/.test(dateTimeString)) {
    const date = new Date(dateTimeString);
    if (isNaN(date.getTime())) {
      throw new Error(`Data/hora inválida: ${dateTimeString}`);
    }
    return date;
  }

  // String naïve - fazer parsing manual no timezone especificado
  // Suporta formatos: YYYY-MM-DD HH:MM:SS ou YYYY-MM-DDTHH:MM:SS
  const match = dateTimeString.match(/^(\d{4})-(\d{2})-(\d{2})[T\s](\d{2}):(\d{2}):(\d{2})/);
  
  if (!match) {
    throw new Error(`Formato de data/hora não suportado: ${dateTimeString}`);
  }

  const [, year, month, day, hour, minute, second] = match.map(Number);
  
  // Criar Date no timezone local e depois ajustar para o timezone especificado
  // usando Intl.DateTimeFormat para obter o offset correto
  const localDate = new Date(year, month - 1, day, hour, minute, second);
  
  // Calcular offset entre timezone local e timezone especificado
  const formatter = new Intl.DateTimeFormat('en-US', {
    timeZone: fallbackTimeZone,
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
    hour12: false
  });
  
  const parts = formatter.formatToParts(localDate);
  const tzYear = parseInt(parts.find(p => p.type === 'year').value);
  const tzMonth = parseInt(parts.find(p => p.type === 'month').value);
  const tzDay = parseInt(parts.find(p => p.type === 'day').value);
  const tzHour = parseInt(parts.find(p => p.type === 'hour').value);
  const tzMinute = parseInt(parts.find(p => p.type === 'minute').value);
  const tzSecond = parseInt(parts.find(p => p.type === 'second').value);
  
  // Se os valores são iguais, não há diferença de timezone
  if (year === tzYear && month === tzMonth && day === tzDay && 
      hour === tzHour && minute === tzMinute && second === tzSecond) {
    return localDate;
  }
  
  // Ajustar para o timezone correto
  const offset = localDate.getTime() - new Date(tzYear, tzMonth - 1, tzDay, tzHour, tzMinute, tzSecond).getTime();
  return new Date(localDate.getTime() - offset);
}

/**
 * Formata uma data/hora completa para exibição em pt-BR
 * Usa o timezone America/Sao_Paulo explicitamente
 * 
 * @param {string|Date} dateTime - Data/hora ISO ou objeto Date
 * @param {object} options - Opções de formatação
 * @returns {string} Data/hora formatada
 * 
 * @example
 * formatDateTimeBR('2025-09-30T10:30:00Z') // '30/09/2025 07:30'
 * formatDateTimeBR('2025-09-30T10:30:00Z', { showTime: false }) // '30/09/2025'
 */
export function formatDateTimeBR(dateTime, options = {}) {
  if (!dateTime) return 'Não informado';
  
  const { showTime = true } = options;
  
  // Usar parseDateTimeStrict para evitar ambiguidade
  let date;
  if (typeof dateTime === 'string') {
    try {
      date = parseDateTimeStrict(dateTime);
    } catch (error) {
      console.warn('Erro ao parsear data/hora:', error.message);
      return 'Data inválida';
    }
  } else {
    date = dateTime;
  }
  
  const formatOptions = {
    timeZone: 'America/Sao_Paulo',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  };
  
  if (showTime) {
    formatOptions.hour = '2-digit';
    formatOptions.minute = '2-digit';
  }
  
  return new Intl.DateTimeFormat('pt-BR', formatOptions).format(date);
}

/**
 * Calcula a diferença em dias entre duas datas (apenas calendário, sem horas)
 * Usa Date.UTC() para evitar problemas de DST (horário de verão)
 * 
 * @param {string} dateString1 - Data no formato 'YYYY-MM-DD'
 * @param {string} dateString2 - Data no formato 'YYYY-MM-DD'
 * @returns {number} Diferença em dias (pode ser negativo se date2 < date1)
 * 
 * @example
 * daysDifference('2025-05-01', '2025-05-02') // 1
 * daysDifference('2025-05-02', '2025-05-01') // -1
 * daysDifference('2025-05-01', '2025-05-01') // 0
 */
export function daysDifference(dateString1, dateString2) {
  if (!dateString1 || !dateString2) return 0;
  
  const [year1, month1, day1] = dateString1.split('-').map(Number);
  const [year2, month2, day2] = dateString2.split('-').map(Number);
  
  // Usar Date.UTC() para cálculo sem considerar timezone/DST
  // Usar meio-dia (12:00) para evitar edge cases de mudança de dia
  const utcDate1 = Date.UTC(year1, month1 - 1, day1, 12, 0, 0);
  const utcDate2 = Date.UTC(year2, month2 - 1, day2, 12, 0, 0);
  
  const diffTime = utcDate2 - utcDate1;
  return Math.floor(diffTime / (1000 * 60 * 60 * 24));
}

/**
 * Retorna a data de hoje no formato 'YYYY-MM-DD'
 * 
 * @returns {string} Data de hoje 'YYYY-MM-DD'
 */
export function todayAsYYYYMMDD() {
  return formatAsYYYYMMDD(new Date());
}

/**
 * Helper de lógica de atraso (espelha backend HasDueDateStatus trait)
 * 
 * @param {string} dueDate - Data de vencimento YYYY-MM-DD
 * @param {string} status - Status da conta ('paid', 'pending', etc)
 * @returns {object} Objeto com daysUntilDue, daysOverdue, isOverdue, isDueToday
 */
export function overdueHelper(dueDate, status = 'pending') {
  if (!dueDate) {
    return {
      daysUntilDue: 0,
      daysOverdue: 0,
      isOverdue: false,
      isDueToday: false,
    };
  }

  const today = todayAsYYYYMMDD();
  const daysUntilDue = daysDifference(today, dueDate);
  
  return {
    daysUntilDue,
    daysOverdue: (status === 'paid' || daysUntilDue >= 0) ? 0 : Math.abs(daysUntilDue),
    isOverdue: status !== 'paid' && daysUntilDue < 0,
    isDueToday: daysUntilDue === 0,
  };
}
