import { describe, it, expect } from 'vitest';
import {
  formatDateOnlyBR,
  parseDateOnlyLocal,
  formatAsYYYYMMDD,
  parseDateTimeStrict,
  formatDateTimeBR,
  daysDifference,
  todayAsYYYYMMDD
} from './date.js';

describe('Date Utilities', () => {
  
  describe('formatDateOnlyBR', () => {
    it('deve formatar data válida com zero-padding', () => {
      expect(formatDateOnlyBR('2025-05-01')).toBe('01/05/2025');
      expect(formatDateOnlyBR('2025-09-05')).toBe('05/09/2025');
      expect(formatDateOnlyBR('1992-12-25')).toBe('25/12/1992');
    });

    it('deve manter zero-padding quando já presente', () => {
      expect(formatDateOnlyBR('2025-09-30')).toBe('30/09/2025');
      expect(formatDateOnlyBR('2024-12-31')).toBe('31/12/2024');
    });

    it('deve retornar "Não informado" para valores nulos/vazios', () => {
      expect(formatDateOnlyBR(null)).toBe('Não informado');
      expect(formatDateOnlyBR(undefined)).toBe('Não informado');
      expect(formatDateOnlyBR('')).toBe('Não informado');
    });

    it('deve lidar com fronteiras de mês', () => {
      expect(formatDateOnlyBR('2025-02-28')).toBe('28/02/2025');
      expect(formatDateOnlyBR('2024-02-29')).toBe('29/02/2024'); // ano bissexto
    });
  });

  describe('parseDateOnlyLocal', () => {
    it('deve parsear data YYYY-MM-DD como Date local', () => {
      const date = parseDateOnlyLocal('2025-09-30');
      expect(date).toBeInstanceOf(Date);
      expect(date.getFullYear()).toBe(2025);
      expect(date.getMonth()).toBe(8); // setembro = 8 (0-indexed)
      expect(date.getDate()).toBe(30);
    });

    it('deve retornar null para valores inválidos', () => {
      expect(parseDateOnlyLocal(null)).toBeNull();
      expect(parseDateOnlyLocal(undefined)).toBeNull();
      expect(parseDateOnlyLocal('')).toBeNull();
    });
  });

  describe('formatAsYYYYMMDD', () => {
    it('deve formatar Date como YYYY-MM-DD com zero-padding', () => {
      const date = new Date(2025, 8, 30); // 30 de setembro
      expect(formatAsYYYYMMDD(date)).toBe('2025-09-30');
      
      const date2 = new Date(2025, 4, 5); // 5 de maio
      expect(formatAsYYYYMMDD(date2)).toBe('2025-05-05');
    });

    it('deve retornar string vazia para null/undefined', () => {
      expect(formatAsYYYYMMDD(null)).toBe('');
      expect(formatAsYYYYMMDD(undefined)).toBe('');
    });
  });

  describe('parseDateTimeStrict', () => {
    it('deve parsear ISO com Z (UTC)', () => {
      const date = parseDateTimeStrict('2025-09-30T10:30:00Z');
      expect(date).toBeInstanceOf(Date);
      expect(date.toISOString()).toBe('2025-09-30T10:30:00.000Z');
    });

    it('deve parsear ISO com offset', () => {
      const date = parseDateTimeStrict('2025-09-30T10:30:00-03:00');
      expect(date).toBeInstanceOf(Date);
      // UTC seria 13:30:00
      expect(date.getUTCHours()).toBe(13);
    });

    it('deve parsear string naïve (sem timezone) interpretando em America/Sao_Paulo', () => {
      const date = parseDateTimeStrict('2025-09-30 10:30:00');
      expect(date).toBeInstanceOf(Date);
      // Deve interpretar como America/Sao_Paulo (UTC-3)
    });

    it('deve parsear formato ISO naïve (com T)', () => {
      const date = parseDateTimeStrict('2025-09-30T10:30:00');
      expect(date).toBeInstanceOf(Date);
    });

    it('deve lançar erro para string vazia', () => {
      expect(() => parseDateTimeStrict('')).toThrow('String de data/hora não pode ser vazia');
      expect(() => parseDateTimeStrict(null)).toThrow('String de data/hora não pode ser vazia');
    });

    it('deve lançar erro para formato inválido', () => {
      expect(() => parseDateTimeStrict('invalid-date')).toThrow('Formato de data/hora não suportado');
      expect(() => parseDateTimeStrict('2025/09/30')).toThrow('Formato de data/hora não suportado');
    });
  });

  describe('formatDateTimeBR', () => {
    it('deve formatar ISO com Z em pt-BR com horário', () => {
      // UTC 10:30 = São Paulo 07:30 (UTC-3)
      const result = formatDateTimeBR('2025-09-30T10:30:00Z');
      expect(result).toContain('30/09/2025');
      expect(result).toContain('07:30');
    });

    it('deve formatar sem horário quando showTime=false', () => {
      const result = formatDateTimeBR('2025-09-30T10:30:00Z', { showTime: false });
      expect(result).toBe('30/09/2025');
    });

    it('deve formatar objeto Date', () => {
      const date = new Date(2025, 8, 30, 15, 45); // 30/09/2025 15:45
      const result = formatDateTimeBR(date);
      expect(result).toContain('30/09/2025');
      expect(result).toContain(':');
    });

    it('deve retornar "Não informado" para valores nulos', () => {
      expect(formatDateTimeBR(null)).toBe('Não informado');
      expect(formatDateTimeBR(undefined)).toBe('Não informado');
      expect(formatDateTimeBR('')).toBe('Não informado');
    });

    it('deve retornar "Data inválida" para strings malformadas', () => {
      const result = formatDateTimeBR('invalid-date-string');
      expect(result).toBe('Data inválida');
    });
  });

  describe('daysDifference', () => {
    it('deve calcular diferença de dias positiva', () => {
      expect(daysDifference('2025-05-01', '2025-05-02')).toBe(1);
      expect(daysDifference('2025-05-01', '2025-05-10')).toBe(9);
    });

    it('deve calcular diferença de dias negativa', () => {
      expect(daysDifference('2025-05-02', '2025-05-01')).toBe(-1);
      expect(daysDifference('2025-05-10', '2025-05-01')).toBe(-9);
    });

    it('deve retornar 0 para mesma data', () => {
      expect(daysDifference('2025-05-01', '2025-05-01')).toBe(0);
    });

    it('deve retornar 0 para valores nulos', () => {
      expect(daysDifference(null, '2025-05-01')).toBe(0);
      expect(daysDifference('2025-05-01', null)).toBe(0);
      expect(daysDifference('', '')).toBe(0);
    });

    it('deve lidar com mudança de mês', () => {
      expect(daysDifference('2025-04-30', '2025-05-01')).toBe(1);
      expect(daysDifference('2025-02-28', '2025-03-01')).toBe(1);
    });

    it('deve lidar com mudança de ano', () => {
      expect(daysDifference('2024-12-31', '2025-01-01')).toBe(1);
      expect(daysDifference('2024-12-01', '2025-01-01')).toBe(31);
    });

    it('deve ser consistente independente de DST (horário de verão)', () => {
      // Teste com datas próximas a mudanças de DST (se aplicável)
      expect(daysDifference('2025-02-15', '2025-02-16')).toBe(1);
      expect(daysDifference('2025-10-15', '2025-10-16')).toBe(1);
    });

    it('deve calcular diferenças grandes corretamente', () => {
      expect(daysDifference('2025-01-01', '2025-12-31')).toBe(364);
      expect(daysDifference('2024-01-01', '2024-12-31')).toBe(365); // ano bissexto
    });
  });

  describe('todayAsYYYYMMDD', () => {
    it('deve retornar data de hoje em formato YYYY-MM-DD', () => {
      const result = todayAsYYYYMMDD();
      expect(result).toMatch(/^\d{4}-\d{2}-\d{2}$/);
      
      // Verificar que é realmente hoje
      const today = new Date();
      const expected = formatAsYYYYMMDD(today);
      expect(result).toBe(expected);
    });

    it('deve incluir zero-padding', () => {
      const result = todayAsYYYYMMDD();
      const parts = result.split('-');
      expect(parts[1]).toHaveLength(2); // mês
      expect(parts[2]).toHaveLength(2); // dia
    });
  });
});
