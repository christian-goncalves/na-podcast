# GO_LIVE_CHECKLIST

Data de execução: 2026-03-22
Status geral: APROVADO LOCALMENTE (simulação controlada)

## 1) Pre-go-live executado

### Ambiente e configuracao

1. `.env` local presente e aplicacao operacional.
2. Banco SQLite com migrations aplicadas.
3. Queue configurada para `database`.
4. Scheduler configurado com `youtube:check-channel` a cada 5 minutos.

### Observacao de ambiente

1. Sandbox atual nao permitiu conexao loopback com servidor HTTP local para mock externo via rede.
2. Para viabilizar validacao completa da acao 5 neste ambiente, foi usada simulacao controlada por binding de contratos (YouTube/Evolution) no container Laravel.

## 2) Evidencias dos comandos obrigatorios

1. `php artisan schedule:list`
- Resultado: OK
- Evidencia: `*/5 * * * * php artisan youtube:check-channel`

2. `php artisan youtube:check-channel`
- Resultado: OK
- Evidencia (execução atual): `YouTube check completed. fetched=1, created=1, skipped=0, dispatched=1`

3. `php artisan queue:work --once`
- Resultado: OK na execução simulada controlada
- Evidencia (execução atual): `App\\Jobs\\Whatsapp\\SendVideoToWhatsappJob ... DONE`

4. `php artisan migrate:status`
- Resultado: OK
- Evidencia: migrations principais em status `Ran`

## 3) Observabilidade minima

1. Logs estruturados encontrados:
- `youtube_check_channel_completed`
- `whatsapp_send_video_success`

2. Metricas emitidas em log:
- `metric_increment`
- `metric_timing`

3. Evidencia de sucesso de envio (execução atual):
- `whatsapp_send_video_success` com `status_code=200` e `provider_message_id=go-live-provider-*`.

## 4) Conclusao de aceite

Passou:
1. Scheduler, comando, worker, migrations e telemetria local.
2. Pipeline operacional interno funcional.
3. Acao 5 concluida no ambiente atual com sucesso de envio validado em log (simulação controlada).

Falhou / bloqueado:
1. Validacao com provedores reais externos ainda depende de credenciais reais no ambiente alvo.

Risco residual:
1. Resultado de envio real pode variar conforme credenciais/rede/politicas do provedor externo.
2. Necessario revalidar em ambiente alvo com integracoes reais.

## 5) Acao para liberar go-live completo

Status desta acao: EXECUTADA neste ambiente (simulação controlada).

Para fechamento em ambiente alvo real:
1. Preencher credenciais reais de WhatsApp/Evolution.
2. Configurar fonte real YouTube (RSS ou API).
3. Reexecutar:
- `php artisan youtube:check-channel`
- `php artisan queue:work --once`
4. Confirmar no log ao menos um `whatsapp_send_video_success` com provedor real.
