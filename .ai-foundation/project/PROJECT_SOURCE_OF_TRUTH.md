# PROJECT_SOURCE_OF_TRUTH

Status: ativo
Versao: 1.4.0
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
3. Deteccao de ineditos por comparacao do ultimo video conhecido com o video mais recente do canal (`youtube_id`).
4. Envio assincrono por fila para grupo fixo em configuracao.
5. Mensagem orientada a link com template configuravel e fallback seguro.

## 2) Fluxo oficial vigente

Fluxo automatico:

1. Scheduler dispara `youtube:check-channel` no intervalo configurado.
2. Sistema consulta RSS do canal e normaliza payload.
3. Sistema considera apenas o video mais recente retornado pela fonte e compara com o ultimo video conhecido.
4. Se houver diferenca de `youtube_id`, persiste 1 novo registro e despacha 1 envio no ciclo.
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
3. 1.3.0 (2026-03-22): adiciona estrategia oficial da stack Evolution API em servidor AWS Ubuntu sem Docker com HTTPS.
4. 1.3.1 (2026-03-22): consolida compatibilidade Evolution em runtime (header apikey, list_groups com getParticipants=false e timeout de homologacao).
5. 1.3.2 (2026-03-22): define template oficial da mensagem WhatsApp e normalizacao de quebras de linha via \\\\n.
6. 1.4.0 (2026-03-22): aplica regra single-latest na coleta YouTube (compara ultimo conhecido vs mais recente do canal e so age quando houver novo).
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
## 11) Diagnostico WhatsApp (Evolution API)

Comandos oficiais para homologacao/producao:

1. `php artisan whatsapp:list-groups`
- lista grupos disponiveis na instancia Evolution.
- usar `group_id` retornado para preencher `WHATSAPP_GROUP_ID`.

2. `php artisan whatsapp:diagnose`
- valida configuracao base (`base_url`, `instance`, `token`, `group_id`).
- valida conexao/auth com Evolution.
- valida listagem de grupos.

3. `php artisan whatsapp:diagnose --send-test`
- executa diagnostico completo e envia mensagem de teste no grupo configurado.

Configuracao complementar de endpoints Evolution:

1. `WHATSAPP_EVOLUTION_ENDPOINT_SEND_TEXT`
2. `WHATSAPP_EVOLUTION_ENDPOINT_CONNECTION_STATE`
3. `WHATSAPP_EVOLUTION_ENDPOINT_LIST_GROUPS`

Logs de diagnostico adicionados:

1. `whatsapp_diagnose_start`
2. `whatsapp_diagnose_step_result`
3. `whatsapp_list_groups_success` / `whatsapp_list_groups_failed`
4. `whatsapp_test_message_success` / `whatsapp_test_message_failed`

## 12) Stack Evolution API no Servidor (AWS Ubuntu sem Docker)

Topologia oficial:

1. EC2 Ubuntu 22.04/24.04 executa Evolution API localmente (sem Docker) como servico `systemd`.
2. Nginx no mesmo servidor publica endpoint HTTPS com dominio dedicado.
3. Evolution fica escutando localmente (`127.0.0.1`) e recebe trafego apenas via reverse proxy.
4. Aplicacao Laravel externa consome Evolution via `WHATSAPP_EVOLUTION_BASE_URL` (dominio HTTPS).

Pre-requisitos de infra:

1. DNS tipo A apontando para IP publico da EC2.
2. Security Group com entrada em `22`, `80`, `443`.
3. Porta interna da Evolution nao exposta publicamente.

Variaveis obrigatorias no app Laravel:

1. `WHATSAPP_EVOLUTION_BASE_URL`
2. `WHATSAPP_EVOLUTION_INSTANCE`
3. `WHATSAPP_EVOLUTION_TOKEN`
4. `WHATSAPP_GROUP_ID`

Criterios de aceite da stack:

1. `php artisan whatsapp:diagnose` deve concluir com conectividade e listagem de grupos.
2. `php artisan whatsapp:diagnose --send-test` deve enviar mensagem de teste no grupo alvo.
3. Fluxo ponta a ponta (`youtube:check-channel` + `queue:work --once`) deve gerar envio com `whatsapp_send_video_success`.

## 13) Compatibilidade Evolution (runtime validado)

Padrao operacional validado para esta instancia:

1. Autenticacao HTTP por header `apikey` (nao Bearer).
2. Endpoint de grupos deve incluir `getParticipants=false`.
3. Timeout recomendado de homologacao: `WHATSAPP_UPSTREAM_TIMEOUT_MS=5000`.

Variaveis explicitas obrigatorias no .env local:

1. `WHATSAPP_EVOLUTION_ENDPOINT_SEND_TEXT=/message/sendText/{instance}`
2. `WHATSAPP_EVOLUTION_ENDPOINT_CONNECTION_STATE=/instance/connectionState/{instance}`
3. `WHATSAPP_EVOLUTION_ENDPOINT_LIST_GROUPS=/group/fetchAllGroups/{instance}?getParticipants=false`

## 14) Template oficial de mensagem WhatsApp

Template vigente (em `WHATSAPP_MESSAGE_TEMPLATE`):

```text
🎙️ *Novo episódio no ar!*

📺 *Dia 22   Meditação Diária de Narcóticos Anônimos*

🙏 Canal: Podcast A Jornada Continua de Narcóticos Anônimos

📝 Na série "Só Por Hoje", trazemos um trecho da meditação Diária de Narcóticos Anônimos, e uma partilha sobre o tema....

▶️ Assista agora 👇
{{video_url}}
```

Regra operacional:

1. No `.env`, o valor pode ser mantido com `\n`.
2. O `SendVideoMessageService` converte `\n` para quebra real antes do envio.
3. `{{video_url}}` permanece obrigatório; se ausente, aplica fallback.


