## Operations Runbook

Data: 2026-03-21
Escopo: automacao YouTube -> WhatsApp

## 1) Cron do Scheduler

Executar `schedule:run` a cada minuto no servidor:

```cron
* * * * * cd /var/www/na_podcast && php artisan schedule:run >> /dev/null 2>&1
```

## 2) Supervisor do Worker de Fila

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

## 3) Comandos de diagnostico rapido

```bash
php artisan schedule:list
php artisan queue:work --once
php artisan youtube:check-channel
```

## 4) Sinais de saude minima

1. `youtube:check-channel` aparece no `schedule:list`.
2. Worker supervisor em estado `RUNNING`.
3. Logs recentes com `youtube_check_channel_completed`.
4. Logs de envio com `whatsapp_send_video_success` e monitoramento de `whatsapp_send_video_failed`.
