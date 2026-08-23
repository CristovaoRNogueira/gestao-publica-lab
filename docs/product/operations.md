# Operações e Regra de Agenda

O núcleo de controle operacional do projeto reside no módulo de `Operations`, composto por `Processes` e `Actions`.

## 1. Actions e A Regra Arquitetural de Ocorrências (DIA → INTERVALOS)
Historicamente e arquiteturalmente, o sistema proíbe forçar ocorrências inter-dias (multi-dia) sem tratamento explícito e manual. O modelo mental imposto e aplicado no banco é:

**Uma Ação → Um Dia Específico → Um ou Mais Intervalos.**

- Exemplo correto: `Dia 23/08/2026, com Intervalos [08:00 - 12:00] e [14:00 - 17:00]`.
- NUNCA usar horários artificiais (ex: 00:00 ou 18:00 default).
- A UI não duplica o registro de Dia e o banco reflete os registros fracionados na tabela `ActionOccurrences`.
- Data (`DATE ONLY` como o campo de meta `due_date`) viaja pura (`YYYY-MM-DD`).
- Data+Hora (`start_at` / `end_at`) vai para o banco como UTC puro, para ser convertido na leitura com base no **Timezone do Tenant**.

## 2. Processos
As Actions sempre pertencem a Processos (se estruturadas hierarquicamente) ou a Unidades isoladas. Processos contém participantes e anexos associados, e herdam as propriedades orgânicas da governança local (somente o Gerente e os Envolvidos interagem no detalhe).

## 3. Regras de Participantes
O sistema não cria entidades abstratas. Para um usuário atuar em uma Action, ele precisa existir como `Membership` aprovado no tenant e ser vinculado ao `ActionParticipant`.
