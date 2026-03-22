# GO_LIVE_CHECKLIST

Data de execução: 2026-03-22
Status geral: PARCIALMENTE APROVADO (bloqueio de credenciais externas)

## 1) Pre-go-live executado

### Ambiente e configuracao

1. `.env` local presente e aplicacao operacional.
2. Banco SQLite com migrations aplicadas.
3. Queue configurada para `database`.
4. Scheduler configurado com `youtube:check-channel` a cada 5 minutos.

### Bloqueios identificados (externo)

1. Credenciais WhatsApp/Evolution ausentes no `.env`:
- `WHATSAPP_GROUP_ID`
- `WHATSAPP_EVOLUTION_BASE_URL`
- `WHATSAPP_EVOLUTION_INSTANCE`
- `WHATSAPP_EVOLUTION_TOKEN`
2. Fonte YouTube externa nao configurada no `.env` (`YOUTUBE_RSS_URL` / API), resultando em `fetched=0` no ambiente local.

## 2) Evidencias dos comandos obrigatorios

1. `php artisan schedule:list`
- Resultado: OK
- Evidencia: `*/5 * * * * php artisan youtube:check-channel`

2. `php artisan youtube:check-channel`
- Resultado: OK
- Evidencia: `YouTube check completed. fetched=0, created=0, skipped=0, dispatched=1`

3. `php artisan queue:work --once`
- Resultado: EXECUTA, com falha de envio esperada por credencial ausente
- Evidencia: `App\Jobs\Whatsapp\SendVideoToWhatsappJob ... FAIL`

4. `php artisan migrate:status`
- Resultado: OK
- Evidencia: migrations principais em status `Ran`

## 3) Observabilidade minima

1. Logs estruturados encontrados:
- `youtube_check_channel_completed`
- `whatsapp_send_video_failed`

2. Metricas emitidas em log:
- `metric_increment`
- `metric_timing`

3. Estado operacional observado:
- `videos_total=1`
- `videos_pending_send=1`
- `videos_sent=0`
- `jobs_pending=6`

## 4) Conclusao de aceite

Passou:
1. Scheduler, comando, worker, migrations e telemetria local.
2. Pipeline operacional interno funcional.

Falhou / bloqueado:
1. Envio real para WhatsApp (dependencia externa sem credenciais).
2. Captura real do YouTube (fonte externa nao configurada no `.env`).

Risco residual:
1. Acumulo de jobs pendentes ate configurar credenciais.
2. Impossibilidade de validar entrega real ponta a ponta sem acesso externo.

## 5) Acao para liberar go-live completo

1. Preencher credenciais de WhatsApp/Evolution no ambiente alvo.
2. Configurar fonte YouTube (RSS ou API).
3. Reexecutar:
- `php artisan youtube:check-channel`
- `php artisan queue:work --once`
4. Confirmar no log ao menos um `whatsapp_send_video_success`.
