# PROJECT_SOURCE_OF_TRUTH

Status: ativo
Versao: 1.1.0
Atualizado em: 2026-03-22
Autor da atualizacao: codex

Este documento e a fonte unica de verdade do projeto em `.ai-foundation/project`.

## 1) Objetivo e escopo vigente

Objetivo vigente:

1. Automatizar envio de notificacao de novo video de um canal YouTube para grupo fixo no WhatsApp via Evolution API.
2. Permitir tambem acionamento manual local por URL YouTube (sem autenticacao nesta versao).

Escopo vigente:

1. Captura automatica por RSS do canal (`YOUTUBE_SOURCE=rss`).
2. Execucao automatica a cada 20 minutos.
3. Deteccao de ineditos por `youtube_id` (idempotencia).
4. Envio assincrono por fila para grupo fixo em configuracao.
5. Mensagem orientada a link com template configuravel e fallback seguro.

## 2) Fluxo oficial vigente

Fluxo automatico:

1. Scheduler dispara `youtube:check-channel` no intervalo configurado.
2. Sistema consulta RSS do canal e normaliza payload.
3. Sistema persiste apenas videos novos por `youtube_id`.
4. Sistema seleciona somente 1 video inedito por ciclo para dispatch.
5. Job envia mensagem via Evolution API para o grupo fixo.
6. Sistema atualiza status de envio e registra telemetria.

Fluxo manual local:

1. Usuario abre tela local manual e envia URL YouTube.
2. Sistema extrai `youtube_id`, bloqueia duplicidade e persiste novo registro.
3. Job de envio e enfileirado para entrega no mesmo fluxo WhatsApp.

Parametros vigentes obrigatorios do fluxo:

1. Fonte: RSS.
2. Frequencia: 20 minutos.
3. Politica de dispatch: 1 inedito por ciclo.
4. Template: deve conter `{{video_url}}`; se invalido/vazio, usar fallback automatico.
5. Destino: grupo fixo em `config('whatsapp.destination.group_id')`.

## 3) Arquitetura vigente

Camadas e fronteiras:

1. HTTP/Console: apenas orquestracao de entrada.
2. Service layer: concentracao das regras de negocio.
3. Infrastructure: integracoes externas (YouTube/Evolution API).
4. Jobs/Fila: envio assíncrono e resiliente.

Componentes-chave vigentes:

1. `FetchLatestVideosService`: ingestao e normalizacao.
2. `RegisterNewVideosService`: deduplicacao/persistencia por `youtube_id`.
3. `DispatchPendingVideosService`: seleciona e despacha 1 inedito por ciclo.
4. `SendVideoMessageService`: compoe template com `{{video_url}}` + fallback e chama Evolution API.
5. `SendVideoToWhatsappJob`: retries, status operacional, metricas e logs.
6. `ManualVideoSendService`: caso de uso manual web.

## 4) Configuracao operacional obrigatoria

Variaveis essenciais:

1. YouTube
- `YOUTUBE_ENABLED=true`
- `YOUTUBE_SOURCE=rss`
- `YOUTUBE_RSS_URL=<rss-do-canal>`

2. WhatsApp / Evolution
- `WHATSAPP_ENABLED=true`
- `WHATSAPP_EVOLUTION_BASE_URL=<base-url>`
- `WHATSAPP_EVOLUTION_INSTANCE=<instance>`
- `WHATSAPP_EVOLUTION_TOKEN=<token>`
- `WHATSAPP_GROUP_ID=<group-id>`
- `WHATSAPP_MESSAGE_TEMPLATE=<texto-com-{{video_url}}>`

3. Automacao e fila
- `AUTOMATION_ENABLED=true`
- `AUTOMATION_POLL_EVERY_MINUTES=20`
- `AUTOMATION_DISPATCH_BATCH_SIZE=1`
- `QUEUE_CONNECTION=database` (ou equivalente no ambiente)

Rotina de execucao continua:

1. Cron com `php artisan schedule:run` a cada minuto.
2. Worker de fila supervisionado para `queue:work`.

Observabilidade minima:

1. Logs estruturados de check e envio (`success`/`error`).
2. Metricas de contagem e duracao para check, envio e fallback.

## 5) Criterios de aceite e teste manual

Criterios de aceite:

1. Com inedito disponivel, um ciclo envia apenas um link no grupo configurado.
2. Video ja enviado/registrado nao gera novo envio.
3. Mensagem enviada respeita template configurado com `{{video_url}}`.
4. Template invalido/vazio aplica fallback automatico e envio continua.
5. Falhas de provider incrementam tentativa e preservam erro operacional.

Cenarios de teste manual:

1. Configurar `.env` com RSS e credenciais Evolution validas.
2. Rodar `php artisan youtube:check-channel`.
3. Rodar `php artisan queue:work --once` (ou worker ativo).
4. Validar recebimento no grupo, estado em `videos` e logs.
5. Reexecutar e confirmar idempotencia/nao duplicidade.

## 6) Decisoes ativas e trade-offs

Decisoes ativas:

1. Fonte YouTube via RSS nesta fase.
2. Mensagem orientada a link (sem titulo obrigatorio).
3. Grupo fixo em configuracao, sem selecao por UI.
4. Envio assíncrono por fila.
5. Trigger manual web local sem autenticacao nesta versao.

Trade-offs vigentes:

1. Simplicidade operacional priorizada sobre customizacao dinamica de destino/template por UI.
2. RSS reduz complexidade de quota/chave da API, com menor riqueza de metadata.
3. Politica de 1 envio por ciclo reduz rajada, aumentando tempo para drenar backlog.

## 7) Governanca de atualizacao (checklist obrigatorio)

Antes de concluir qualquer mudanca relevante, atualizar este documento e marcar checklist:

1. [ ] Houve mudanca de escopo vigente?
2. [ ] Houve mudanca de arquitetura/componente?
3. [ ] Houve mudanca operacional (`.env`, scheduler, fila, runbook)?
4. [ ] Houve mudanca em criterios de teste/aceite?
5. [ ] Data, versao e autor da atualizacao foram registrados?

Regra:

1. Alteracao aprovada sem atualizar este documento e considerada incompleta.

## 8) Historico resumido de versoes

1. 1.0.0 (2026-03-22): consolidacao inicial da fonte unica de verdade com estado vigente de automacao YouTube -> WhatsApp + fluxo manual local.
2. 1.1.0 (2026-03-22): adiciona politica oficial de fallback RSS -> API v3 com logs e metricas de diagnostico.
## 9) Proxima etapa recomendada

Objetivo imediato:

1. Executar teste manual real ponta a ponta com credenciais de producao/homologacao da Evolution API.

Checklist da etapa:

1. Preencher `.env` com `YOUTUBE_RSS_URL`, `WHATSAPP_EVOLUTION_BASE_URL`, `WHATSAPP_EVOLUTION_INSTANCE`, `WHATSAPP_EVOLUTION_TOKEN`, `WHATSAPP_GROUP_ID` e `WHATSAPP_MESSAGE_TEMPLATE`.
2. Garantir `AUTOMATION_POLL_EVERY_MINUTES=20` e `AUTOMATION_DISPATCH_BATCH_SIZE=1`.
3. Rodar `php artisan config:clear`.
4. Executar `php artisan youtube:check-channel`.
5. Executar `php artisan queue:work --once` (ou worker ativo).
6. Validar mensagem recebida no grupo com template + link.
7. Validar no banco `sent_to_whatsapp=true` para o video enviado.
8. Validar logs com `youtube_check_channel_completed` e `whatsapp_send_video_success`.
9. Reexecutar o fluxo e confirmar idempotencia (sem reenvio do mesmo `youtube_id`).

## 10) Comportamento de coleta com fallback (RSS -> API)

Politica vigente de coleta:

1. Fonte primaria: RSS do canal.
2. Se RSS retornar vazio, sistema tenta YouTube API v3 quando fallback estiver habilitado.
3. Se RSS retornar erro, sistema tenta YouTube API v3 quando fallback estiver habilitado.
4. Se fallback tambem nao retornar itens, o ciclo encerra sem criar novos videos.

Configuracoes de fallback:

1. `YOUTUBE_FALLBACK_ENABLED=true`
2. `YOUTUBE_FALLBACK_WHEN_RSS_EMPTY=true`
3. `YOUTUBE_FALLBACK_WHEN_RSS_ERROR=true`

Observabilidade de fallback:

1. Logs:
- `youtube_rss_empty_fallback_api`
- `youtube_rss_error_fallback_api`
- `youtube_fallback_api_success`
- `youtube_fallback_api_empty`

2. Metricas:
- `automation_youtube_rss_empty_count`
- `automation_youtube_fallback_api_count`
- `automation_youtube_fallback_api_success_count`