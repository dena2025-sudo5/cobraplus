# Matriz de Casos de Teste - Sistema de Datas

## Invariantes do Sistema
- **Timezone Aplicação:** America/Sao_Paulo (UTC-3)
- **Formato Date-Only:** YYYY-MM-DD (sem conversão UTC)
- **Formato Display BR:** DD/MM/YYYY (com zero-padding)
- **Formato DateTime BR:** DD/MM/YYYY HH:mm (timezone explícito)

## Casos de Teste - Frontend (JavaScript)

### formatDateOnlyBR()
- ✅ Entrada válida: '2025-05-01' → '01/05/2025'
- ✅ Entrada null/undefined → 'Não informado'
- ✅ Entrada vazia '' → 'Não informado'
- ✅ Zero-padding: '2025-09-05' → '05/09/2025' (não '5/9/2025')
- ✅ Fronteira de mês: '2025-02-28' → '28/02/2025'
- ✅ Fronteira de ano: '2024-12-31' → '31/12/2024'

### parseDateTimeStrict()
- ✅ ISO com Z: '2025-05-01T10:30:00Z' → Date correto
- ✅ ISO com offset: '2025-05-01T10:30:00-03:00' → Date correto
- ✅ String naïve: '2025-05-01 10:30:00' → interpretar em America/Sao_Paulo
- ✅ String naïve ISO: '2025-05-01T10:30:00' → interpretar em America/Sao_Paulo
- ✅ Entrada inválida → throw error ou fallback

### formatDateTimeBR()
- ✅ ISO completo: '2025-05-01T10:30:00Z' → '01/05/2025 07:30' (UTC-3)
- ✅ String naïve → usar parseDateTimeStrict
- ✅ showTime: false → '01/05/2025' (sem hora)
- ✅ showTime: true → '01/05/2025 10:30'

### daysDifference()
- ✅ Mesmo dia: ('2025-05-01', '2025-05-01') → 0
- ✅ Consecutivos: ('2025-05-01', '2025-05-02') → 1
- ✅ Retroativo: ('2025-05-02', '2025-05-01') → -1
- ✅ Mudança de mês: ('2025-04-30', '2025-05-01') → 1
- ✅ Mudança de ano: ('2024-12-31', '2025-01-01') → 1
- ✅ DST transition: ('2025-02-15', '2025-02-16') → 1 (usar UTC-safe)
- ✅ Entrada null → 0

### todayAsYYYYMMDD()
- ✅ Retorna data local em formato YYYY-MM-DD
- ✅ Não usa toISOString() (evita UTC)

## Casos de Teste - Backend (PHP)

### DateOnlyString Cast
- ✅ Input: 'Y-m-d' válido → armazena correto
- ✅ Input: formato inválido → rejeitar
- ✅ Output: sempre 'Y-m-d' string (não objeto)
- ✅ Parsing: usar createFromFormat (não parse ambíguo)

### FormRequest Validation
- ✅ Input: '2025-05-01' → aceitar
- ✅ Input: '01/05/2025' → rejeitar
- ✅ Input: '2025-5-1' → rejeitar (sem zero-pad)
- ✅ Input: null (nullable) → aceitar
- ✅ Input: '' (nullable) → aceitar

### HasDueDateStatus Trait
- ✅ daysUntilDue: due_date futuro → positivo
- ✅ daysUntilDue: due_date passado → negativo
- ✅ daysUntilDue: due_date hoje → 0
- ✅ daysOverdue: paid → 0
- ✅ daysOverdue: não paid + atrasado → positivo
- ✅ isOverdue: hoje ou futuro → false
- ✅ isOverdue: passado + não paid → true
- ✅ Usar Carbon::today() (não now())

## Casos de Paridade FE/BE
- ✅ Para mesma due_date, daysOverdue() backend = overdueHelper() frontend
- ✅ Para mesma due_date, isOverdue() backend = overdueHelper() frontend
- ✅ Formato de data exibido igual em PDFs e telas

## Edge Cases Críticos
- ❌ Evitar: new Date('YYYY-MM-DD') → interpreta como UTC às 00:00
- ❌ Evitar: toISOString().slice(0,10) → converte para UTC (shift de dia)
- ❌ Evitar: Carbon::parse() → ambíguo para strings sem timezone
- ✅ Usar: Date.UTC() para cálculos de diferença
- ✅ Usar: Carbon::createFromFormat('Y-m-d') para parsing rigoroso
- ✅ Usar: formatOptions.timeZone = 'America/Sao_Paulo' explicitamente
