## Implementation Plan

Data: 2026-03-21
Escopo oficial: `.ai-foundation/project/PROJECT_SCOPE.md`
Referência arquitetural: `.ai-foundation/project/ARCHITECTURE_NOTES.md`

## Como usar este plano

1. Executar as fases em ordem.
2. Só avançar quando o critério de pronto da fase estiver atendido.
3. Registrar desvios e trade-offs em `DECISIONS_LOG.md`.

## Status de execução

Legenda: `pendente` | `em andamento` | `concluído`

1. `F1.1 Config`: `concluído`
2. `F1.2 Dados`: `concluído`
3. `F1.3 Modelo`: `concluído`
4. `F1.4 Infra base`: `concluído`
5. `F1.5 Validação da fase`: `concluído`
---
6. `F2.1 Captura YouTube`: `concluído`
7. `F2.2 Registro de novos vídeos`: `concluído`
8. `F2.3 Orquestração por comando`: `concluído`
9. `F2.4 Agendamento`: `concluído`
10. `F2.5 Validação da fase`: `concluído`
---
11. `F3.1 Job de envio`: `concluído`
12. `F3.2 Service de envio`: `concluído`
13. `F3.3 Despacho de pendentes`: `concluído`
14. `F3.4 Status e erro operacional`: `concluído`
15. `F3.5 Validação da fase`: `concluído`
---
16. `F4.1 Métricas`: `concluído`
17. `F4.2 Logs estruturados`: `concluído`
18. `F4.3 Execução contínua`: `concluído`
19. `F4.4 Validação da fase`: `concluído`
---
20. `F5.1 Testes de feature`: `concluído`
21. `F5.2 Testes de serviço`: `concluído`
22. `F5.3 Testes de integração (controlados)`: `concluído`
23. `F5.4 Validação da fase`: `concluído`

## Fase 1 - Fundação técnica

### F1.1 Config

Tarefas:

1. Criar `config/youtube.php`.
2. Criar `config/whatsapp.php`.
3. Criar `config/automation.php`.
4. Mapear variáveis necessárias no `.env.example`.
5. Garantir que serviços usem `config()` (sem `env()` fora de `config/*.php`).

Saídas esperadas:

1. Configuração por domínio centralizada.
2. Defaults seguros para ambiente local.


---


### F1.2 Dados

Tarefas:

1. Criar migration `create_videos_table`.
2. Adicionar `youtube_id` com índice único.
3. Adicionar campos de rastreio:
- `sent_to_whatsapp` (bool, default false)
- `sent_at` (nullable)
- `send_attempts` (int, default 0)
- `last_error` (nullable text)

Saídas esperadas:

1. Base de dados pronta para idempotência e retry.

### F1.3 Modelo

Tarefas:

1. Criar `app/Models/Video.php`.
2. Definir `fillable`.
3. Definir `casts` (`published_at`, `sent_at`, `sent_to_whatsapp`).

Saídas esperadas:

1. Modelo pronto para ingestão e atualização de status.

### F1.4 Infra base

Tarefas:

1. Criar `app/Infrastructure/Youtube/YoutubeClient.php`.
2. Criar `app/Infrastructure/Whatsapp/EvolutionApiClient.php`.
3. Definir contratos simples de entrada/saída para os clients.

Saídas esperadas:

1. Camada de integração externa desacoplada da regra de negócio.

### F1.5 Validação da fase

Checklist:

1. `php artisan migrate` executa com sucesso.
2. Não há `env(` fora de `config/*.php`.
3. Estrutura de pastas segue padrão por domínio.

Critério de pronto da Fase 1:

1. Foundation técnica preparada para construir fluxos de ingestão e envio.

## Fase 2 - Ingestão e deduplicação

### F2.1 Captura YouTube

Tarefas:

1. Implementar `FetchLatestVideosService`.
2. Normalizar payload (id, título, url, thumbnail, published_at).

### F2.2 Registro de novos vídeos

Tarefas:

1. Implementar `RegisterNewVideosService`.
2. Persistir apenas vídeos inéditos (dedup por `youtube_id`).

### F2.3 Orquestração por comando

Tarefas:

1. Criar `CheckYoutubeChannelCommand`.
2. Encadear fluxo de captura e registro.

### F2.4 Agendamento

Tarefas:

1. Agendar execução a cada 5 minutos (Laravel 13: `withSchedule` e/ou `routes/console.php`).

### F2.5 Validação da fase

Checklist:

1. Primeira execução cria registros novos.
2. Reexecução não duplica dados.
3. Logs básicos do fluxo de verificação estão presentes.

Critério de pronto da Fase 2:

1. Ingestão automática estável e idempotente.

## Fase 3 - Entrega WhatsApp assíncrona

### F3.1 Job de envio

Tarefas:

1. Criar `SendVideoToWhatsappJob`.
2. Configurar fila e retries iniciais.

### F3.2 Service de envio

Tarefas:

1. Implementar `SendVideoMessageService`.
2. Integrar com `EvolutionApiClient`.

### F3.3 Despacho de pendentes

Tarefas:

1. Implementar `DispatchPendingVideosService`.
2. Selecionar vídeos ainda não enviados.
3. Disparar jobs por vídeo.

### F3.4 Status e erro operacional

Tarefas:

1. Atualizar `sent_to_whatsapp` e `sent_at` no sucesso.
2. Incrementar `send_attempts` na falha.
3. Persistir `last_error` quando ocorrer exceção.

### F3.5 Validação da fase

Checklist:

1. Fluxo feliz envia e marca como enviado.
2. Falha mantém rastreabilidade de tentativa/erro.
3. Jobs executam sem bloquear ingestão.

Critério de pronto da Fase 3:

1. Entrega assíncrona funcional com controle de estado.

## Fase 4 - Confiabilidade e operação

### F4.1 Métricas

Tarefas:

1. Instrumentar contadores de sucesso/erro.
2. Instrumentar duração dos fluxos críticos.
3. Registrar eventos de fallback (se aplicado).

### F4.2 Logs estruturados

Tarefas:

1. Padronizar contexto: `feature`, `action`, `youtube_id`, `result`.
2. Garantir logs úteis para diagnóstico.

### F4.3 Execução contínua

Tarefas:

1. Definir comando de cron para `schedule:run`.
2. Definir execução de worker com supervisor (`queue:work`).

### F4.4 Validação da fase

Checklist:

1. Operação consegue identificar falhas rapidamente.
2. Fluxo fica estável em execução contínua.

Critério de pronto da Fase 4:

1. Observabilidade e operação mínimas prontas para produção inicial.

## Fase 5 - Testes e hardening

### F5.1 Testes de feature

Tarefas:

1. Cobrir command/scheduler e resposta esperada de fluxos principais.

### F5.2 Testes de serviço

Tarefas:

1. Cobrir deduplicação.
2. Cobrir envio com sucesso.
3. Cobrir envio com falha e retry.

### F5.3 Testes de integração (controlados)

Tarefas:

1. Usar fakes/mocks de YouTube/Evolution API.
2. Validar contratos de payload.

### F5.4 Validação da fase

Checklist:

1. Testes críticos passando.
2. Regressão principal protegida.

Critério de pronto da Fase 5:

1. MVP com base de qualidade para evolução segura.

## Sequência de execução recomendada

1. Fase 1
2. Fase 2
3. Fase 3
4. Fase 4
5. Fase 5

## Regra de governança

1. Não quebrar limites de camada definidos em `standards/LAYER_BOUNDARIES.md`.
2. Evitar anti-patterns listados em `standards/ANTI_PATTERNS.md`.
3. Manter consistência de estilo com `standards/CODE_STYLE_RULES.md`.

## Encerramento do ciclo

Data de encerramento: 2026-03-22

Resultado final:

1. Fases 1 a 5 concluídas.
2. Fluxo ponta a ponta implementado (ingestão, deduplicação, despacho e envio assíncrono).
3. Observabilidade mínima implementada (logs estruturados e métricas operacionais).
4. Operação documentada em `OPERATIONS_RUNBOOK.md`.
5. Suite de testes executada com sucesso.

## Proxima etapa recomendada (pos go-live)

1. Configurar credenciais externas no ambiente alvo (WhatsApp/Evolution + fonte YouTube).
2. Reexecutar checklist de .ai-foundation/project/GO_LIVE_CHECKLIST.md.
3. Validar ao menos um evento real whatsapp_send_video_success em log.
4. Registrar resultado final no DECISIONS_LOG.md.


## Fase 6 - Feature manual web (pos go-live)

Status da fase: `concluido`

### F6.1 HTTP + UI

Tarefas:

1. Criar rota GET da tela manual e POST de submissao.
2. Criar `FormRequest` com validacao de URL YouTube.
3. Criar controller fino para delegar ao service e devolver feedback.
4. Criar Blade simples em portugues com campo URL e botao `Salvar e Enviar`.

Status: `concluido`

### F6.2 Caso de uso manual

Tarefas:

1. Criar `ManualVideoSendService`.
2. Extrair/normalizar `youtube_id` da URL.
3. Bloquear duplicidade por `youtube_id` sem reenvio.
4. Persistir novo registro em `videos`.
5. Despachar `SendVideoToWhatsappJob` para envio assincrono.

Status: `concluido`

### F6.3 Observabilidade manual

Tarefas:

1. Registrar logs estruturados para `manual_send`.
2. Instrumentar metricas de sucesso, erro e duracao.

Status: `concluido`

### F6.4 Testes da feature manual

Tarefas:

1. Feature tests para renderizacao, POST valido, duplicado e URL invalida.
2. Unit tests do service para extracao de `youtube_id`, duplicidade e caminho feliz.

Status: `concluido`

Critero de pronto da Fase 6:

1. URL nova enviada manualmente pela tela cria registro e dispara job.
2. URL duplicada e bloqueada com feedback claro.
3. Grupo de destino permanece fixo em `config('whatsapp.destination.group_id')`.
