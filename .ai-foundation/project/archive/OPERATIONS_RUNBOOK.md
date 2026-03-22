## Operations Runbook

Data: 2026-03-22
Escopo: automacao YouTube -> WhatsApp (Evolution API)

## 1) Pre-deploy (checklist)

1. Confirmar `.env` com `APP_ENV=production` no servidor alvo.
2. Confirmar origem YouTube via RSS:
- `YOUTUBE_SOURCE=rss`
- `YOUTUBE_RSS_URL` configurado para o canal alvo.
3. Confirmar credenciais/destino WhatsApp:
- `WHATSAPP_GROUP_ID`
- `WHATSAPP_EVOLUTION_BASE_URL`
- `WHATSAPP_EVOLUTION_INSTANCE`
- `WHATSAPP_EVOLUTION_TOKEN`
4. Confirmar template da mensagem:
- `WHATSAPP_MESSAGE_TEMPLATE` deve conter `{{video_url}}`
- Se vazio/invalido, sistema aplica fallback automatico.
5. Confirmar frequencia e politica de envio:
- `AUTOMATION_POLL_EVERY_MINUTES=20`
- execucao despacha somente 1 video inedito por ciclo.
6. Validar banco e fila:
- `php artisan migrate:status`
- `QUEUE_CONNECTION=database` (ou provider equivalente)
7. Confirmar scheduler habilitado:
- `php artisan schedule:list`

## 2) Deploy recomendado

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
```

Aplicar migrations:

```bash
php artisan migrate --force
```

## 3) Cron do Scheduler

Executar `schedule:run` a cada minuto no servidor:

```cron
* * * * * cd /var/www/na_podcast && php artisan schedule:run >> /dev/null 2>&1
```

Observacao:
- O cron roda por minuto, mas o comando `youtube:check-channel` executa no intervalo de 20 minutos configurado.

## 4) Supervisor do Worker de Fila

Arquivo de exemplo: `/etc/supervisor/conf.d/na-podcast-worker.conf`

```ini
[program:na-podcast-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/na_podcast/artisan queue:work database --queue=default --sleep=1 --tries=3 --timeout=120
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/na_podcast/storage/logs/worker.log
stopwaitsecs=3600
```

Comandos operacionais:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl status
```

## 5) Verificacao pos-deploy

Executar em ordem:

```bash
php artisan schedule:list
php artisan youtube:check-channel
php artisan queue:work --once
```

Validar evidencias:

1. `youtube:check-channel` listado no scheduler.
2. Execucao do comando concluida sem erro fatal.
3. Worker processa ao menos um job quando houver pendencia.
4. Em ciclo com multiplos ineditos, apenas 1 job e disparado.
5. Logs recentes com:
- `youtube_check_channel_completed`
- `whatsapp_send_video_success` ou `whatsapp_send_video_failed`
- `metric_increment` e `metric_timing`

## 6) Rollback operacional

Se houver regressao apos deploy:

1. Pausar worker no supervisor.
2. Restaurar `.env` e build/config anterior.
3. Reverter release de codigo (tag/commit anterior).
4. Recarregar supervisor e validar `queue:work --once`.
5. Executar:
- `php artisan config:clear`
- `php artisan cache:clear`
- `php artisan optimize:clear`

Observacao:
- Rollback de migration depende da estrategia de dados; preferir migration forward-only em producao.

## 7) Diagnostico rapido

```bash
php artisan schedule:list
php artisan queue:work --once
php artisan youtube:check-channel
```

## 8) Sinais de saude minima

1. Worker supervisor em estado `RUNNING`.
2. `jobs` sem crescimento continuo anormal.
3. Logs com taxa baixa de `whatsapp_send_video_failed`.
4. Metricas de latencia e erro sendo emitidas.
## 9) Diagnostico RSS e fallback API

Quando `youtube:check-channel` retornar `fetched=0` por tempo acima do esperado:

1. Validar RSS manualmente:
```bash
curl "https://www.youtube.com/feeds/videos.xml?channel_id=<CHANNEL_ID>"
```
2. Confirmar se existem `<entry>` no feed.
3. Confirmar `YOUTUBE_CHANNEL_ID` e `YOUTUBE_API_KEY` para fallback.
4. Verificar logs de fallback:
- `youtube_rss_empty_fallback_api`
- `youtube_rss_error_fallback_api`
- `youtube_fallback_api_success`
- `youtube_fallback_api_empty`
5. Reexecutar:
```bash
php artisan config:clear
php artisan youtube:check-channel
php artisan queue:work --once
```
## 10) Diagnostico WhatsApp (Evolution)

Fluxo recomendado para liberar envio real:

1. Validar configuracao no `.env`:
- `WHATSAPP_EVOLUTION_BASE_URL`
- `WHATSAPP_EVOLUTION_INSTANCE`
- `WHATSAPP_EVOLUTION_TOKEN`
- `WHATSAPP_GROUP_ID`

2. Descobrir `group_id`:
```bash
php artisan whatsapp:list-groups
```

3. Rodar diagnostico sem envio:
```bash
php artisan whatsapp:diagnose
```

4. Rodar diagnostico com envio de teste:
```bash
php artisan whatsapp:diagnose --send-test
```

5. Se diagnostico OK, executar fluxo normal:
```bash
php artisan youtube:check-channel
php artisan queue:work --once
```

Evidencias esperadas:

1. `whatsapp_test_message_success` em log.
2. `whatsapp_send_video_success` em log para video novo.
3. `sent_to_whatsapp=true` no registro do video.