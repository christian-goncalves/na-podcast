## Implementação da View Manual YouTube -> WhatsApp + Documentação (Project)

### Resumo
Implementar uma tela web local para fluxo manual: receber URL YouTube, validar, bloquear duplicidade, salvar no banco e disparar envio ao grupo WhatsApp fixo em config.  
Documentação será atualizada em português, de forma objetiva, nos 3 arquivos combinados: `ARCHITECTURE_NOTES.md`, `IMPLEMENTATION_PLAN.md`, `DECISIONS_LOG.md`.

### Implementação técnica
1. **HTTP + UI**
- Criar rota `GET` para tela manual e `POST` para submissão.
- Criar `FormRequest` para validar URL YouTube.
- Criar controller fino que delega para service e retorna feedback.
- Criar Blade simples com campo URL + botão “Salvar e Enviar” + mensagens de status.

2. **Aplicação (caso de uso manual)**
- Criar service de fluxo manual para:
  - extrair/normalizar `youtube_id` da URL
  - verificar existência por `youtube_id`
  - bloquear duplicidade (sem reenvio)
  - criar registro em `videos`
  - despachar job de envio WhatsApp
- Reusar envio atual (job/service/infra) sem alterar regra do grupo fixo em config.

3. **Observabilidade**
- Log estruturado para ação manual (`manual_send`) com `feature`, `action`, `result`, `youtube_id`.
- Métricas mínimas para manual send: sucesso, erro e duração, seguindo padrão existente.

### Testes e aceite
1. **Feature tests**
- Renderização da tela manual.
- POST válido cria vídeo e despacha job.
- POST duplicado bloqueia e não despacha.
- POST com URL inválida retorna erro de validação.

2. **Service tests**
- Extração de `youtube_id` para formatos comuns de URL.
- Política de bloqueio de duplicidade.
- Persistência + despacho no caminho feliz.

3. **Critérios de aceite**
- Usuário consegue enviar manualmente uma URL nova via tela.
- URL duplicada é bloqueada com feedback claro.
- Grupo continua fixo por `config('whatsapp.destination.group_id')`.

### Atualizações de documentação (project)
1. **`IMPLEMENTATION_PLAN.md`**
- Adicionar novo ciclo pós-go-live: “Feature manual web”.
- Marcar subetapas planejadas/execução dessa feature.

2. **`DECISIONS_LOG.md`**
- Registrar decisão de produto:
  - modo manual
  - grupo fixo em config
  - bloqueio de duplicidade por `youtube_id`.

3. **`ARCHITECTURE_NOTES.md`**
- Acrescentar módulo/fluxo “Manual Web Trigger” e encaixe nas camadas existentes.

### Assunções
1. Sem autenticação na tela nesta primeira versão (uso local).
2. Sem seleção de grupo na UI.
3. Sem alterações de schema, salvo descoberta obrigatória durante implementação.
4. Mensagens da interface em português.
