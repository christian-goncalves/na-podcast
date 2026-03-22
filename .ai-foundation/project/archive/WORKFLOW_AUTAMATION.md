## Plano Fechado - Automação YouTube (link) -> WhatsApp (Evolution API) a cada 20 min

### Resumo
Implementar/ajustar a automação para, a cada 20 minutos, buscar no RSS do canal o vídeo mais recente ainda não enviado, montar mensagem com bloco predefinido contendo **somente o link**, e enviar para o grupo fixo no WhatsApp via Evolution API.

### Mudanças de implementação
1. **Agendamento e seleção de vídeo**
- Ajustar `AUTOMATION_POLL_EVERY_MINUTES=20` como valor operacional.
- Manter execução por scheduler + fila.
- No ciclo de envio, aplicar política: enviar **apenas 1 inédito por execução** (o mais recente não enviado), sem rajada de múltiplas mensagens.

2. **Fonte YouTube**
- Manter estratégia `YOUTUBE_SOURCE=rss` como padrão.
- Consumir RSS do canal e extrair `youtube_id` + URL canônica.
- Persistir para deduplicação por `youtube_id` (idempotência já existente).

3. **Template da mensagem (config/.env)**
- Introduzir configuração de template textual em `config/whatsapp.php` com variável de ambiente dedicada (ex.: `WHATSAPP_MESSAGE_TEMPLATE`).
- Definir placeholders suportados no template:
1. `{{video_url}}` (obrigatório)
- Renderizar mensagem final no `SendVideoMessageService` substituindo placeholders antes de chamar o `EvolutionApiClient`.
- Remover dependência de título no corpo da mensagem (payload final: bloco fixo + link).

4. **Integração Evolution API**
- Manter contrato atual do client (`sendTextMessage(groupId, message)`), sem quebrar interface pública.
- Continuar usando `WHATSAPP_EVOLUTION_BASE_URL`, `WHATSAPP_EVOLUTION_INSTANCE`, `WHATSAPP_EVOLUTION_TOKEN`, `WHATSAPP_GROUP_ID`.
- Preservar comportamento de erro atual para credenciais ausentes, grupo ausente e falhas upstream.

5. **Observabilidade e documentação**
- Manter logs estruturados e métricas já existentes, acrescentando contexto para template/link quando relevante (sem expor segredo).
- Atualizar documentação operacional com:
1. configuração do template no `.env`
2. intervalo de 20 minutos
3. regra “1 inédito por execução”.

### Plano de testes
1. **Feature/integração de fluxo**
- Scheduler/command respeita ciclo e seleciona somente 1 inédito para envio por execução.
- Com dois vídeos inéditos disponíveis, primeira execução envia 1; segunda execução envia o próximo.

2. **Serviço de mensagem**
- Template com `{{video_url}}` gera mensagem final correta.
- Template sem placeholder obrigatório retorna erro controlado (ou fallback definido no plano de implementação) e não envia payload incorreto.

3. **Deduplicação**
- Vídeo já enviado (`youtube_id` existente e marcado) não é reenviado.
- Reexecuções idempotentes não duplicam mensagem no grupo.

4. **E2E controlado (mock Evolution)**
- Chamada HTTP para Evolution API recebe `number=WHATSAPP_GROUP_ID` e `text` com bloco + link.
- Resposta de sucesso marca vídeo como enviado; falha incrementa tentativa e registra erro.

### Assunções e defaults fechados
1. Conteúdo da mensagem: **somente link** dentro de bloco predefinido (sem título/data).
2. Fonte de dados: **RSS do canal**.
3. Frequência: **20 minutos**.
4. Política de envio: **somente 1 vídeo inédito por execução**.
5. Destino: **grupo fixo em config** (sem seleção de grupo na UI).
6. Integração WhatsApp: **Evolution API** via client de infraestrutura já existente.
