# Funcionalidades e regras de negócio

Este documento descreve o comportamento funcional atualmente implementado no
RVScope. Ele deve ser atualizado no mesmo pull request que alterar uma regra de
importação, relatório, permissão ou cadastro administrativo.

## Acesso e papéis

- O acesso aos relatórios pode ser público ou exigir autenticação. Em produção,
  a autenticação é o padrão enquanto o administrador não decidir explicitamente.
- Usuários locais podem ter os papéis **Usuário**, **Editor** ou
  **Administrador**.
- Usuário consulta relatórios; Editor também importa CSVs e edita hosts;
  Administrador acessa todas as configurações.
- A autenticação Active Directory usa LDAPS e concede somente acesso de leitura
  aos relatórios.
- Não existem usuário ou senha administrativos de fallback no código.

## Importação e histórico

- A importação aceita exports `vInfo` do RVTools e extrai a data do nome do
  arquivo.
- Cada data é substituída em uma transação, evitando registros duplicados ao
  reimportar o mesmo snapshot.
- A linha original é preservada em `raw_data` (`JSONB`) para auditoria.
- Hosts desligados não entram nos resumos. Para um host ligado cujo SO esteja
  temporariamente vazio, é usado o último SO conhecido em data anterior.
- O backfill histórico é executado por `rvscope:backfill-csv`; sem `--execute`,
  o comando apenas analisa os arquivos.
- A interface de importação exige Editor ou Administrador. Automações usam
  `POST /api/import` com um token exclusivo de pelo menos 32 caracteres.

## Controle de Erratas — versão 1.4.0

O menu principal inclui **Controle de Erratas → Erratas por Dia / Erratas com
Host**, preservando as demais opções e o tema. Os relatórios seguem a configuração
de acesso autenticado do sistema. Somente administradores importam dados em
**Usuários e configurações → Dados de erratas**.

O diário aceita o TXT existente do cron, inclusive `23-10-202610:00 - 260 bugfix ;
5 enhancement ; 469 security ; 3 unspecified ;`. A quantidade vem dos números
por tipo: nesse exemplo, **737**. Datas e horários são tratados como UTC, conforme
o `date -u` do coletor. O relatório mantém o acordeão por dia, mostra o saldo da
última coleta, preserva horários anteriores, oferece filtro por período, gráfico
dos últimos 90 dias com dados e paginação de 50 dias. Não soma snapshots entre dias.

O relatório com host recebe um CSV separado, pois o TXT agregado não identifica
hosts. A busca usa trechos de nome, hostname/DNS ou IP e ignora caixa. A associação
Satellite/RVTools usa nomes completos ou IP na mesma data, recusa ambiguidades
e lista somente VMs ligadas e incluídas nas políticas de SO. O botão de detalhes
reutiliza as permissões e os campos importados inativos do cadastro de hosts.
A soma por host pode contar uma errata em vários hosts e diferir do total diário.

Automações usam POST em `/api/erratas/por-dia` (campos `data` e `dados`) ou
`/api/erratas/com-host` (CSV), com `Authorization: Bearer` e o token exclusivo
`security.errataImportToken`. Não aceitam gravação por GET nem o token RVTools.
A Debug Toolbar não coleta essas requisições. Importações pela interface usam CSRF.

Os arquivos ficam no volume `writable/erratas`, fora do Git e do diretório público.
Atualizações usam bloqueio e troca atômica, preservam datas anteriores e não
duplicam reenvios do mesmo horário/host. Arquivos inválidos são recusados sem
alterar o histórico. Cada fonte admite até 10 MiB e 50 mil registros; volumes
maiores por host exigirão uma evolução para tabelas próprias. Não há migration
ou alteração de dados do PostgreSQL nesta implementação.
O coletor por host real ainda deve ser fornecido pelo Satellite. Consulte o
[guia de formatos, coleta e instalação](controle-de-erratas.md).

## Sistema operacional efetivo

O sistema mantém separadas três informações:

1. `os_name_raw`: valor recebido do campo **OS according to the VMware Tools**;
2. SO efetivo do snapshot: valor bruto, fallback histórico ou SO fixado;
3. `hosts_info.operating_system_override`: SO fixado manualmente no cadastro do
   host.

O SO fixado tem prioridade nos resumos, relatórios e gráficos. Essa regra evita
falsos desaparecimentos quando o RVTools alterna a detecção do mesmo host, por
exemplo entre `VMware Photon OS (64-bit)` e `Other 3.x Linux (64-bit)`. O valor
bruto permanece disponível para auditoria.

Em **Administração > Sistemas operacionais**, o administrador vê os sistemas
detectados, quantidade de ocorrências e última data, e seleciona quais devem ser
ignorados. Alterar essa configuração recalcula a inclusão dos snapshots e os
resumos históricos. Hosts desligados continuam excluídos independentemente da
política.

## Inventário e cadastros

- Os detalhes do host armazenam descrição, proprietário, flags de legado,
  appliance e migrável, gerência, responsável técnico, contrato, risco e SO
  fixado.
- O checkbox **Existe Contrato** controla o campo **Contrato**. Quando marcado,
  uma seção com a descrição obrigatória e a validade opcional do contrato é
  expandida. Quando desmarcado, a seção permanece oculta e os dois campos são
  inativados. O salvamento altera somente o indicador de existência entre os
  dados contratuais; descrição e validade já armazenadas são preservadas para
  casos de cancelamento ou desmarcação acidental.
- Gerências e responsáveis técnicos são tabelas normalizadas e relacionadas ao
  host por identificador.
- Ambos aceitam telefone opcional, edição, ativação, inativação e exclusão
  lógica. Um item excluído deixa de aparecer na interface; seus dados não são
  apagados do banco.
- A inativação não exige completar os campos do cadastro. A reativação volta a
  aplicar as validações obrigatórias.
- Itens inativos aparecem depois dos ativos nas telas administrativas e não
  podem ser escolhidos na edição de hosts ou nos filtros de relatório.
- O detalhe do host alerta quando sua gerência atualmente vinculada está
  inativa.
- Administradores podem migrar hosts em lote entre gerências ativas.

## Relatórios

A seção **VMs** oferece os relatórios por sistema operacional, por gerência,
legados, migráveis e o **Relatório Personalizado**. As antigas opções separadas
de Appliances foram removidas do menu; rotas antigas permanecem somente por
compatibilidade.

O Relatório Personalizado permite:

- escolher uma data;
- selecionar vários sistemas operacionais ou todos;
- selecionar várias gerências ativas ou todas;
- filtrar legados, appliances e migráveis;
- resumir por gerência ou por sistema operacional.

Cada linha do resumo abre a lista correspondente de hosts. As listagens começam
com uma numeração ordinal, não exibem a coluna `PoweredOn`, permitem editar cada
host e podem ser exportadas em CSV. A coluna de sistema operacional usa o mesmo
SO efetivo da página inicial e remove o sufixo `(64-bit)` apenas na apresentação.
A coluna **Última atualização** também é exibida.

## Gráficos

A guia **Gráficos** contém a evolução histórica da quantidade de hosts por
sistema operacional. O gráfico usa linhas suavizadas, permite selecionar um ou
mais sistemas, marcar todos e limitar o período entre a data mais antiga e a
mais recente disponíveis.

## Integridade e operação

- O formulário de detalhes do host e seu comportamento JavaScript são
  componentes compartilhados por todas as listagens, evitando implementações
  divergentes entre os relatórios.
- O esquema PostgreSQL é alterado somente pelas migrations versionadas.
- Chaves estrangeiras protegem os relacionamentos normalizados.
- O container executa migrations pendentes na inicialização; se o banco ainda
  estiver indisponível, inicia em modo degradado e registra o problema.
- O pipeline valida Composer, executa testes e lint, valida o Compose, constrói
  a imagem e executa o scanner Trivy antes da publicação no Harbor.

## Teste de e-mail — versão 1.2.0

O menu **Teste de e-mail** (`tools/email-test`) está disponível para usuários
ativos autenticados, locais ou AD, dos papéis Usuário, Editor e Administrador,
mesmo quando a consulta de relatórios é pública. Esta é uma autorização específica
para executar o diagnóstico, sem conceder edição de hosts ou configurações.

O formulário envia somente o assunto e o corpo em texto simples definidos pelo
administrador. Usa o servidor SMTP já cadastrado, mas possui uma conta
exclusiva de testes, independente da conta de notificações. A partir da versão
1.3.3, porta e segurança também podem ser definidas no cadastro de testes.
O teste rápido vem
selecionado e habilita somente o botão **Teste Rápido**. Ignora quaisquer campos
alternativos enviados diretamente ao backend.

Ao selecionar **Teste personalizado**, o botão rápido é desabilitado e o botão
**Teste Personalizado** é habilitado. Desde a versão 1.5.5, dois checkboxes
independentes controlam os dados temporários:

- **Usar usuário e senha personalizados:** exige a conta e a senha alternativas;
  desmarcado, mantém a conta e a senha padrão dos testes.
- **Usar destinatário personalizado:** exige ao menos um destinatário e substitui
  os destinatários padrão; desmarcado, mantém os destinos cadastrados.

É possível marcar somente um, ambos ou nenhum (usa ambos os padrões). Os campos
não selecionados são desabilitados e limpos na interface e ignorados pelo backend,
mesmo quando enviados diretamente. Marcar somente destinatário não exige senha
alternativa; marcar somente credenciais mantém os destinatários padrão.
O usuário informa somente o nome da conta: o sufixo é definido pela configuração
`emailTest.domain` do ambiente e validado também no backend. O domínio é exibido
automaticamente nos formulários administrativo e personalizado. A conta completa
é usada como SMTP USER e FROM.
A senha é obrigatória apenas quando o checkbox de credenciais estiver marcado.
Destinatário personalizado marcado com campo vazio gera erro; desmarcado, usa os
padrão. Aceita até 20 endereços únicos.
Os dados temporários não são persistidos nem repopulados após o envio.
O intervalo entre tentativas é configurável pelo administrador, com padrão de
60 segundos por usuário. A opção **Intervalo entre testes (segundos)** aceita
inteiros entre 0 e 3600; 0 permite testes consecutivos sem espera (versão 1.3.5).
O valor é salvo em `email_test_interval_seconds` na tabela `app_settings`, sem
alteração de esquema. A configuração vale para os dois modos de teste e é
aplicada no backend usando o log existente, inclusive entre sessões. Tentativas
que falham no SMTP também contam no intervalo; bloquear por intervalo não
reinicia a espera. Mesmo com intervalo 0, identificação e horário são registrados.

Somente administradores acessam **Configurar teste de e-mail**
(`admin/email-test`), também disponível em **Usuários e configurações**.
Ali cadastram o usuário e a senha exclusivos dos testes, destinatários padrão,
assunto, corpo, porta, segurança SMTP e intervalo entre testes. O botão **Usar 587 com STARTTLS**
preenche porta 587 e a opção criptografada STARTTLS; é necessário salvar o
formulário para aplicar. Também permanecem disponíveis SSL/TLS e nenhuma
criptografia, além de outras portas válidas entre 1 e 65535. A seleção é
validada no backend e vale para os testes rápido e personalizado. Até o
primeiro salvamento, porta e segurança são herdadas do SMTP geral, preservando
as instalações existentes. Depois disso, ficam independentes das notificações;
o servidor e a habilitação de SMTP continuam compartilhados. STARTTLS exige
suporte do servidor e certificado confiável, sem desabilitar validação TLS nem
recorrer a uma conexão sem criptografia se a negociação falhar.
As configurações usam novas chaves na tabela existente, sem mudança de esquema.
A senha usa AES-256-GCM e a chave externa
`security.settingsEncryptionKey`, sem reutilizar a senha de notificações.
Senha vazia preserva a existente; trocar a conta exige informar a nova senha.
Cadastros anteriores precisam receber a conta exclusiva antes do primeiro envio;
não há cópia automática de credenciais. O domínio da conta cadastrada também é
restrito ao domínio configurado no ambiente. O texto inicial adapta o
script anterior para identificar o RVScope, sem dados pessoais ou credenciais.
As configurações usam a tabela existente `app_settings`; não há alteração de
estrutura nem migration necessária. Nenhuma credencial do script foi incorporada.

O registro de uso fica em `writable/logs/email-test-usage.log`, com ID do usuário
e data/hora UTC da tentativa, inclusive quando o envio falha. Não registra conta
alternativa, senha, destinatários, assunto, corpo ou transcript SMTP. O arquivo
precisa ser gravável: se não for possível registrar o uso, o envio é bloqueado.
O mesmo log aplica o intervalo entre tentativas, inclusive entre sessões, em uma
instância com diretório writable compartilhado. Instâncias com writable separados
precisam de armazenamento compartilhado para aplicar esse limite em conjunto.

Os POSTs usam CSRF e rotas protegidas por papel. SMTP desabilitado impede envio.
A aceitação pelo servidor não comprova entrega na caixa de entrada; a interface
explicita essa diferença. Não há envio automático nem testes contra o servidor
real durante a validação do código. O transporte da aplicação evita registrar
transcripts SMTP em falhas. A versão funcional aparece no cabeçalho, independente
da tag efetiva da imagem, que continua sendo exibida quando configurada.

A barra de debug não coleta as requisições de teste/configuração de e-mail,
mesmo em desenvolvimento, para não persistir os campos do formulário.

Na versão 1.3.4, configure `emailTest.domain=mail.exemplo.org` no `.env` para
usar outro domínio de origem. O valor deve ser um domínio válido, sem protocolo,
porta ou caminho; um `@` inicial opcional é normalizado. Se a chave estiver
ausente, vazio ou inválido, desde a versão 1.6.1 a ferramenta exibe erro e
impede o envio, sem afetar as demais páginas. Não existe domínio de fallback.
O domínio não pode ser substituído pelo formulário e não restringe os
destinatários. Depois de mudar o domínio, recadastre a conta exclusiva e informe
a senha na administração; não há alteração automática das credenciais salvas.
O teste rápido exige que a conta cadastrada corresponda ao domínio atual.

Para falhas na negociação TLS, consulte o
[roteiro de diagnóstico do Carbonio na porta 587](smtp-carbonio-starttls.md).
As consultas de diagnóstico não enviam mensagens nem alteram o servidor SMTP.

Na versão 1.3.6, o resultado de falha do teste inclui um diagnóstico com a
etapa, servidor, porta, segurança e códigos SMTP numéricos disponíveis
(por exemplo, 454/4.7.0 para STARTTLS e 535/5.7.8 para autenticação).
Os códigos identificam a resposta, sem expor seu texto bruto. O transporte
reconhece avisos de DNS, conexão recusada, timeout, certificado não confiável,
nome de certificado divergente, validade e incompatibilidade de protocolo TLS.
Quando o aviso não identifica a causa exata, apresenta orientação para a etapa
que falhou, sem atribuir uma causa não confirmada.

O diagnóstico permanece na mensagem temporária de resultado e não amplia o
log de uso. Não contém senha, usuário SMTP, destinatários, corpo da mensagem,
transcript ou detalhes brutos de exceções. Erros de configuração, como SMTP
desabilitado ou falha ao recuperar a senha criptografada, também têm mensagens
específicas. O controller expõe apenas a exceção de diagnóstico criada pela
aplicação; erros inesperados continuam com mensagem genérica.

Na versão 1.3.7, o administrador da implantação pode definir `smtp.caFile` no
`.env` com o caminho absoluto de uma cadeia pública PEM confiável, montada no
container. Por exemplo, `certs/smtp-ca.crt` no host fica disponível como
`/etc/ssl/private/smtp-ca.crt` no Compose existente. A configuração é compartilhada
por testes e notificações e atende STARTTLS e TLS implícito. Ausente ou vazio
usa as CAs padrão do PHP/OpenSSL. Arquivo configurado ausente, ilegível ou inválido
produz erro; o transporte preserva a validação de confiança, validade e hostname.
A falha TLS interrompe o fluxo antes de autenticar ou enviar a mensagem.
O contexto não afeta HTTPS ou LDAPS. Certificados e `.env` não são versionados.
Consulte o [procedimento para a CA SMTP interna](smtp-carbonio-starttls.md#configurar-uma-ca-interna-no-rvscope-137).

A extensão do transporte interrompe o envio quando um comando necessário é
recusado, especialmente STARTTLS, e captura avisos de rede/OpenSSL dentro do
envio, preservando o handler global depois da operação. Mantém as verificações
TLS do framework e não tenta autenticar após falha de negociação. Falha no QUIT
não substitui a confirmação de aceitação da mensagem já recebida do servidor.

## Busca de VMs — versão 1.3.0

O menu **Buscar VM** (`reports/buscar`) consulta nome da VM, hostname/DNS e IP
primário importados do RVTools. A correspondência é parcial, em qualquer posição,
e ignora maiúsculas/minúsculas: `dsa` encontra `dsa-vra-0001`, `vra-DSA-0002`
e `dsateste-0001`. Um único termo pesquisa os três campos simultaneamente.
Caracteres `%` e `_` são tratados literalmente, não como curingas SQL.

A consulta usa por padrão a data mais recente disponível e permite escolher
outro snapshot. Não mistura resultados de datas diferentes. A partir da versão
1.3.2, lista somente VMs ligadas (`poweredOn`) e incluídas nos relatórios
(`included_in_reports = TRUE`), respeitando a seleção de sistemas operacionais
da administração, como a página principal. Esses critérios também se aplicam
ao total e à paginação, em buscas por nome, hostname ou IP.
Retorna nome, hostname/DNS, IP primário, sistema operacional e estado de energia,
com total de correspondências e paginação de 50 registros, preservando o termo
e a data. Não consulta IPs adicionais que não estejam no campo IP primário.

A busca é somente leitura e segue a configuração de autenticação dos relatórios,
incluindo retorno à URL solicitada após login. Usa parâmetros vinculados e escape
de HTML. Há mensagens para inventário vazio, termo inválido e nenhuma ocorrência.
Não altera estrutura de banco nem exige migrations.

### Detalhes na busca e campos importados — versão 1.3.1

Cada resultado de **Buscar VM** possui o botão **Detalhes** para consulta e
**Detalhes / Editar** para Editor/Administrador, com a mesma janela das outras
listagens. Os dados complementares são os atuais do cadastro da VM; os dados
importados correspondem ao snapshot selecionado. Ao salvar, a aplicação retorna
à busca preservando termo, data e página, mostrando o resultado da operação.
A gravação usa o endpoint existente, CSRF e a autorização por papel no backend.

Em todas as listagens que usam essa janela, nome da VM, hostname/DNS, IP, SO
detectado, criação do CSV e VCenter Notes aparecem em campos desabilitados,
sem possibilidade de edição ou envio desses valores como alterações. O nome da
VM é enviado separadamente como identificador oculto, sem alterar o inventário.
A criação importada fica separada de **Criação — registro complementar**, que
continua editável por Editor/Administrador, assim como os demais dados
complementares. Usuário comum permanece sem botão Salvar e com campos
complementares desabilitados. A alteração não exige migrations.

## Segurança dos Hosts (v1.5.4)

Coleta autenticada de SELinux e firewalld pelo Satellite, com histórico diário,
busca, accordion por data e detalhes da própria coleta. Por padrão, exibe todos os hosts
recebidos, independentemente do RVTools, Hammer e dos filtros dos demais relatórios.
Inclui totais, percentuais e gráficos de barras por status de SELinux e firewalld,
considerando todos os hosts da data e busca selecionadas, antes da paginação.
Duplicidades por hostname ou IP usam somente o registro mais recente de cada dia.
Administradores podem ativar o vínculo com o inventário RVTools da mesma data;
o modo independente continua sendo o padrão.
Configuração e job template: [guia de coleta de segurança](coleta-seguranca-hosts.md).

## Carregamento do inventário inicial — versão 1.5.8

A página inicial e **Relatórios → VM → Todos** apresentam todas as datas,
mas carregam inicialmente os detalhes somente da data mais recente, que já
aparece expandida. Ao expandir outra data, o sistema
consulta os dados daquele dia e os indicadores persistidos por sistema
operacional. Desde a versão 1.5.8,
os alertas de VMs novas e removidas de todas as datas aparecem já na abertura,
inclusive nas abas fechadas, por leitura de um resumo persistido no banco.
Não há comparação do inventário durante a leitura da página ou a exportação.
Os dados ficam disponíveis na página até a próxima navegação,
sem repetir a consulta ao fechar e reabrir a mesma aba.

Durante a consulta aparece uma mensagem de carregamento. Em caso de falha,
o usuário pode tentar novamente pelo botão na própria aba. A consulta usa a
mesma regra de acesso dos relatórios. Os critérios de inclusão das VMs e o
layout permanecem os mesmos. A exportação CSV de uma data consulta somente
a data solicitada; a exportação sem data continua incluindo todo o histórico.

### Índice persistido de alterações

A migration `2026-11-27-000001_CreateVmChangeSummary` cria a tabela
`rvtools_vm_change_summary`, com chave composta por data, sistema operacional
e tipo de alteração (`new`/`removed`), e preenche o histórico existente uma vez.
Datas sem alterações não precisam de registros nessa tabela. A primeira coleta
não é considerada uma inclusão em massa; a comparação usa a coleta anterior
com VMs incluídas nos relatórios, mantendo o comportamento anterior.

Cada importação atualiza o resumo dentro da transação do inventário, a partir
da data importada. Isso também corrige as comparações posteriores quando uma
coleta antiga é inserida ou substituída. Arquivos ignorados por já estarem
importados não provocam recálculo. Alterações na seleção de sistemas
operacionais e correções manuais do SO de um host reconstruem o índice junto
com os demais resumos, respeitando os critérios de inclusão das VMs.

A atualização requer executar a migration antes de utilizar esta versão.
O preenchimento inicial pode demorar conforme o histórico; não é executado
pelas requisições de relatórios. Nenhum inventário existente é removido pela
migration. O rollback remove apenas a tabela derivada.

## Alerta diário de cadastro incompleto — versão 1.6.0

Em **Administração → Controle de usuários**, na seção **Alerta diário de cadastro
incompleto**, o administrador pode cadastrar o **E-mail do administrador**, habilitar
o envio e escolher o horário diário. O padrão é desabilitado, sem destinatário,
com horário de 08:00 no fuso **America/Cuiaba**. Essa configuração é independente
dos destinatários do teste de e-mail. Somente Administradores podem alterá-la,
e o formulário é protegido por CSRF. A mesma seção exibe o resultado e a
quantidade de pendências da última verificação.

O alerta reutiliza o servidor, remetente e credenciais SMTP do sistema. O SMTP
precisa estar habilitado e configurado; não são criadas credenciais adicionais.
A senha continua criptografada com a chave externa ao Git. Configure a URL pública
correta em `app.baseURL` para que os links enviados apontem para o RVScope.

A consulta usa a **coleta mais recente do inventário**, somente VMs `poweredOn`
e incluídas nos relatórios conforme a seleção de sistemas operacionais. Entra
no alerta qualquer VM sem gerência **ou** sem responsável técnico, inclusive
hosts sem cadastro complementar. Gerências excluídas e nomes vazios ou
`Sem registro` também representam pendência. São exibidos data da coleta,
quantidade de VMs com pendências, nome, SO, gerência e responsável técnico,
além do botão **Detalhes do host**, que abre a busca daquela VM e data e permite
acessar o cadastro. As permissões habituais do usuário continuam sendo exigidas.
O aviso usa a coleta mais recente mesmo que seja antiga, deixando sua data explícita.

### Agendamento e controle de envio

A imagem inicia um worker com o usuário da aplicação junto ao Apache. A cada
minuto ele executa `php spark rvscope:alert-missing-host-data`, em processo separado,
com limite de cinco minutos por execução. Não depende de acesso à página inicial
nem de cron externo. Falhas do worker ou indisponibilidade do banco não impedem
a inicialização do Apache. Uma execução é elegível a partir do horário escolhido;
se o container estava desligado, a verificação é retomada ao iniciar, para o dia
atual. Não envia retroativamente os dias em que a aplicação esteve desligada.

A migration `2026-11-27-000002_CreateDailyHostAlertRuns` cria o controle persistido
`daily_host_alert_runs`. Um lock consultivo PostgreSQL impede que dois containers
enviem simultaneamente. Após envio confirmado (`sent`) ou verificação sem
pendências (`empty`), não há nova execução naquele dia, mesmo que o destinatário,
a configuração ou o inventário mudem; pendências persistentes voltam no próximo
dia. Sem inventário, aguarda a primeira importação. Falhas de envio (`failed`)
permitem nova tentativa após 15 minutos. Horários de tentativas e envios são
armazenados em UTC; a data do alerta é calculada em Cuiabá.

Uma execução interrompida durante a entrega permanece `running` e não é reenviada
automaticamente no mesmo dia, pois o SMTP pode já ter aceitado a mensagem. Nesse
caso, confira o servidor SMTP antes de qualquer intervenção. Como em qualquer
entrega SMTP, uma perda de conexão depois da aceitação pode deixar o resultado
incerto. O controle reduz duplicidades, mas não garante entrega exatamente uma vez.
Logs não registram o corpo, credenciais ou lista de VMs do e-mail.

Para inspeção **somente leitura**, sem envio nem gravação:

```sh
php spark rvscope:alert-missing-host-data --preview
```

É necessário reconstruir e recriar a imagem para incluir o worker e aplicar as
migrations antes do uso. Instalações fora dessa imagem podem agendar o comando
sem `--preview` a cada minuto em seu próprio agendador, usando o usuário da aplicação.

### Destinatário e relatório de teste — versão 1.6.2

O **E-mail do administrador** aceita qualquer endereço válido, de qualquer
domínio. O parâmetro `emailTest.domain` é exclusivo das contas de envio da
ferramenta de teste de e-mail e não restringe o destinatário dos relatórios,
nem o envio diário. A restrição de destinatário introduzida em 1.6.1 foi removida.
O domínio real da organização permanece somente no ambiente da instância,
fora do Git; não existe domínio organizacional embutido no código.

Na mesma seção administrativa, o botão **Enviar relatório de teste** envia
imediatamente ao e-mail **já salvo** na configuração, reutilizando o SMTP
cadastrado. Salve alterações no destinatário antes de testar. O botão fica
desabilitado enquanto não houver destinatário cadastrado; o servidor também
rejeita endereços ausentes ou inválidos. Somente Administradores podem enviar
esse relatório de teste, por POST com CSRF.

O teste funciona com o alerta diário desabilitado e fora do horário programado,
mas exige o SMTP habilitado e funcional. Usa os mesmos dados reais e filtros
do relatório diário e identifica o envio com **[TESTE]** no assunto e um aviso
no corpo. Sem pendências ou sem inventário, ainda envia uma mensagem informativa
para permitir validar a entrega. O formulário apresenta mensagem de sucesso
ou falha, sem expor credenciais ou erros internos brutos.

O envio manual não consulta nem altera o controle `daily_host_alert_runs`,
não consome a cota do dia, não modifica o agendamento e não substitui o envio
diário. Um teste e o relatório diário podem ser recebidos no mesmo dia.

### Diagnóstico do relatório de teste — versão 1.6.3

O teste diferencia falhas na consulta do inventário/cadastros, montagem do
relatório e envio SMTP. Na etapa SMTP, apresenta o diagnóstico seguro já
produzido pelo envio de e-mails: configuração desabilitada, credencial não
recuperável, conexão, TLS, autenticação, remetente ou destinatário recusado,
conforme o erro identificado. Isso substitui a mensagem genérica que antes
ocultava a causa disponível. Não há mudança de conta, porta ou segurança no teste.

Os logs registram somente a etapa e a classe da falha, sem a exceção bruta,
consulta SQL, corpo do relatório, endereços ou credenciais. Falhas de consulta
não tentam enviar o e-mail; falhas de teste continuam sem alterar o controle
do envio diário. A tela exibe a mensagem no mesmo local, preservando o layout.

## Migração unificada de hosts — versão 1.8.0

Em **Administração → Migrar hosts**, uma única função permite alterar a gerência,
o responsável técnico ou ambos. A antiga tela **Atribuir responsável técnico**,
introduzida em 1.7.0, foi incorporada a essa função. O acesso continua exclusivo
de Administradores, com CSRF na gravação.

1. Escolha a **Gerência de origem**, inclusive **Sem gerência**. Gerências
   inativas podem ser usadas como origem, para transferir seus hosts.
2. Filtre o **Responsável técnico atual** por **Todos**, **Sem responsável técnico**
   ou um responsável vinculado à gerência de origem, inclusive inativo.
3. Clique em **Carregar hosts** e selecione os hosts desejados. A listagem usa
   somente a coleta mais recente, VMs ligadas e SOs incluídos nos relatórios.
   Cada linha mantém o botão **Detalhes**. O limite é de 500 hosts por operação.
4. Escolha uma **Gerência de destino ativa**. Para alterar somente o responsável,
   mantenha a gerência atual, indicada na lista de destino.
5. Escolha a ação de responsável técnico:
   - **Manter quando compatível com o destino**: preserva o responsável se estiver
     ativo e vinculado à gerência de destino; caso contrário, remove o vínculo,
     mantendo o comportamento da antiga migração de gerências.
   - **Atribuir / substituir responsável**: define um responsável ativo vinculado
     à gerência de destino para todos os hosts selecionados. A lista se atualiza
     conforme a gerência escolhida.
   - **Remover responsável técnico**: limpa explicitamente o vínculo técnico.
6. Confirme **Migrar hosts**. Manter a mesma gerência com a ação de preservar é
   recusado, pois não representa uma alteração solicitada.

A operação usa uma transação e revalida origem, filtros, seleção e vínculos no
momento da gravação. Qualquer incompatibilidade desfaz o lote inteiro. As linhas
dos cadastros existentes e os vínculos de destino são protegidos durante a
operação; mudanças concorrentes em cadastros ausentes também são verificadas.
Hosts sem cadastro complementar recebem um cadastro com os valores padrão dos
demais campos. Nos existentes, somente gerência, responsável técnico e data de
atualização são alterados. Não muda o histórico do inventário nem exige migration.
Os relatórios e os próximos alertas de cadastro incompleto refletem os novos vínculos.

Links da antiga rota `admin/host-responsible-assignment` redirecionam para a tela
unificada. Submissões de formulários antigos são recusadas sem alterar dados,
com orientação para recarregar e confirmar a seleção na nova tela.
